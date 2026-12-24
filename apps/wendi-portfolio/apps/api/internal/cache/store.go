package cache

import (
	"database/sql"
	"encoding/json"
	"fmt"
	"log"
	"sync"
	"sync/atomic"

	"github.com/wendi/monolith-api/internal/model"
)

// Store provides sub-100 microsecond read cache backed by atomic pointers
type Store struct {
	db              *sql.DB
	manifestBytes   atomic.Pointer[[]byte]
	engineBytes     atomic.Pointer[[]byte]
	currentEngine   atomic.Pointer[model.EngineConfig]
	currentProfile  atomic.Pointer[model.Profile]
	currentComp     atomic.Pointer[[]model.Competency]
	writeMu         sync.Mutex
}

// NewStore instantiates zero-allocation in-memory cache
func NewStore(db *sql.DB) *Store {
	return &Store{
		db: db,
	}
}

// Warmup loads all hot-path read queries directly into RAM
func (s *Store) Warmup() error {
	s.writeMu.Lock()
	defer s.writeMu.Unlock()

	// 1. Fetch Profile
	var p model.Profile
	err := s.db.QueryRow(`
		SELECT id, codename, title, doctrine, status, location, created_at, updated_at 
		FROM profiles LIMIT 1
	`).Scan(&p.ID, &p.Codename, &p.Title, &p.Doctrine, &p.Status, &p.Location, &p.CreatedAt, &p.UpdatedAt)
	if err != nil {
		return fmt.Errorf("warmup profile failed: %w", err)
	}

	// 2. Fetch Competencies
	rows, err := s.db.Query(`
		SELECT id, category, designation, proficiency, COALESCE(metadata, '{}'), sort_order, created_at 
		FROM competencies ORDER BY sort_order ASC
	`)
	if err != nil {
		return fmt.Errorf("warmup competencies failed: %w", err)
	}
	defer rows.Close()

	var comps []model.Competency
	for rows.Next() {
		var c model.Competency
		if err := rows.Scan(&c.ID, &c.Category, &c.Designation, &c.Proficiency, &c.Metadata, &c.SortOrder, &c.CreatedAt); err != nil {
			return err
		}
		comps = append(comps, c)
	}
	if err := rows.Err(); err != nil {
		return fmt.Errorf("competencies rows error: %w", err)
	}

	// 3. Fetch Engine Config
	var ec model.EngineConfig
	err = s.db.QueryRow(`
		SELECT id, particle_count, particle_size, noise_intensity, camera_damping, displacement_scale, gypsum_roughness, updated_at 
		FROM engine_configs LIMIT 1
	`).Scan(&ec.ID, &ec.ParticleCount, &ec.ParticleSize, &ec.NoiseIntensity, &ec.CameraDamping, &ec.DisplacementScale, &ec.GypsumRoughness, &ec.UpdatedAt)
	if err != nil {
		return fmt.Errorf("warmup engine_config failed: %w", err)
	}

	// 4. Assemble Manifest
	manifest := model.ManifestResponse{
		Profile:      &p,
		Competencies: comps,
		EngineConfig: &ec,
		LatencySLAs:  "< 0.1ms IN-MEMORY RAM",
	}

	rawManifest, err := json.Marshal(model.APIResponse{Success: true, Data: manifest})
	if err != nil {
		return err
	}

	rawEngine, err := json.Marshal(model.APIResponse{Success: true, Data: ec})
	if err != nil {
		return err
	}

	// Atomic update in RAM
	s.manifestBytes.Store(&rawManifest)
	s.engineBytes.Store(&rawEngine)
	s.currentEngine.Store(&ec)
	s.currentProfile.Store(&p)
	s.currentComp.Store(&comps)

	log.Println("[CACHE] In-Memory Cache warmed up successfully. Read paths ready for sub-100µs SLA.")
	return nil
}

// GetManifestRaw returns pre-serialized JSON bytes directly from memory without allocations
func (s *Store) GetManifestRaw() []byte {
	ptr := s.manifestBytes.Load()
	if ptr == nil {
		return []byte(`{"success":false,"message":"cache warming"}`)
	}
	return *ptr
}

// GetEngineConfigRaw returns pre-serialized Engine Config JSON bytes directly from memory
func (s *Store) GetEngineConfigRaw() []byte {
	ptr := s.engineBytes.Load()
	if ptr == nil {
		return []byte(`{"success":false,"message":"cache warming"}`)
	}
	return *ptr
}

// Invalidate triggers an instant cache reload from MySQL
func (s *Store) Invalidate() error {
	return s.Warmup()
}
