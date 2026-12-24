package model

// LoginRequest holds credentials payload
type LoginRequest struct {
	Username string `json:"username"`
	Password string `json:"password"`
}

// AuthResponse returns token and metadata
type AuthResponse struct {
	Token     string `json:"token"`
	ExpiresIn int64  `json:"expires_in"`
	Role      string `json:"role"`
}

// TransmissionRequest represents user contact submission
type TransmissionRequest struct {
	Callsign string `json:"callsign"`
	Vector   string `json:"vector"`
	Payload  string `json:"payload"`
}

// UpdateConfigRequest represents slider mutations from admin dashboard
type UpdateConfigRequest struct {
	ParticleCount     *int     `json:"particle_count"`
	ParticleSize      *float64 `json:"particle_size"`
	NoiseIntensity    *float64 `json:"noise_intensity"`
	CameraDamping     *float64 `json:"camera_damping"`
	DisplacementScale *float64 `json:"displacement_scale"`
	GypsumRoughness   *float64 `json:"gypsum_roughness"`
}

// ManifestResponse bundles full static profile, competencies and engine configuration
type ManifestResponse struct {
	Profile      *Profile      `json:"profile"`
	Competencies []Competency  `json:"competencies"`
	EngineConfig *EngineConfig `json:"engine_config"`
	LatencySLAs  string        `json:"latency_sla"`
}

// APIResponse standard wrapper
type APIResponse struct {
	Success bool   `json:"success"`
	Message string `json:"message,omitempty"`
	Data    any    `json:"data,omitempty"`
}
