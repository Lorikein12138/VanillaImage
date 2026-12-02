package main

import (
	"context"
	"crypto/sha256"
	"crypto/subtle"
	"database/sql"
	"encoding/json"
	"errors"
	"fmt"
	"log"
	"net/http"
	"net/url"
	"os"
	"path/filepath"
	"regexp"
	"strconv"
	"strings"
	"time"
)

const localStrategyID = 1

var bearerTokenPattern = regexp.MustCompile(`^[a-zA-Z0-9._~+/-]+=*$`)
var imageNamePattern = regexp.MustCompile(`^[a-f0-9]{32}\.(jpg|png)$`)

type imageAPI struct {
	store     *imageStore
	tokenHash [sha256.Size]byte
	publicURL *url.URL
	uploads   chan struct{}
	downloads chan struct{}
}

func openImageAPI(ctx context.Context) (*imageAPI, error) {
	token := os.Getenv("VANILLAIMAGE_TOKEN")
	if token == "" {
		return nil, nil
	}
	if len(strings.TrimRight(token, "=")) < 32 || !bearerTokenPattern.MatchString(token) {
		return nil, errors.New("VANILLAIMAGE_TOKEN must be a valid Bearer token with at least 32 characters before padding")
	}
	publicURL, err := parsePublicURL(os.Getenv("VANILLAIMAGE_PUBLIC_URL"))
	if err != nil {
		return nil, err
	}
	directory := os.Getenv("VANILLAIMAGE_DATA_DIR")
	if directory == "" {
		config, err := os.UserConfigDir()
		if err != nil {
			return nil, fmt.Errorf("find user configuration directory: %w", err)
		}
		directory = filepath.Join(config, "VanillaImage")
	}
	store, err := openStore(ctx, directory)
	if err != nil {
		return nil, fmt.Errorf("open image database: %w", err)
	}
	return &imageAPI{
		store:     store,
		tokenHash: sha256.Sum256([]byte(token)),
		publicURL: publicURL,
		uploads:   make(chan struct{}, 2),
		downloads: make(chan struct{}, 4),
	}, nil
}

func parsePublicURL(raw string) (*url.URL, error) {
	if raw == "" {
		raw = "http://" + defaultAddress
	}
	u, err := url.Parse(raw)
	if err != nil || (u.Scheme != "http" && u.Scheme != "https") || u.Hostname() == "" ||
		u.Opaque != "" || u.User != nil || u.ForceQuery || u.RawQuery != "" ||
		strings.Contains(raw, "#") || strings.Contains(u.Path, "\\") || strings.HasSuffix(u.Host, ":") {
		return nil, errors.New("VANILLAIMAGE_PUBLIC_URL must be an absolute HTTP or HTTPS base URL without credentials, query, or fragment")
	}
	if port := u.Port(); port != "" {
		if value, err := strconv.ParseUint(port, 10, 16); err != nil || value == 0 {
			return nil, errors.New("VANILLAIMAGE_PUBLIC_URL has an invalid port")
		}
	}
	return u, nil
}

func (api *imageAPI) register(mux *http.ServeMux) {
	mux.HandleFunc("POST /api/v1/upload", api.requireToken(api.upload))
	mux.HandleFunc("GET /api/v1/images", api.requireToken(api.list))
	mux.HandleFunc("DELETE /api/v1/images/{key}", api.requireToken(api.remove))
	mux.HandleFunc("GET /api/v1/strategies", api.requireToken(api.strategies))
	mux.HandleFunc("GET /i/{name}", api.serveImage)
}

func (api *imageAPI) requireToken(next http.HandlerFunc) http.HandlerFunc {
	return func(w http.ResponseWriter, r *http.Request) {
		headers := r.Header.Values("Authorization")
		if len(headers) == 1 {
			scheme, token, ok := strings.Cut(headers[0], " ")
			hash := sha256.Sum256([]byte(strings.TrimLeft(token, " ")))
			if ok && strings.EqualFold(scheme, "Bearer") && subtle.ConstantTimeCompare(hash[:], api.tokenHash[:]) == 1 {
				next(w, r)
				return
			}
		}
		w.Header().Set("WWW-Authenticate", "Bearer")
		writeAPI(w, http.StatusUnauthorized, "Authentication required", nil)
	}
}

type apiResponse struct {
	Status  bool   `json:"status"`
	Message string `json:"message"`
	Data    any    `json:"data"`
}

func writeAPI(w http.ResponseWriter, status int, message string, data any) {
	if data == nil {
		data = struct{}{}
	}
	w.Header().Set("Content-Type", "application/json; charset=utf-8")
	w.Header().Set("X-Content-Type-Options", "nosniff")
	w.Header().Set("Cache-Control", "no-store")
	w.WriteHeader(status)
	_ = json.NewEncoder(w).Encode(apiResponse{Status: status < 400, Message: message, Data: data})
}

func writeInternalError(w http.ResponseWriter, operation string, err error) {
	log.Printf("%s: %v", operation, err)
	writeAPI(w, http.StatusInternalServerError, "Internal server error", nil)
}

type imageLinks struct {
	URL string `json:"url"`
}

type imageMetadata struct {
	Key        string     `json:"key"`
	Name       string     `json:"name"`
	Pathname   string     `json:"pathname"`
	OriginName string     `json:"origin_name"`
	Size       float64    `json:"size"`
	MIMEType   string     `json:"mimetype"`
	Extension  string     `json:"extension"`
	MD5        string     `json:"md5"`
	SHA1       string     `json:"sha1"`
	Links      imageLinks `json:"links"`
}

func (api *imageAPI) metadata(image imageRecord) imageMetadata {
	return imageMetadata{
		Key: image.key, Name: image.name, Pathname: image.name, OriginName: image.originName,
		Size: float64(image.sizeBytes) / 1024, MIMEType: image.mimeType, Extension: image.extension,
		MD5: image.md5, SHA1: image.sha1,
		Links: imageLinks{URL: api.publicURL.JoinPath("i", image.name).String()},
	}
}

type listedImage struct {
	imageMetadata
	Width  int    `json:"width"`
	Height int    `json:"height"`
	Date   string `json:"date"`
}

type listedPage struct {
	CurrentPage int64         `json:"current_page"`
	LastPage    int64         `json:"last_page"`
	PerPage     int           `json:"per_page"`
	Total       int64         `json:"total"`
	Data        []listedImage `json:"data"`
}

func parseImagePage(rawQuery string) (imagePageQuery, error) {
	query, err := url.ParseQuery(rawQuery)
	if err != nil {
		return imagePageQuery{}, errors.New("Invalid query string")
	}
	page := int64(1)
	if query.Has("page") {
		page, err = strconv.ParseInt(query.Get("page"), 10, 32)
		if err != nil || page < 1 {
			return imagePageQuery{}, errors.New("Invalid page number")
		}
	}
	var order string
	switch query.Get("order") {
	case "", "newest":
		order = "created_at DESC, id DESC"
	case "earliest":
		order = "created_at ASC, id ASC"
	case "utmost":
		order = "size_bytes DESC, id DESC"
	case "least":
		order = "size_bytes ASC, id ASC"
	default:
		return imagePageQuery{}, errors.New("Invalid order")
	}
	keyword := query.Get("keyword")
	if len(keyword) > 1024 {
		return imagePageQuery{}, errors.New("Keyword is too long")
	}
	return imagePageQuery{page: page, order: order, keyword: keyword}, nil
}

func (api *imageAPI) list(w http.ResponseWriter, r *http.Request) {
	query, err := parseImagePage(r.URL.RawQuery)
	if err != nil {
		writeAPI(w, http.StatusBadRequest, err.Error(), nil)
		return
	}
	images, total, err := api.store.list(r.Context(), query)
	if err != nil {
		writeInternalError(w, "List images", err)
		return
	}
	page := listedPage{
		CurrentPage: query.page, LastPage: (max(total, 1)-1)/pageSize + 1, PerPage: pageSize,
		Total: total, Data: make([]listedImage, 0, len(images)),
	}
	for _, image := range images {
		page.Data = append(page.Data, listedImage{
			imageMetadata: api.metadata(image),
			Width:         image.width, Height: image.height,
			Date: time.Unix(0, image.createdAt).UTC().Format(time.DateTime),
		})
	}
	writeAPI(w, http.StatusOK, "Success", page)
}

func (api *imageAPI) remove(w http.ResponseWriter, r *http.Request) {
	if err := api.store.remove(r.Context(), r.PathValue("key")); err != nil {
		writeInternalError(w, "Delete image", err)
		return
	}
	writeAPI(w, http.StatusOK, "Image deleted", nil)
}

func (api *imageAPI) strategies(w http.ResponseWriter, _ *http.Request) {
	type strategy struct {
		ID   int    `json:"id"`
		Name string `json:"name"`
	}
	writeAPI(w, http.StatusOK, "Success", struct {
		Strategies []strategy `json:"strategies"`
	}{Strategies: []strategy{{ID: localStrategyID, Name: "Local"}}})
}

func (api *imageAPI) serveImage(w http.ResponseWriter, r *http.Request) {
	w.Header().Set("Cache-Control", "no-store")
	w.Header().Set("X-Content-Type-Options", "nosniff")
	name := r.PathValue("name")
	if !imageNamePattern.MatchString(name) {
		http.NotFound(w, r)
		return
	}
	get := r.Method == http.MethodGet
	if get {
		select {
		case api.downloads <- struct{}{}:
			defer func() { <-api.downloads }()
		default:
			w.Header().Set("Retry-After", "1")
			http.Error(w, "Server busy", http.StatusServiceUnavailable)
			return
		}
	}
	mimeType, size, content, err := api.store.read(r.Context(), name, get)
	if errors.Is(err, sql.ErrNoRows) {
		http.NotFound(w, r)
		return
	}
	if err != nil {
		log.Printf("Read image: %v", err)
		http.Error(w, "Internal server error", http.StatusInternalServerError)
		return
	}
	w.Header().Set("Content-Type", mimeType)
	w.Header().Set("Content-Length", strconv.FormatInt(size, 10))
	w.WriteHeader(http.StatusOK)
	if get {
		_, _ = w.Write(content)
	}
}
