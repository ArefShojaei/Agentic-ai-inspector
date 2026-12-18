// درس ۲۱: Auth / Role / Permission / Policy (#21-25, #35-38)
// اجرا: go run examples/21_auth_roles.go
//
// Authentication (تو کی هستی؟) ≠ Authorization (اجازه چه کاری داری؟).
// توکن نشست ساده + نقش‌ها + مجوزها + Policy (قوانین مبتنی بر داده).

package main

import (
	"crypto/sha256"
	"encoding/hex"
	"fmt"
	"strings"
	"time"
)

type Role string

const (
	RoleReader Role = "reader"
	RoleWriter Role = "writer"
	RoleAdmin  Role = "admin"
)

// User مدل کاربر — گذرواژه به‌صورت hash ذخیره می‌شود (هرگز متن خام نه!)
type User struct {
	ID       int
	Name     string
	Email    string
	Role     Role
	Password string // sha256
}

type Session struct {
	Token  string
	UserID int
}

type AuthService struct {
	users    map[string]User    // email → user
	sessions map[string]Session // token → session
	nextID   int
}

func NewAuthService() *AuthService {
	return &AuthService{users: map[string]User{}, sessions: map[string]Session{}, nextID: 1}
}

func hash(pw string) string {
	h := sha256.Sum256([]byte(pw))
	return hex.EncodeToString(h[:])
}

// Register #24 — با ایمیل تکراری خطا
func (a *AuthService) Register(name, email, pw string, role Role) (User, error) {
	if _, exists := a.users[email]; exists {
		return User{}, fmt.Errorf("ایمیل %s قبلاً ثبت شده است", email)
	}
	u := User{ID: a.nextID, Name: name, Email: email, Role: role, Password: hash(pw)}
	a.nextID++
	a.users[email] = u
	return u, nil
}

// Login #23 — بررسی hash؛ خروجی: توکن نشست
func (a *AuthService) Login(email, pw string) (string, error) {
	u, ok := a.users[email]
	if !ok || u.Password != hash(pw) {
		return "", fmt.Errorf("ایمیل یا گذرواژه نادرست است")
	}
	// توکن نشست: هش ایمیل+زمان — فقط برای دمو (در پروژه از crypto/rand استفاده می‌کنیم)
	token := hex.EncodeToString([]byte(fmt.Sprintf("tok-%s-%d", u.Email, time.Now().UnixNano())))[:16]
	a.sessions[token] = Session{Token: token, UserID: u.ID}
	return token, nil
}

// Whoami #21 — احراز هویت با توکن
func (a *AuthService) Auth(token string) (User, bool) {
	s, ok := a.sessions[token]
	if !ok {
		return User{}, false
	}
	for _, u := range a.users {
		if u.ID == s.UserID {
			return u, true
		}
	}
	return User{}, false
}

// Logout #25
func (a *AuthService) Logout(token string) { delete(a.sessions, token) }

// --- Authorization: Permission (#36) و Gate (#38) ---

var rolePermissions = map[Role][]string{
	RoleReader: {"article.view"},
	RoleWriter: {"article.view", "article.create"},
	RoleAdmin:  {"*"},
}

func Can(u User, permission string) bool {
	for _, p := range rolePermissions[u.Role] {
		if p == "*" || p == permission {
			return true
		}
	}
	return false
}

// Policy #37 — قانون وابسته به «داده»، نه فقط نقش:
// حذف مقاله فقط برای نویسنده‌اش یا مدیر مجاز است.
func deleteArticlePolicy(u User, articleAuthorID int) bool {
	return u.Role == RoleAdmin || u.ID == articleAuthorID
}

func main() {
	auth := NewAuthService()

	sara, _ := auth.Register("سارا", "sara@mini.dev", "secret", RoleWriter)
	ali, _ := auth.Register("علی", "ali@mini.dev", "secret", RoleReader)
	admin, _ := auth.Register("مدیر", "admin@mini.dev", "secret", RoleAdmin)

	// ثبت‌نام تکراری → خطا
	if _, err := auth.Register("دیگری", "sara@mini.dev", "x", RoleReader); err != nil {
		fmt.Println("⛔ ثبت‌نام تکراری:", err)
	}

	// ورود درست و نادرست
	tok, _ := auth.Login("sara@mini.dev", "secret")
	fmt.Println("✅ ورود سارا → توکن:", tok)
	if _, err := auth.Login("sara@mini.dev", "wrong"); err != nil {
		fmt.Println("⛔ ورود نادرست:", err)
	}

	// بدون توکن → 401
	if _, ok := auth.Auth("stolen"); !ok {
		fmt.Println("⛔ توکن نامعتبر → 401 Unauthorized")
	}

	// Gate / Permission
	fmt.Println("سارا می‌تواند مقاله بسازد؟", Can(sara, "article.create")) // true
	fmt.Println("علی می‌تواند مقاله بسازد؟", Can(ali, "article.create"))   // false
	fmt.Println("مدیر همه‌چیز؟", Can(admin, "anything"))                   // true (*)

	// Policy — مقاله شماره ۱ متعلق به سارا (ID=1) است
	fmt.Println("سارا حذف مقاله خودش؟", deleteArticlePolicy(sara, sara.ID))  // true
	fmt.Println("علی حذف مقاله سارا؟", deleteArticlePolicy(ali, sara.ID))    // false
	fmt.Println("مدیر حذف مقاله سارا؟", deleteArticlePolicy(admin, sara.ID)) // true

	// خروج → توکن باطل
	auth.Logout(tok)
	if _, ok := auth.Auth(tok); !ok {
		fmt.Println("بعد از Logout توکن باطل شد → 401")
	}
	_ = strings.TrimSpace
}
