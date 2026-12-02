package main

import (
	"context"
	"database/sql"
	"net/url"
	"os"
	"path/filepath"
	"strings"

	_ "modernc.org/sqlite"
)

const imageSchemaV1 = `CREATE TABLE IF NOT EXISTS images (
	id INTEGER PRIMARY KEY,
	key TEXT NOT NULL UNIQUE,
	name TEXT NOT NULL UNIQUE,
	origin_name TEXT NOT NULL,
	size_bytes INTEGER NOT NULL,
	mimetype TEXT NOT NULL,
	extension TEXT NOT NULL,
	md5 TEXT NOT NULL,
	sha1 TEXT NOT NULL,
	width INTEGER NOT NULL,
	height INTEGER NOT NULL,
	created_at INTEGER NOT NULL,
	content BLOB NOT NULL
)`

const imageColumns = `key, name, origin_name, size_bytes, mimetype, extension,
	md5, sha1, width, height, created_at`

type imageRecord struct {
	key, name, originName, mimeType, extension, md5, sha1 string
	sizeBytes, createdAt                                  int64
	width, height                                         int
}

type imageStore struct {
	*sql.DB
}

func openStore(ctx context.Context, directory string) (*imageStore, error) {
	if err := os.MkdirAll(directory, 0o700); err != nil {
		return nil, err
	}
	filename, err := filepath.Abs(filepath.Join(directory, "images.sqlite3"))
	if err != nil {
		return nil, err
	}
	// Create the file before SQLite opens it so new Unix databases start private.
	file, err := os.OpenFile(filename, os.O_RDONLY|os.O_CREATE, 0o600)
	if err != nil {
		return nil, err
	}
	if err := file.Close(); err != nil {
		return nil, err
	}
	filePath := filepath.ToSlash(filename)
	if !strings.HasPrefix(filePath, "/") {
		filePath = "/" + filePath
	}
	dsn := (&url.URL{Scheme: "file", Path: filePath}).String()
	db, err := sql.Open("sqlite", dsn)
	if err != nil {
		return nil, err
	}
	// One connection serializes local writes and preserves snapshot boundaries.
	db.SetMaxOpenConns(1)
	if _, err := db.ExecContext(ctx, imageSchemaV1); err != nil {
		_ = db.Close()
		return nil, err
	}
	return &imageStore{DB: db}, nil
}

func (s *imageStore) insert(ctx context.Context, image imageRecord, content []byte) error {
	_, err := s.ExecContext(ctx, `INSERT INTO images (`+imageColumns+`, content)
		VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)`,
		image.key, image.name, image.originName, image.sizeBytes, image.mimeType,
		image.extension, image.md5, image.sha1, image.width, image.height, image.createdAt, content)
	return err
}

func (s *imageStore) remove(ctx context.Context, key string) error {
	_, err := s.ExecContext(ctx, "DELETE FROM images WHERE key = ?", key)
	return err
}

type imagePageQuery struct {
	page           int64
	order, keyword string
}

const pageSize = 40

func (s *imageStore) list(ctx context.Context, query imagePageQuery) ([]imageRecord, int64, error) {
	tx, err := s.BeginTx(ctx, &sql.TxOptions{ReadOnly: true})
	if err != nil {
		return nil, 0, err
	}
	defer tx.Rollback()

	const filter = " FROM images WHERE (? = '' OR instr(origin_name, ?) > 0)"
	var total int64
	if err := tx.QueryRowContext(ctx, "SELECT COUNT(*)"+filter, query.keyword, query.keyword).Scan(&total); err != nil {
		return nil, 0, err
	}

	images := make([]imageRecord, 0, pageSize)
	offset := (query.page - 1) * pageSize
	if offset < total {
		// Only the fixed ORDER BY fragments from parseImagePage reach this query.
		rows, err := tx.QueryContext(ctx, "SELECT "+imageColumns+filter+" ORDER BY "+query.order+" LIMIT ? OFFSET ?",
			query.keyword, query.keyword, pageSize, offset)
		if err != nil {
			return nil, 0, err
		}
		defer rows.Close()
		for rows.Next() {
			var image imageRecord
			if err := rows.Scan(&image.key, &image.name, &image.originName, &image.sizeBytes, &image.mimeType,
				&image.extension, &image.md5, &image.sha1, &image.width, &image.height, &image.createdAt); err != nil {
				return nil, 0, err
			}
			images = append(images, image)
		}
		if err := rows.Err(); err != nil {
			return nil, 0, err
		}
	}
	return images, total, tx.Commit()
}

func (s *imageStore) read(ctx context.Context, name string, includeContent bool) (mimeType string, size int64, content []byte, err error) {
	if includeContent {
		err = s.QueryRowContext(ctx, "SELECT mimetype, size_bytes, content FROM images WHERE name = ?", name).
			Scan(&mimeType, &size, &content)
	} else {
		err = s.QueryRowContext(ctx, "SELECT mimetype, size_bytes FROM images WHERE name = ?", name).Scan(&mimeType, &size)
	}
	return
}
