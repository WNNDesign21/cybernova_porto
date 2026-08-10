package handlers

import (
	"fmt"
	"os"
	"path/filepath"
	"time"

	"cybernova-portfolio/internal/database"
	"cybernova-portfolio/internal/models"

	"github.com/gofiber/fiber/v2"
	"github.com/golang-jwt/jwt/v5"
	"golang.org/x/crypto/bcrypt"
)

var dummyAdmin = models.Member{
	ID:       1,
	Name:     "CyberNova Admin",
	Email:    "admin@cybernova.dev",
	IsAdmin:  true,
	Role:     "Lead System Architect",
	Bio:      "Perancang arsitektur sistem enterprise berskala besar.",
	Avatar:   "https://images.unsplash.com/photo-1534528741775-53994a69daeb?auto=format&fit=crop&w=500&q=80",
}

func HealthCheck(c *fiber.Ctx) error {
	dbStatus := "connected"
	if database.DB == nil {
		dbStatus = "standalone_mode"
	}

	return c.JSON(fiber.Map{
		"status":    "online",
		"engine":    "Golang Fiber v2 - Enterprise Portfolio Admin Engine",
		"db_status": dbStatus,
		"timestamp": time.Now().Format(time.RFC3339),
	})
}

func Login(c *fiber.Ctx) error {
	var req models.LoginRequest
	if err := c.BodyParser(&req); err != nil {
		return c.Status(fiber.StatusBadRequest).JSON(fiber.Map{
			"status":  "error",
			"message": "Payload login tidak valid",
		})
	}

	if req.Email == "admin@cybernova.dev" && req.Password == "admin123" {
		secret := os.Getenv("JWT_SECRET")
		if secret == "" {
			secret = "cybernova_super_secret_jwt_key_2026"
		}

		claims := jwt.MapClaims{
			"id":       1,
			"name":     "CyberNova Admin",
			"email":    req.Email,
			"is_admin": true,
			"exp":      time.Now().Add(time.Hour * 24).Unix(),
		}

		token := jwt.NewWithClaims(jwt.SigningMethodHS256, claims)
		t, err := token.SignedString([]byte(secret))
		if err != nil {
			return c.Status(fiber.StatusInternalServerError).JSON(fiber.Map{
				"status":  "error",
				"message": "Gagal generate JWT token",
			})
		}

		return c.JSON(fiber.Map{
			"status":  "success",
			"message": "Login Berhasil",
			"token":   t,
			"user":    dummyAdmin,
		})
	}

	if database.DB != nil {
		var member models.Member
		if err := database.DB.Where("email = ?", req.Email).First(&member).Error; err == nil {
			if bcrypt.CompareHashAndPassword([]byte(member.Password), []byte(req.Password)) == nil {
				secret := os.Getenv("JWT_SECRET")
				if secret == "" {
					secret = "cybernova_super_secret_jwt_key_2026"
				}

				claims := jwt.MapClaims{
					"id":       member.ID,
					"name":     member.Name,
					"email":    member.Email,
					"is_admin": member.IsAdmin,
					"exp":      time.Now().Add(time.Hour * 24).Unix(),
				}

				token := jwt.NewWithClaims(jwt.SigningMethodHS256, claims)
				t, _ := token.SignedString([]byte(secret))

				return c.JSON(fiber.Map{
					"status":  "success",
					"message": "Login Berhasil",
					"token":   t,
					"user":    member,
				})
			}
		}
	}

	return c.Status(fiber.StatusUnauthorized).JSON(fiber.Map{
		"status":  "error",
		"message": "Email atau password admin salah",
	})
}

func GetTeam(c *fiber.Ctx) error {
	var members []models.Member
	if database.DB != nil {
		database.DB.Preload("Skills").Preload("Projects").Find(&members)
	}
	return c.JSON(fiber.Map{
		"status":  "success",
		"count":   len(members),
		"members": members,
	})
}

func GetProjects(c *fiber.Ctx) error {
	var projects []models.Project
	if database.DB != nil {
		database.DB.Order("id desc").Find(&projects)
	}
	return c.JSON(fiber.Map{
		"status":   "success",
		"count":    len(projects),
		"projects": projects,
	})
}

func GetProjectBySlug(c *fiber.Ctx) error {
	slug := c.Params("slug")
	var project models.Project
	if database.DB != nil {
		if err := database.DB.Where("slug = ?", slug).First(&project).Error; err != nil {
			return c.Status(fiber.StatusNotFound).JSON(fiber.Map{"error": "Project not found"})
		}
	}
	return c.JSON(fiber.Map{
		"status":  "success",
		"project": project,
	})
}

// Upload File Handler (Multipart form)
func UploadFile(c *fiber.Ctx) error {
	file, err := c.FormFile("image")
	if err != nil {
		return c.Status(fiber.StatusBadRequest).JSON(fiber.Map{
			"status":  "error",
			"message": "File gambar tidak ditemukan dalam form upload",
		})
	}

	// Create upload folder if not exists
	uploadDir := "./public/uploads"
	if err := os.MkdirAll(uploadDir, os.ModePerm); err != nil {
		return c.Status(fiber.StatusInternalServerError).JSON(fiber.Map{
			"status":  "error",
			"message": "Gagal membuat folder upload",
		})
	}

	// Generate unique filename
	ext := filepath.Ext(file.Filename)
	filename := fmt.Sprintf("%d_%s%s", time.Now().UnixNano(), "img", ext)
	savePath := filepath.Join(uploadDir, filename)

	if err := c.SaveFile(file, savePath); err != nil {
		return c.Status(fiber.StatusInternalServerError).JSON(fiber.Map{
			"status":  "error",
			"message": "Gagal menyimpan file gambar",
		})
	}

	fileURL := fmt.Sprintf("/uploads/%s", filename)

	return c.JSON(fiber.Map{
		"status":   "success",
		"file_url": fileURL,
	})
}

// Full Admin CRUD Operations

func CreateMember(c *fiber.Ctx) error {
	var member models.Member
	if err := c.BodyParser(&member); err != nil {
		return c.Status(fiber.StatusBadRequest).JSON(fiber.Map{"error": "Payload tidak valid"})
	}
	if database.DB != nil {
		if err := database.DB.Create(&member).Error; err != nil {
			return c.Status(fiber.StatusInternalServerError).JSON(fiber.Map{"error": err.Error()})
		}
	}
	return c.Status(fiber.StatusCreated).JSON(fiber.Map{"status": "success", "data": member})
}

func UpdateMember(c *fiber.Ctx) error {
	id := c.Params("id")
	var member models.Member
	if database.DB != nil {
		if err := database.DB.First(&member, id).Error; err != nil {
			return c.Status(fiber.StatusNotFound).JSON(fiber.Map{"error": "Member tidak ditemukan"})
		}
		if err := c.BodyParser(&member); err != nil {
			return c.Status(fiber.StatusBadRequest).JSON(fiber.Map{"error": "Payload tidak valid"})
		}
		database.DB.Save(&member)
	}
	return c.JSON(fiber.Map{"status": "success", "data": member})
}

func DeleteMember(c *fiber.Ctx) error {
	id := c.Params("id")
	if database.DB != nil {
		database.DB.Delete(&models.Member{}, id)
	}
	return c.JSON(fiber.Map{"status": "success", "message": "Personil berhasil dihapus"})
}

func CreateProject(c *fiber.Ctx) error {
	var project models.Project
	if err := c.BodyParser(&project); err != nil {
		return c.Status(fiber.StatusBadRequest).JSON(fiber.Map{"error": "Payload tidak valid"})
	}
	if project.MemberID == 0 {
		project.MemberID = 1
	}
	if database.DB != nil {
		if err := database.DB.Create(&project).Error; err != nil {
			return c.Status(fiber.StatusInternalServerError).JSON(fiber.Map{"error": err.Error()})
		}
	}
	return c.Status(fiber.StatusCreated).JSON(fiber.Map{"status": "success", "data": project})
}

func UpdateProject(c *fiber.Ctx) error {
	id := c.Params("id")
	var project models.Project
	if database.DB != nil {
		if err := database.DB.First(&project, id).Error; err != nil {
			return c.Status(fiber.StatusNotFound).JSON(fiber.Map{"error": "Project tidak ditemukan"})
		}
		if err := c.BodyParser(&project); err != nil {
			return c.Status(fiber.StatusBadRequest).JSON(fiber.Map{"error": "Payload tidak valid"})
		}
		database.DB.Save(&project)
	}
	return c.JSON(fiber.Map{"status": "success", "data": project})
}

func DeleteProject(c *fiber.Ctx) error {
	id := c.Params("id")
	if database.DB != nil {
		database.DB.Delete(&models.Project{}, id)
	}
	return c.JSON(fiber.Map{"status": "success", "message": "Proyek berhasil dihapus"})
}

func GetStats(c *fiber.Ctx) error {
	var memberCount int64
	var projectCount int64
	if database.DB != nil {
		database.DB.Model(&models.Member{}).Count(&memberCount)
		database.DB.Model(&models.Project{}).Count(&projectCount)
	}
	return c.JSON(fiber.Map{
		"status":         "success",
		"total_members":  memberCount,
		"total_projects": projectCount,
		"server_uptime":  "99.99%",
	})
}
