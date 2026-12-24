package handler

import (
	"database/sql"
	"html"
	"regexp"
	"strings"

	"github.com/gofiber/fiber/v3"
	"github.com/google/uuid"

	"github.com/wendi/monolith-api/internal/model"
)

var (
	rxCallsign = regexp.MustCompile(`^[a-zA-Z0-9_\-\.\s]{2,64}$`)
	rxVector   = regexp.MustCompile(`^[a-zA-Z0-9_\-\.\@\+\/]{3,128}$`)
)

// TransmissionHandler manages terminal transmissions
type TransmissionHandler struct {
	db *sql.DB
}

// NewTransmissionHandler creates new handler instance
func NewTransmissionHandler(db *sql.DB) *TransmissionHandler {
	return &TransmissionHandler{db: db}
}

// Submit validates, sanitizes, and records visitor contact submissions
func (h *TransmissionHandler) Submit(c fiber.Ctx) error {
	var req model.TransmissionRequest
	if err := c.Bind().JSON(&req); err != nil {
		return c.Status(fiber.StatusBadRequest).JSON(fiber.Map{
			"success": false,
			"error":   "Malformed JSON transmission body",
		})
	}

	// Trim whitespace
	callsign := strings.TrimSpace(req.Callsign)
	vector := strings.TrimSpace(req.Vector)
	payload := strings.TrimSpace(req.Payload)

	// Strict Regex Validation
	if !rxCallsign.MatchString(callsign) {
		return c.Status(fiber.StatusBadRequest).JSON(fiber.Map{
			"success": false,
			"error":   "Callsign invalid. Only alphanumeric, dashes, dots allowed (2-64 chars).",
		})
	}

	if !rxVector.MatchString(vector) {
		return c.Status(fiber.StatusBadRequest).JSON(fiber.Map{
			"success": false,
			"error":   "Transmission vector (email/handle) invalid (3-128 chars).",
		})
	}

	if len(payload) < 4 || len(payload) > 4096 {
		return c.Status(fiber.StatusBadRequest).JSON(fiber.Map{
			"success": false,
			"error":   "Payload must be between 4 and 4096 characters.",
		})
	}

	// Rigid HTML Sanitization to prevent stored XSS
	cleanCallsign := html.EscapeString(callsign)
	cleanVector := html.EscapeString(vector)
	cleanPayload := html.EscapeString(payload)
	ipOrigin := c.IP()

	txID := uuid.New().String()
	_, err := h.db.Exec(`
		INSERT INTO transmissions (id, callsign, vector, payload, ip_origin, status) 
		VALUES (?, ?, ?, ?, ?, 'PENDING')
	`, txID, cleanCallsign, cleanVector, cleanPayload, ipOrigin)

	if err != nil {
		return c.Status(fiber.StatusInternalServerError).JSON(fiber.Map{
			"success": false,
			"error":   "Failed to persist transmission log",
		})
	}

	return c.Status(fiber.StatusCreated).JSON(model.APIResponse{
		Success: true,
		Message: "Transmission encoded and logged into Monolith memory.",
		Data: fiber.Map{
			"id":       txID,
			"callsign": cleanCallsign,
		},
	})
}

// ListTransmissions retrieves dispatches for authenticated admin
func (h *TransmissionHandler) ListTransmissions(c fiber.Ctx) error {
	rows, err := h.db.Query(`
		SELECT id, callsign, vector, payload, ip_origin, status, created_at 
		FROM transmissions ORDER BY created_at DESC LIMIT 50
	`)
	if err != nil {
		return c.Status(fiber.StatusInternalServerError).JSON(fiber.Map{
			"success": false,
			"error":   "Query transmission log failed",
		})
	}
	defer rows.Close()

	list := make([]model.Transmission, 0)
	for rows.Next() {
		var t model.Transmission
		if err := rows.Scan(&t.ID, &t.Callsign, &t.Vector, &t.Payload, &t.IPOrigin, &t.Status, &t.CreatedAt); err != nil {
			return err
		}
		list = append(list, t)
	}
	if err := rows.Err(); err != nil {
		return c.Status(fiber.StatusInternalServerError).JSON(fiber.Map{
			"success": false,
			"error":   "Error iterating transmission records",
		})
	}

	return c.JSON(model.APIResponse{
		Success: true,
		Data:    list,
	})
}
