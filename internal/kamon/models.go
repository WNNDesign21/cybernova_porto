package kamon

import (
	"crypto/rand"
	"fmt"
	"time"

	"github.com/glebarez/sqlite"
	"gorm.io/gorm"
	"gorm.io/gorm/logger"
)

// KamonUser represents an authenticated player
type KamonUser struct {
	ID          string    `gorm:"primaryKey;size:16" json:"id"` // e.g. "KM-8821"
	Username    string    `gorm:"uniqueIndex;size:32;not null" json:"username"`
	Email       string    `gorm:"uniqueIndex;size:128" json:"email"`
	GoogleID    string    `gorm:"index;size:128" json:"googleId"`
	AvatarURL   string    `gorm:"size:255" json:"avatarUrl"`
	Password    string    `gorm:"size:128" json:"-"`
	Color       int       `gorm:"default:4886754" json:"color"` // hex
	ActiveHat   string    `gorm:"size:32;default:'none'" json:"activeHat"`
	Coins       int       `gorm:"default:100" json:"coins"` // Starter bonus 100 koin
	Bio          string    `gorm:"size:80;default:'Nongkrong santai di Kamon'" json:"bio"`
	SessionToken string    `gorm:"size:64;index" json:"sessionToken"`
	IsOnline     bool      `gorm:"default:false" json:"isOnline"`
	CurrentRoom  string    `gorm:"size:32;default:'pulau-1'" json:"currentRoom"`
	ActiveTitle  string    `gorm:"size:32;default:'none'" json:"activeTitle"`
	ActiveTrail  string    `gorm:"size:32;default:'none'" json:"activeTrail"`
	ActivePet    string    `gorm:"size:32;default:'none'" json:"activePet"`
	ActiveAvatar string    `gorm:"size:32;default:'default'" json:"activeAvatar"` // "default" or "char_women"
	LastSeen     time.Time `json:"lastSeen"`
	CreatedAt    time.Time `json:"createdAt"`
}

// KamonFriendship connects two users
type KamonFriendship struct {
	ID        uint      `gorm:"primaryKey" json:"id"`
	UserID    string    `gorm:"index;size:16;not null" json:"userId"`
	FriendID  string    `gorm:"index;size:16;not null" json:"friendId"`
	Status    string    `gorm:"size:16;default:'accepted'" json:"status"` // "pending", "accepted"
	CreatedAt time.Time `json:"createdAt"`
}

// KamonInventory stores cosmetics & gifts
type KamonInventory struct {
	ID        uint      `gorm:"primaryKey" json:"id"`
	UserID    string    `gorm:"index;size:16;not null" json:"userId"`
	ItemID    string    `gorm:"size:32;not null" json:"itemId"`
	ItemType  string    `gorm:"size:16;not null" json:"itemType"` // "hat", "title", "trail", "pet", "avatar"
	Quantity  int       `gorm:"default:1" json:"quantity"`
	CreatedAt time.Time `json:"createdAt"`
}

// ShopItem represents a purchasable cosmetic in the Kamon shop
type ShopItem struct {
	ID          string `json:"id"`
	Name        string `json:"name"`
	Category    string `json:"category"` // "badge", "fashion", "pet", "avatar"
	Emoji       string `json:"emoji"`
	Price       int    `json:"price"`
	Description string `json:"description"`
	Unavailable bool   `json:"unavailable,omitempty"`
}

// ShopCatalog is the full list of purchasable items
var ShopCatalog = []ShopItem{
	// 1. BADGE & GELAR (Title, Prestise & Border Status)
	{ID: "title_sultan", Name: "Sultan", Category: "badge", Emoji: "⭐", Price: 300, Description: "Gelar emas sultan terpajang megah di atas nametag"},
	{ID: "title_pantai", Name: "Warga Pantai", Category: "badge", Emoji: "🌴", Price: 80, Description: "Gelar santai tropis untuk penikmat semilir angin pantai"},
	{ID: "title_veteran", Name: "Veteran", Category: "badge", Emoji: "🔥", Price: 200, Description: "Lencana api bukti kesetiaan dan dedikasi di Pulau Kamon"},
	{ID: "title_santai", Name: "Santai Abis", Category: "badge", Emoji: "😎", Price: 50, Description: "Gelar kasual untuk kamu yang paling chill"},

	// 2. FASHION & AKSESORI 3D (Dikenakan langsung di tubuh karakter)
	{ID: "straw_hat", Name: "Topi Jerami", Category: "fashion", Emoji: "👒", Price: 0, Description: "Topi jerami anyaman khas pulau pantai, gratis untuk semua"},
	{ID: "crown", Name: "Mahkota Emas", Category: "fashion", Emoji: "👑", Price: 200, Description: "Mahkota berkilau megah bertakhta di kepala karaktermu"},
	{ID: "cap", Name: "Topi Gaul", Category: "fashion", Emoji: "🧢", Price: 50, Description: "Topi kasual sporty pelindung terik matahari pulau"},
	{ID: "wizard_hat", Name: "Topi Penyihir", Category: "fashion", Emoji: "🎩", Price: 150, Description: "Topi misterius bergaya magis untuk karaktermu"},
	{ID: "santa_hat", Name: "Topi Santa", Category: "fashion", Emoji: "🎅", Price: 80, Description: "Topi merah ceria perayaan festival musim liburan"},
	{ID: "cowboy_hat", Name: "Topi Koboi", Category: "fashion", Emoji: "🤠", Price: 120, Description: "Topi kulit petualang tangguh penjelajah pulau"},

	// 3. PET COMPANION 3D (Peliharaan mandiri yang mendampingi & mengikuti karakter)
	{ID: "pet_kucing", Name: "Kucing Nongkrong", Category: "pet", Emoji: "🐱", Price: 150, Description: "Kucing imut yang setia berlari dan bersantai di sampingmu"},
	{ID: "pet_anjing", Name: "Anjing Loyal", Category: "pet", Emoji: "🐶", Price: 150, Description: "Sahabat setia yang selalu riang mengekor langkahmu"},

	// 4. KARAKTER 3D / AVATAR (Pilihan Model Tubuh Karakter)
	{ID: "char_women", Name: "Char Women", Category: "avatar", Emoji: "👩", Price: 9999, Description: "Karakter wanita stylish anggun edisi eksklusif", Unavailable: true},
	{ID: "char_boy", Name: "Char Boy", Category: "avatar", Emoji: "🧑", Price: 9999, Description: "Karakter pemuda petualang lengkap dengan animasi Mixamo", Unavailable: true},
}

var KamonDB *gorm.DB

// InitKamonDB initializes a blazing-fast local SQLite database specifically for Kamon
func InitKamonDB(dbPath string) (*gorm.DB, error) {
	if dbPath == "" {
		dbPath = "kamon.db"
	}

	db, err := gorm.Open(sqlite.Open(dbPath), &gorm.Config{
		Logger: logger.Default.LogMode(logger.Silent),
	})
	if err != nil {
		return nil, err
	}

	// Clean up duplicate usernames if any existed before unique constraint was applied
	db.Exec(`
		DELETE FROM kamon_users 
		WHERE rowid NOT IN (
			SELECT MIN(rowid) 
			FROM kamon_users 
			GROUP BY username
		)
	`)

	// Auto migrate schema
	err = db.AutoMigrate(
		&KamonUser{},
		&KamonFriendship{},
		&KamonInventory{},
	)
	if err != nil {
		return nil, err
	}

	KamonDB = db
	return db, nil
}

// GenerateShortID produces cute gamer tags like "KM-7482"
func GenerateShortID() string {
	b := make([]byte, 2)
	rand.Read(b)
	num := int(b[0])<<8 | int(b[1])
	return fmt.Sprintf("KM-%04d", num%9000+1000)
}

// GenerateSessionToken creates a cryptographically secure random session token
func GenerateSessionToken() string {
	b := make([]byte, 24)
	rand.Read(b)
	return fmt.Sprintf("%x", b)
}
