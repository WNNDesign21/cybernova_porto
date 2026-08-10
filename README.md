# CyberNova Portfolio (Overpowered Golang Architecture)

Website Portofolio Tim **CyberNova** yang dibangun 100% menggunakan **Golang**, **Go Fiber v2 Framework**, dan **MySQL Database**.

---

## 🏗️ Struktur Project (Clean Architecture Layout)

```text
cybernova-portfolio/
├── apps/
│   └── erp/                  # Standalone Client ERP Project Copy (Clean, No Git)
├── cmd/
│   └── server/
│       └── main.go           # Entrypoint aplikasi server Go
├── internal/
│   ├── database/             # Koneksi GORM & Seeder Data MySQL
│   ├── handlers/             # Controller HTTP & Logic REST API
│   ├── middleware/           # Middleware JWT & Auth Protection
│   ├── models/               # Struct GORM Model (Member, Skill, Project)
│   └── routes/               # Deklarasi Route Web & REST API
├── public/
│   └── pages/                # Multi-Page View Templates (HTML/CSS)
├── .env                      # Konfigurasi Environment & DB Credentials
├── cybernova-app.exe         # Single Compiled Binary Executable
└── go.mod / go.sum           # Dependensi Modul Go
```

---

## ⚡ Cara Menjalankan Server

### 1. Menggunakan Executable Binary (Windows)
```powershell
.\cybernova-app.exe
```

### 2. Menggunakan Go CLI (Development)
```powershell
go run ./cmd/server
```

Server akan aktif dan melayani request di **http://localhost:8080/**.