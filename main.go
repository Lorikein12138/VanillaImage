package main

import (
	"context"
	"io"
	"log"
	"net/http"
	"os"
	"time"
)

const defaultAddress = "127.0.0.1:8080"

func newHandler(api *imageAPI) http.Handler {
	mux := http.NewServeMux()
	mux.HandleFunc("GET /healthz", func(w http.ResponseWriter, _ *http.Request) {
		w.Header().Set("Content-Type", "text/plain; charset=utf-8")
		_, _ = io.WriteString(w, "ok\n")
	})
	if api != nil {
		api.register(mux)
	}
	return mux
}

func main() {
	if err := run(); err != nil {
		log.Fatal(err)
	}
}

func run() error {
	ctx, cancel := context.WithTimeout(context.Background(), 10*time.Second)
	api, err := openImageAPI(ctx)
	cancel()
	if err != nil {
		return err
	}
	if api != nil {
		defer api.store.Close()
	}

	address := os.Getenv("VANILLAIMAGE_LISTEN_ADDR")
	if address == "" {
		address = defaultAddress
	}
	server := &http.Server{
		Addr:              address,
		Handler:           newHandler(api),
		ReadHeaderTimeout: 5 * time.Second,
		ReadTimeout:       30 * time.Second,
		WriteTimeout:      60 * time.Second,
		IdleTimeout:       60 * time.Second,
	}

	log.Printf("VanillaImage listening on http://%s", server.Addr)
	return server.ListenAndServe()
}
