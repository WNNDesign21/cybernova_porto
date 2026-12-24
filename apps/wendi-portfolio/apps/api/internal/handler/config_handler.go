package handler

import (
	"database/sql"
	"fmt"
	"strings"

	"github.com/gofiber/fiber/v3"

	"github.com/wendi/monolith-api/internal/cache"
	"github.com/wendi/monolith-api/internal/model"
)

// ConfigHandler handles engine shader and physics configuration
type ConfigHandler struct {
	db    *sql.DB
	cache *cache.Store
}

// NewConfigHandler creates config handler instance
func NewConfigHandler(db *sql.DB, cache *cache.Store) *ConfigHandler {
	return &ConfigHandler{db: db, cache: cache}
}

// GetEngineConfig serves dynamic shader uniforms sub-0.1ms directly from in-memory cache
func (h *ConfigHandler) GetEngineConfig(c fiber.Ctx) error {
	c.Set("Content-Type", "application/json")
	return c.Send(h.cache.GetEngineConfigRaw())
}

// UpdateEngineConfig allows admin to mutate dynamic uniforms and immediately flushes the memory cache
func (h *ConfigHandler) UpdateEngineConfig(c fiber.Ctx) error {
	var req model.UpdateConfigRequest
	if err := c.Bind().JSON(&req); err != nil {
		return c.Status(fiber.StatusBadRequest).JSON(fiber.Map{
			"success": false,
			"error":   "Malformed JSON request body",
		})
	}

	// Dynamic SQL construction with strict parameter bindings (Zero SQL injection)
	var sets []string
	var args []interface{}

	if req.ParticleCount != nil {
		sets = append(sets, "particle_count = ?")
		args = append(args, *req.ParticleCount)
	}
	if req.ParticleSize != nil {
		sets = append(sets, "particle_size = ?")
		args = append(args, *req.ParticleSize)
	}
	if req.NoiseIntensity != nil {
		sets = append(sets, "noise_intensity = ?")
		args = append(args, *req.NoiseIntensity)
	}
	if req.CameraDamping != nil {
		sets = append(sets, "camera_damping = ?")
		args = append(args, *req.CameraDamping)
	}
	if req.DisplacementScale != nil {
		sets = append(sets, "displacement_scale = ?")
		args = append(args, *req.DisplacementScale)
	}
	if req.GypsumRoughness != nil {
		sets = append(sets, "gypsum_roughness = ?")
		args = append(args, *req.GypsumRoughness)
	}

	if len(sets) == 0 {
		return c.Status(fiber.StatusBadRequest).JSON(fiber.Map{
			"success": false,
			"error":   "No configuration fields to update",
		})
	}

	query := fmt.Sprintf("UPDATE engine_configs SET %s WHERE id = 'engine-primary'", strings.Join(sets, ", "))
	_, err := h.db.Exec(query, args...)
	if err != nil {
		return c.Status(fiber.StatusInternalServerError).JSON(fiber.Map{
			"success": false,
			"error":   "Database mutation failed",
		})
	}

	// Invalidate and reload in-memory cache immediately
	if err := h.cache.Invalidate(); err != nil {
		return c.Status(fiber.StatusInternalServerError).JSON(fiber.Map{
			"success": false,
			"error":   "Cache invalidation synchronization error",
		})
	}

	c.Set("Content-Type", "application/json")
	return c.Send(h.cache.GetEngineConfigRaw())
}
