package handler

import (
	"database/sql"

	"github.com/gofiber/fiber/v3"

	"github.com/wendi/monolith-api/internal/cache"
)

// ProfileHandler handles public manifest and dossier requests
type ProfileHandler struct {
	db    *sql.DB
	cache *cache.Store
}

// NewProfileHandler instantiates profile handler
func NewProfileHandler(db *sql.DB, cache *cache.Store) *ProfileHandler {
	return &ProfileHandler{db: db, cache: cache}
}

// GetManifest serves full profile, competencies, and engine configurations sub-0.1ms from RAM
func (h *ProfileHandler) GetManifest(c fiber.Ctx) error {
	c.Set("Content-Type", "application/json")
	return c.Send(h.cache.GetManifestRaw())
}
