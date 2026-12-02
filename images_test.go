package main

import (
	"bytes"
	"context"
	"crypto/md5"
	"crypto/sha1"
	"encoding/binary"
	"encoding/json"
	"fmt"
	"hash/crc32"
	"image"
	"image/jpeg"
	"image/png"
	"io"
	"mime/multipart"
	"net/http"
	"net/http/httptest"
	"net/url"
	"os"
	"path/filepath"
	"strconv"
	"strings"
	"testing"
	"time"
)

const testToken = "test-image-service-token-0123456789"

func TestImageAPIConfiguration(t *testing.T) {
	directory := filepath.Join(t.TempDir(), "unused")
	t.Setenv("VANILLAIMAGE_DATA_DIR", directory)
	t.Setenv("VANILLAIMAGE_PUBLIC_URL", "invalid URL")
	t.Setenv("VANILLAIMAGE_TOKEN", "")
	api, err := openImageAPI(t.Context())
	if err != nil || api != nil {
		t.Fatalf("open disabled API = %v, %v", api, err)
	}
	disabled := newHandler(api)
	if response := sendRequest(disabled, "GET", "/healthz", nil, "", ""); response.Code != 200 {
		t.Fatalf("health status = %d", response.Code)
	}
	if response := sendRequest(disabled, "GET", "/api/v1/images", nil, "", ""); response.Code != 404 {
		t.Fatalf("disabled image API status = %d", response.Code)
	}
	t.Setenv("VANILLAIMAGE_TOKEN", "short")
	if _, err := openImageAPI(t.Context()); err == nil {
		t.Fatal("short token was accepted")
	}
	t.Setenv("VANILLAIMAGE_TOKEN", testToken)
	if _, err := openImageAPI(t.Context()); err == nil {
		t.Fatal("invalid public URL was accepted")
	}
	if _, err := os.Stat(directory); !os.IsNotExist(err) {
		t.Fatalf("data directory unexpectedly accessed, stat error = %v", err)
	}
}

func TestImageAPIAuthentication(t *testing.T) {
	_, handler := testImageAPI(t)
	routes := [][2]string{
		{"POST", "/api/v1/upload"}, {"GET", "/api/v1/images"},
		{"DELETE", "/api/v1/images/missing"}, {"GET", "/api/v1/strategies"},
	}
	for _, route := range routes {
		for _, token := range []string{"", "wrong-token"} {
			response := sendRequest(handler, route[0], route[1], strings.NewReader("invalid"), "", token)
			if response.Code != 401 || response.Header().Get("WWW-Authenticate") != "Bearer" {
				t.Errorf("%s %s: status = %d, body = %s", route[0], route[1], response.Code, response.Body)
			}
		}
	}
	response := sendRequest(handler, "GET", "/api/v1/strategies", nil, "", testToken)
	if data := checkedData(t, response, 200); string(data) != `{"strategies":[{"id":1,"name":"Local"}]}` {
		t.Fatalf("strategies = %s", data)
	}
}

func TestImageLifecycle(t *testing.T) {
	api, handler := testImageAPI(t)
	pngData := sampleImage(t, "png")
	jpegData := sampleImage(t, "jpg")
	pngImage := uploadImage(t, handler, "test.jpg", pngData, "")
	jpegImage := uploadImage(t, handler, "actual.png", jpegData, "1")
	for _, fixture := range []struct {
		metadata imageMetadata
		content  []byte
		original string
		mimeType string
		ext      string
	}{
		{pngImage, pngData, "test.jpg", "image/png", "png"},
		{jpegImage, jpegData, "actual.png", "image/jpeg", "jpg"},
	} {
		m := fixture.metadata
		if len(m.Key) != 32 || m.Name != m.Key+"."+fixture.ext || m.Pathname != m.Name ||
			m.OriginName != fixture.original || m.MIMEType != fixture.mimeType || m.Extension != fixture.ext ||
			m.Size != float64(len(fixture.content))/1024 ||
			m.MD5 != fmt.Sprintf("%x", md5.Sum(fixture.content)) ||
			m.SHA1 != fmt.Sprintf("%x", sha1.Sum(fixture.content)) ||
			m.Links.URL != "https://images.example.test/gallery/i/"+m.Name {
			t.Fatalf("unexpected metadata: %+v", m)
		}
	}
	if pngImage.Key == jpegImage.Key {
		t.Fatal("uploads were assigned the same key")
	}
	if err := api.store.Close(); err != nil {
		t.Fatal(err)
	}
	info, err := os.Stat(filepath.Join(os.Getenv("VANILLAIMAGE_DATA_DIR"), "images.sqlite3"))
	if err != nil {
		t.Fatal(err)
	}
	if info.Size() == 0 {
		t.Fatal("expected a nonempty database at the configured path")
	}
	reopened, err := openImageAPI(t.Context())
	if err != nil {
		t.Fatal(err)
	}
	defer reopened.store.Close()
	handler = newHandler(reopened)

	images := listImages(t, handler, "")
	if images.Total != 2 || len(images.Data) != 2 || images.Data[1].imageMetadata != pngImage ||
		images.Data[1].Width != 2 || images.Data[1].Height != 3 {
		t.Fatalf("list after reopen = %+v", images)
	}
	if _, err := time.Parse(time.DateTime, images.Data[1].Date); err != nil {
		t.Fatalf("unexpected date: %v", err)
	}
	for _, method := range []string{"GET", "HEAD"} {
		response := sendRequest(handler, method, "/i/"+pngImage.Name, nil, "", "")
		if response.Code != 200 || response.Header().Get("Content-Type") != "image/png" ||
			response.Header().Get("Content-Length") != strconv.Itoa(len(pngData)) ||
			response.Header().Get("X-Content-Type-Options") != "nosniff" ||
			response.Header().Get("Cache-Control") != "no-store" {
			t.Fatalf("%s response status = %d, headers = %v", method, response.Code, response.Header())
		}
		if method == "GET" && !bytes.Equal(response.Body.Bytes(), pngData) || method == "HEAD" && response.Body.Len() != 0 {
			t.Fatalf("%s response has unexpected body length %d", method, response.Body.Len())
		}
	}
	for range 2 {
		response := sendRequest(handler, "DELETE", "/api/v1/images/"+pngImage.Key, nil, "", testToken)
		if data := checkedData(t, response, 200); string(data) != "{}" {
			t.Fatalf("delete data = %s", data)
		}
	}
	if response := sendRequest(handler, "GET", "/i/"+pngImage.Name, nil, "", ""); response.Code != 404 {
		t.Fatalf("deleted image status = %d", response.Code)
	}
	if images := listImages(t, handler, ""); images.Total != 1 || len(images.Data) != 1 || images.Data[0].Key != jpegImage.Key {
		t.Fatalf("list after deletion = %+v", images)
	}
}

func TestImagePagination(t *testing.T) {
	_, handler := testImageAPI(t)
	first := uploadImage(t, handler, "only_%_match.jpg", sampleImage(t, "jpg"), "")
	pngData := sampleImage(t, "png")
	var last imageMetadata
	for n := range pageSize {
		last = uploadImage(t, handler, fmt.Sprintf("photo-%d.png", n), pngData, "")
	}
	page1 := listImages(t, handler, "")
	if page1.Total != 41 || page1.LastPage != 2 || page1.PerPage != 40 || page1.CurrentPage != 1 ||
		len(page1.Data) != 40 || page1.Data[0].Key != last.Key {
		t.Fatalf("page 1 = %+v", page1)
	}
	page2 := listImages(t, handler, "?page=2")
	if page2.CurrentPage != 2 || len(page2.Data) != 1 || page2.Data[0].Key != first.Key {
		t.Fatalf("page 2 = %+v", page2)
	}
	page3 := listImages(t, handler, "?page=3")
	if page3.CurrentPage != 3 || page3.Data == nil || len(page3.Data) != 0 {
		t.Fatalf("page 3 = %+v", page3)
	}
	filtered := listImages(t, handler, "?keyword="+url.QueryEscape("_%_"))
	if filtered.Total != 1 || filtered.LastPage != 1 || len(filtered.Data) != 1 || filtered.Data[0].Key != first.Key {
		t.Fatalf("literal keyword page = %+v", filtered)
	}
	for order, wantFirst := range map[string]string{
		"newest": last.Key, "earliest": first.Key, "utmost": first.Key,
	} {
		if got := listImages(t, handler, "?order="+order); got.Data[0].Key != wantFirst {
			t.Errorf("order %s first key = %s, want %s", order, got.Data[0].Key, wantFirst)
		}
	}
	if got := listImages(t, handler, "?order=least"); got.Data[0].Key == first.Key {
		t.Fatal("least order starts with the largest image")
	}
	for _, query := range []string{"?page=0", "?page=2147483648", "?order=invalid"} {
		checkedData(t, sendRequest(handler, "GET", "/api/v1/images"+query, nil, "", testToken), 400)
	}
}

func TestInvalidUploadsAndLimits(t *testing.T) {
	api, handler := testImageAPI(t)
	pngData := sampleImage(t, "png")
	for _, fixture := range []struct {
		name     string
		content  []byte
		strategy string
		status   int
	}{
		{"UnsupportedFormat", []byte("GIF89a"), "", 415},
		{"TruncatedImage", pngData[:len(pngData)-8], "", 400},
		{"EdgeLimit", pngDimensions(pngData, maxImageEdge+1, 1), "", 413},
		{"PixelLimit", pngDimensions(pngData, 4096, 4096), "", 413},
		{"InvalidStrategy", pngData, "2", 400},
		{"MissingFile", nil, "1", 400},
	} {
		t.Run(fixture.name, func(t *testing.T) {
			name := "file.png"
			if fixture.content == nil {
				name = ""
			}
			body, contentType := multipartRequest(t, name, fixture.content, fixture.strategy)
			checkedData(t, sendRequest(handler, "POST", "/api/v1/upload", body, contentType, testToken), fixture.status)
		})
	}
	body, contentType := multipartRequest(t, "too-large.png", nil, "")
	form := body.Bytes()
	split := bytes.Index(form, []byte("\r\n\r\n")) + 4
	largeFile := io.MultiReader(bytes.NewReader(form[:split]), io.LimitReader(zeroReader{}, maxImageBytes+1), bytes.NewReader(form[split:]))
	checkedData(t, sendRequest(handler, "POST", "/api/v1/upload", largeFile, contentType, testToken), 413)
	valid, contentType := multipartRequest(t, "valid.png", pngData, "")
	oversizedBody := io.MultiReader(valid, io.LimitReader(zeroReader{}, maxUploadBytes))
	checkedData(t, sendRequest(handler, "POST", "/api/v1/upload", oversizedBody, contentType, testToken), 413)

	for range cap(api.uploads) {
		api.uploads <- struct{}{}
	}
	busy := sendRequest(handler, "POST", "/api/v1/upload", nil, "", testToken)
	checkedData(t, busy, 503)
	if busy.Header().Get("Retry-After") != "1" {
		t.Fatal("busy response is missing Retry-After")
	}
	if images := listImages(t, handler, ""); images.Total != 0 || images.Data == nil || images.LastPage != 1 {
		t.Fatalf("rejected uploads persisted data: %+v", images)
	}
}

func TestConcurrentImageWrites(t *testing.T) {
	_, handler := testImageAPI(t)
	content := sampleImage(t, "png")
	responses := make(chan *httptest.ResponseRecorder, 2)
	for n := range 2 {
		body, contentType := multipartRequest(t, fmt.Sprintf("image-%d.png", n), content, "")
		go func() {
			responses <- sendRequest(handler, "POST", "/api/v1/upload", body, contentType, testToken)
		}()
	}
	for range 2 {
		checkedData(t, <-responses, 200)
	}
	images := listImages(t, handler, "")
	if images.Total != 2 || len(images.Data) != 2 || images.Data[0].Key == images.Data[1].Key {
		t.Fatalf("concurrent writes produced an invalid page: %+v", images)
	}
	for _, image := range images.Data {
		response := sendRequest(handler, "GET", "/i/"+image.Name, nil, "", "")
		if response.Code != 200 || !bytes.Equal(response.Body.Bytes(), content) {
			t.Fatalf("image %s failed to round-trip, status = %d", image.Key, response.Code)
		}
		go func() {
			responses <- sendRequest(handler, "DELETE", "/api/v1/images/"+image.Key, nil, "", testToken)
		}()
	}
	for range 2 {
		checkedData(t, <-responses, 200)
	}
	if images := listImages(t, handler, ""); images.Total != 0 {
		t.Fatalf("concurrent deletions left %d records", images.Total)
	}
}

func TestStorageFailureLeavesNoImage(t *testing.T) {
	api, handler := testImageAPI(t)
	_, err := api.store.ExecContext(t.Context(), `CREATE TRIGGER fail_image_write
		AFTER INSERT ON images BEGIN SELECT RAISE(ABORT, 'test write failure'); END`)
	if err != nil {
		t.Fatal(err)
	}
	body, contentType := multipartRequest(t, "image.png", sampleImage(t, "png"), "")
	response := sendRequest(handler, "POST", "/api/v1/upload", body, contentType, testToken)
	if data := checkedData(t, response, 500); string(data) != "{}" || strings.Contains(response.Body.String(), "test write failure") {
		t.Fatalf("internal error exposed details: %s", response.Body)
	}
	if images := listImages(t, handler, ""); images.Total != 0 || len(images.Data) != 0 {
		t.Fatalf("failed write left image data: %+v", images)
	}
}

func testImageAPI(t *testing.T) (*imageAPI, http.Handler) {
	t.Helper()
	t.Setenv("VANILLAIMAGE_TOKEN", testToken)
	t.Setenv("VANILLAIMAGE_DATA_DIR", filepath.Join(t.TempDir(), "data # gallery"))
	t.Setenv("VANILLAIMAGE_PUBLIC_URL", "https://images.example.test/gallery/")
	ctx, cancel := context.WithTimeout(t.Context(), 5*time.Second)
	defer cancel()
	api, err := openImageAPI(ctx)
	if err != nil {
		t.Fatal(err)
	}
	t.Cleanup(func() { _ = api.store.Close() })
	return api, newHandler(api)
}

func sendRequest(handler http.Handler, method, target string, body io.Reader, contentType, token string) *httptest.ResponseRecorder {
	request := httptest.NewRequest(method, target, body)
	request.Header.Set("Content-Type", contentType)
	if token != "" {
		request.Header.Set("Authorization", "Bearer "+token)
	}
	request.Host = "untrusted.example.test"
	request.Header.Set("X-Forwarded-Host", "untrusted-forwarded.example.test")
	response := httptest.NewRecorder()
	handler.ServeHTTP(response, request)
	return response
}

func checkedData(t *testing.T, response *httptest.ResponseRecorder, status int) json.RawMessage {
	t.Helper()
	if response.Code != status {
		t.Fatalf("status = %d, want %d, body = %s", response.Code, status, response.Body)
	}
	var envelope struct {
		Status  bool            `json:"status"`
		Message string          `json:"message"`
		Data    json.RawMessage `json:"data"`
	}
	if err := json.Unmarshal(response.Body.Bytes(), &envelope); err != nil {
		t.Fatal(err)
	}
	if envelope.Status != (status < 400) || envelope.Message == "" || len(envelope.Data) == 0 {
		t.Fatalf("invalid response envelope: %s", response.Body)
	}
	return envelope.Data
}

func listImages(t *testing.T, handler http.Handler, query string) listedPage {
	t.Helper()
	response := sendRequest(handler, "GET", "/api/v1/images"+query, nil, "", testToken)
	var page listedPage
	if err := json.Unmarshal(checkedData(t, response, 200), &page); err != nil {
		t.Fatal(err)
	}
	return page
}

func uploadImage(t *testing.T, handler http.Handler, name string, content []byte, strategy string) imageMetadata {
	t.Helper()
	body, contentType := multipartRequest(t, name, content, strategy)
	response := sendRequest(handler, "POST", "/api/v1/upload", body, contentType, testToken)
	var image imageMetadata
	if err := json.Unmarshal(checkedData(t, response, 200), &image); err != nil {
		t.Fatal(err)
	}
	return image
}

func multipartRequest(t *testing.T, name string, content []byte, strategy string) (*bytes.Buffer, string) {
	t.Helper()
	var body bytes.Buffer
	form := multipart.NewWriter(&body)
	if name != "" {
		part, err := form.CreateFormFile("file", name)
		if err != nil {
			t.Fatal(err)
		}
		if _, err := part.Write(content); err != nil {
			t.Fatal(err)
		}
	}
	if strategy != "" {
		if err := form.WriteField("strategy_id", strategy); err != nil {
			t.Fatal(err)
		}
	}
	if err := form.Close(); err != nil {
		t.Fatal(err)
	}
	return &body, form.FormDataContentType()
}

func sampleImage(t *testing.T, format string) []byte {
	t.Helper()
	pixels := image.NewRGBA(image.Rect(0, 0, 2, 3))
	var buffer bytes.Buffer
	var err error
	if format == "png" {
		err = png.Encode(&buffer, pixels)
	} else {
		err = jpeg.Encode(&buffer, pixels, nil)
	}
	if err != nil {
		t.Fatal(err)
	}
	return buffer.Bytes()
}

func pngDimensions(data []byte, width, height uint32) []byte {
	header := bytes.Clone(data)
	// Update the first chunk's dimensions and checksum without a large fixture.
	binary.BigEndian.PutUint32(header[16:20], width)
	binary.BigEndian.PutUint32(header[20:24], height)
	binary.BigEndian.PutUint32(header[29:33], crc32.ChecksumIEEE(header[12:29]))
	return header
}

type zeroReader struct{}

func (zeroReader) Read(data []byte) (int, error) {
	clear(data)
	return len(data), nil
}
