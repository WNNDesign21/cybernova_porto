package model

import "time"

// Profile represents the core architect dossier entity
type Profile struct {
	ID        string    `json:"id" db:"id"`
	Codename  string    `json:"codename" db:"codename"`
	Title     string    `json:"title" db:"title"`
	Doctrine  string    `json:"doctrine" db:"doctrine"`
	Status    string    `json:"status" db:"status"`
	Location  string    `json:"location" db:"location"`
	CreatedAt time.Time `json:"created_at" db:"created_at"`
	UpdatedAt time.Time `json:"updated_at" db:"updated_at"`
}

// Competency represents architectural skill/archive records
type Competency struct {
	ID          string    `json:"id" db:"id"`
	Category    string    `json:"category" db:"category"`
	Designation string    `json:"designation" db:"designation"`
	Proficiency int       `json:"proficiency" db:"proficiency"`
	Metadata    string    `json:"metadata" db:"metadata"`
	SortOrder   int       `json:"sort_order" db:"sort_order"`
	CreatedAt   time.Time `json:"created_at" db:"created_at"`
}

// EngineConfig holds dynamic shader and camera physics values
type EngineConfig struct {
	ID                 string    `json:"id" db:"id"`
	ParticleCount      int       `json:"particle_count" db:"particle_count"`
	ParticleSize       float64   `json:"particle_size" db:"particle_size"`
	NoiseIntensity     float64   `json:"noise_intensity" db:"noise_intensity"`
	CameraDamping      float64   `json:"camera_damping" db:"camera_damping"`
	DisplacementScale  float64   `json:"displacement_scale" db:"displacement_scale"`
	GypsumRoughness    float64   `json:"gypsum_roughness" db:"gypsum_roughness"`
	UpdatedAt          time.Time `json:"updated_at" db:"updated_at"`
}

// Transmission represents contact dispatches sent to the terminal
type Transmission struct {
	ID        string    `json:"id" db:"id"`
	Callsign  string    `json:"callsign" db:"callsign"`
	Vector    string    `json:"vector" db:"vector"`
	Payload   string    `json:"payload" db:"payload"`
	IPOrigin  string    `json:"ip_origin" db:"ip_origin"`
	Status    string    `json:"status" db:"status"`
	CreatedAt time.Time `json:"created_at" db:"created_at"`
}

// Admin represents an authenticated operator
type Admin struct {
	ID           string    `json:"id" db:"id"`
	Username     string    `json:"username" db:"username"`
	PasswordHash string    `json:"-" db:"password_hash"`
	CreatedAt    time.Time `json:"created_at" db:"created_at"`
}
