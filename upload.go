package main

import (
	"bytes"
	"crypto/md5"
	"crypto/rand"
	"crypto/sha1"
	"encoding/hex"
	"errors"
	"image"
	_ "image/jpeg"
	_ "image/png"
	"io"
	"mime"
	"mime/multipart"
	"net/http"
	"path"
	"strconv"
	"strings"
	"time"
	"unicode/utf8"
)

const (
	maxImageBytes  = 16 << 20
	maxUploadBytes = maxImageBytes + (64 << 10)
	maxImageEdge   = 8192
	maxImagePixels = 16_000_000
)

type uploadInput struct {
	originName string
	content    []byte
}

type uploadIssue struct {
	status  int
	message string
}

func (api *imageAPI) upload(w http.ResponseWriter, r *http.Request) {
	select {
	case api.uploads <- struct{}{}:
		defer func() { <-api.uploads }()
	default:
		w.Header().Set("Retry-After", "1")
		writeAPI(w, http.StatusServiceUnavailable, "Server busy", nil)
		return
	}
	input, issue := readUpload(w, r)
	if issue != nil {
		writeAPI(w, issue.status, issue.message, nil)
		return
	}
	record, issue := inspectImage(input)
	if issue != nil {
		writeAPI(w, issue.status, issue.message, nil)
		return
	}

	var key [16]byte
	if _, err := rand.Read(key[:]); err != nil {
		writeInternalError(w, "Generate image key", err)
		return
	}
	record.key = hex.EncodeToString(key[:])
	record.name = record.key + "." + record.extension
	record.createdAt = time.Now().UnixNano()
	if err := api.store.insert(r.Context(), record, input.content); err != nil {
		writeInternalError(w, "Save image", err)
		return
	}
	writeAPI(w, http.StatusOK, "Image uploaded", api.metadata(record))
}

func readUpload(w http.ResponseWriter, r *http.Request) (uploadInput, *uploadIssue) {
	var input uploadInput
	if r.ContentLength > maxUploadBytes {
		return input, &uploadIssue{http.StatusRequestEntityTooLarge, "Upload request is too large"}
	}
	mediaType, params, err := mime.ParseMediaType(r.Header.Get("Content-Type"))
	if mediaType != "multipart/form-data" {
		return input, &uploadIssue{http.StatusUnsupportedMediaType, "Expected multipart/form-data"}
	}
	boundary := params["boundary"]
	if err != nil || boundary == "" || len(boundary) > 70 {
		return input, &uploadIssue{http.StatusBadRequest, "Invalid multipart boundary"}
	}
	r.Body = http.MaxBytesReader(w, r.Body, maxUploadBytes)
	form := multipart.NewReader(r.Body, boundary)
	hasFile, hasStrategy := false, false
	for {
		part, err := form.NextRawPart()
		if err == io.EOF {
			break
		}
		if err != nil {
			return input, multipartIssue(err)
		}
		switch part.FormName() {
		case "file":
			if hasFile || part.FileName() == "" {
				return input, &uploadIssue{http.StatusBadRequest, "Exactly one file is required"}
			}
			hasFile = true
			input.originName = path.Base(strings.ReplaceAll(part.FileName(), "\\", "/"))
			if !utf8.ValidString(input.originName) || len(input.originName) > 255 ||
				input.originName == "." || input.originName == ".." || input.originName == "/" {
				return input, &uploadIssue{http.StatusBadRequest, "Invalid file name"}
			}
			input.content, err = io.ReadAll(io.LimitReader(part, maxImageBytes+1))
			if err != nil {
				return input, multipartIssue(err)
			}
			if len(input.content) > maxImageBytes {
				return input, &uploadIssue{http.StatusRequestEntityTooLarge, "Image file is too large"}
			}
		case "strategy_id":
			if hasStrategy || part.FileName() != "" {
				return input, &uploadIssue{http.StatusBadRequest, "Invalid strategy field"}
			}
			hasStrategy = true
			value, err := io.ReadAll(io.LimitReader(part, 16))
			if err != nil {
				return input, multipartIssue(err)
			}
			if string(value) != strconv.Itoa(localStrategyID) {
				return input, &uploadIssue{http.StatusBadRequest, "Only strategy 1 is supported"}
			}
		default:
			return input, &uploadIssue{http.StatusBadRequest, "Unexpected multipart field"}
		}
	}
	// Include bytes after the closing multipart boundary in the request limit.
	if _, err := io.Copy(io.Discard, r.Body); err != nil {
		return input, multipartIssue(err)
	}
	if !hasFile || len(input.content) == 0 {
		return input, &uploadIssue{http.StatusBadRequest, "Exactly one nonempty file is required"}
	}
	return input, nil
}

func multipartIssue(err error) *uploadIssue {
	var limit *http.MaxBytesError
	if errors.As(err, &limit) {
		return &uploadIssue{http.StatusRequestEntityTooLarge, "Upload request is too large"}
	}
	return &uploadIssue{http.StatusBadRequest, "Invalid multipart body"}
}

func inspectImage(input uploadInput) (imageRecord, *uploadIssue) {
	var record imageRecord
	config, format, err := image.DecodeConfig(bytes.NewReader(input.content))
	if errors.Is(err, image.ErrFormat) {
		return record, &uploadIssue{http.StatusUnsupportedMediaType, "Only JPEG and PNG images are supported"}
	}
	if err != nil {
		return record, &uploadIssue{http.StatusBadRequest, "Malformed image"}
	}
	switch format {
	case "jpeg":
		record.mimeType, record.extension = "image/jpeg", "jpg"
	case "png":
		record.mimeType, record.extension = "image/png", "png"
	default:
		return record, &uploadIssue{http.StatusUnsupportedMediaType, "Only JPEG and PNG images are supported"}
	}
	if config.Width < 1 || config.Height < 1 || config.Width > maxImageEdge ||
		config.Height > maxImageEdge || config.Width*config.Height > maxImagePixels {
		return record, &uploadIssue{http.StatusRequestEntityTooLarge, "Image dimensions are too large"}
	}
	decoded, actualFormat, err := image.Decode(bytes.NewReader(input.content))
	if err != nil || actualFormat != format || decoded.Bounds().Dx() != config.Width || decoded.Bounds().Dy() != config.Height {
		return record, &uploadIssue{http.StatusBadRequest, "Malformed image"}
	}
	// These digests are compatibility metadata, never authentication credentials.
	md5Sum, sha1Sum := md5.Sum(input.content), sha1.Sum(input.content)
	record.md5, record.sha1 = hex.EncodeToString(md5Sum[:]), hex.EncodeToString(sha1Sum[:])
	record.originName, record.sizeBytes = input.originName, int64(len(input.content))
	record.width, record.height = config.Width, config.Height
	return record, nil
}
