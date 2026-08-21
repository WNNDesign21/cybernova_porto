package models

import (
	"time"

	"gorm.io/gorm"
)

type Member struct {
	ID          uint           `gorm:"primaryKey" json:"id"`
	Name        string         `gorm:"size:255;not null" json:"name"`
	Email       string         `gorm:"size:255;uniqueIndex;not null" json:"email"`
	Password    string         `gorm:"size:255;not null" json:"-"`
	IsAdmin     bool           `gorm:"default:false" json:"is_admin"`
	IsCoreLead  bool           `gorm:"default:false" json:"is_core_lead"` // Tagging Personil Pengembang Utama
	Role        string         `gorm:"size:100" json:"role"`
	Bio         string         `gorm:"type:text" json:"bio"`
	Avatar      string         `gorm:"size:255" json:"avatar"`
	Skills      []Skill        `gorm:"foreignKey:MemberID" json:"skills,omitempty"`
	Projects    []Project      `gorm:"foreignKey:MemberID" json:"projects,omitempty"`
	CreatedAt   time.Time      `json:"created_at"`
	UpdatedAt   time.Time      `json:"updated_at"`
	DeletedAt   gorm.DeletedAt `gorm:"index" json:"-"`
}

type Skill struct {
	ID        uint      `gorm:"primaryKey" json:"id"`
	MemberID  uint      `gorm:"not null" json:"member_id"`
	Name      string    `gorm:"size:100;not null" json:"name"`
	Level     string    `gorm:"size:50" json:"level"` // e.g. Expert, Advanced, Intermediate
	Category  string    `gorm:"size:50" json:"category"` // e.g. Backend, Frontend, DevOps
	CreatedAt time.Time `json:"created_at"`
	UpdatedAt time.Time `json:"updated_at"`
}

type Project struct {
	ID          uint      `gorm:"primaryKey" json:"id"`
	MemberID    uint      `gorm:"not null" json:"member_id"`
	Title       string    `gorm:"size:255;not null" json:"title"`
	Slug        string    `gorm:"size:255;uniqueIndex;not null" json:"slug"`
	Description string    `gorm:"type:text" json:"description"`
	TechStack   string    `gorm:"size:255" json:"tech_stack"` // CSV / comma-separated tags
	DemoURL     string    `gorm:"size:255" json:"demo_url"`
	RepoURL     string    `gorm:"size:255" json:"repo_url"`
	Image       string    `gorm:"size:255" json:"image"`
	Featured    bool      `gorm:"default:false" json:"featured"`
	CreatedAt   time.Time `json:"created_at"`
	UpdatedAt   time.Time `json:"updated_at"`
}

// TechItem represents an engineering technology stack module for 3D Orbit & Hero Selection
type TechItem struct {
	ID            uint      `gorm:"primaryKey" json:"id"`
	Slug          string    `gorm:"size:100;uniqueIndex;not null" json:"slug"` // e.g. golang, laravel
	Name          string    `gorm:"size:150;not null" json:"name"`
	ShortName     string    `gorm:"size:50;not null" json:"short_name"`
	Category      string    `gorm:"size:50;not null" json:"category"` // languages, frameworks, tools, databases
	CategoryLabel string    `gorm:"size:100" json:"category_label"`
	Role          string    `gorm:"size:150" json:"role"`
	Proficiency   int       `gorm:"default:90" json:"proficiency"` // 0 - 100
	Stability     string    `gorm:"size:50;default:'99.9%'" json:"stability"`
	Throughput    string    `gorm:"size:50;default:'High'" json:"throughput"`
	Concurrency   string    `gorm:"size:50;default:'Async'" json:"concurrency"`
	Color         string    `gorm:"size:30;default:'#2563EB'" json:"color"` // Hex color code
	IconSVG       string    `gorm:"type:text" json:"icon_svg"` // Raw SVG code
	IconImage     string    `gorm:"size:255" json:"icon_image"` // Uploaded image URL / path
	Description   string    `gorm:"type:text" json:"description"`
	Repo          string    `gorm:"size:255" json:"repo"`
	OrderSeq      int       `gorm:"default:0" json:"order_seq"`
	CreatedAt     time.Time `json:"created_at"`
	UpdatedAt     time.Time `json:"updated_at"`
}

// User represents an administrator/operator account in the system
type User struct {
	ID        uint           `gorm:"primaryKey" json:"id"`
	Username  string         `gorm:"size:100;uniqueIndex;not null" json:"username"`
	Email     string         `gorm:"size:255;uniqueIndex;not null" json:"email"`
	Password  string         `gorm:"size:255;not null" json:"-"`
	FullName  string         `gorm:"size:255;not null" json:"full_name"`
	Role      string         `gorm:"size:50;default:'admin'" json:"role"` // superadmin, admin, editor
	IsActive  bool           `gorm:"default:true" json:"is_active"`
	Sessions  []UserSession  `gorm:"foreignKey:UserID" json:"sessions,omitempty"`
	CreatedAt time.Time      `json:"created_at"`
	UpdatedAt time.Time      `json:"updated_at"`
	DeletedAt gorm.DeletedAt `gorm:"index" json:"-"`
}

// UserSession represents an active server-side authenticated session
type UserSession struct {
	ID           uint      `gorm:"primaryKey" json:"id"`
	UserID       uint      `gorm:"not null;index" json:"user_id"`
	SessionToken string    `gorm:"size:255;uniqueIndex;not null" json:"session_token"`
	IPAddress    string    `gorm:"size:100" json:"ip_address"`
	UserAgent    string    `gorm:"size:255" json:"user_agent"`
	ExpiresAt    time.Time `gorm:"not null;index" json:"expires_at"`
	IsRevoked    bool      `gorm:"default:false;index" json:"is_revoked"`
	CreatedAt    time.Time `json:"created_at"`
	UpdatedAt    time.Time `json:"updated_at"`
}

// Request & Response DTOs
type LoginRequest struct {
	Email    string `json:"email"` // Accepts either email or username
	Password string `json:"password"`
}

type UserPayload struct {
	Username string `json:"username"`
	Email    string `json:"email"`
	Password string `json:"password"`
	FullName string `json:"full_name"`
	Role     string `json:"role"`
	IsActive bool   `json:"is_active"`
}

type AuthResponse struct {
	Token        string `json:"token"`
	SessionToken string `json:"session_token"`
	User         User   `json:"user"`
}
