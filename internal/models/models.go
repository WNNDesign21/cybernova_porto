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

// Request & Response DTOs
type LoginRequest struct {
	Email    string `json:"email"`
	Password string `json:"password"`
}

type AuthResponse struct {
	Token  string `json:"token"`
	Member Member `json:"member"`
}
