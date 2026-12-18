// Package auth: احراز هویت (#21-25) + نقش/مجوز/Policy/Gate (#35-38)
// + RateLimiter از core — همه فقط با crypto استاندارد.
package auth

import (
	"crypto/rand"
	"crypto/sha256"
	"encoding/hex"
	"fmt"
	"time"

	"polyglot/minifw/repository"
)

// Role (#35)
type Role string

const (
	RoleReader Role = "reader"
	RoleWriter Role = "writer"
	RoleAdmin  Role = "admin"
)

// User: مدل کاربر
type User struct {
	ID        int
	Name      string
	Email     string
	Role      Role
	Password  string // sha256
	CreatedAt time.Time
	Deleted   bool
}

func (u *User) GetID() int               { return u.ID }
func (u *User) SetID(id int)             { u.ID = id }
func (u *User) MarkDeleted(t time.Time)  { u.Deleted = true }
func (u *User) IsDeleted() bool          { return u.Deleted }
func (u *User) CreatedAtTime() time.Time { return u.CreatedAt }

func hashPassword(pw string) string {
	h := sha256.Sum256([]byte(pw))
	return hex.EncodeToString(h[:])
}

func randomToken() string {
	b := make([]byte, 12)
	rand.Read(b)
	return hex.EncodeToString(b)
}

// Session: نشست توکنی (#26/#28 Token Manager)
type Session struct {
	Token     string
	UserID    int
	CreatedAt time.Time
}

// Service: ثبت‌نام/ورود/خروج/بررسی توکن
type Service struct {
	repo     repository.Repository[*User]
	sessions map[string]Session
}

func NewService(repo repository.Repository[*User]) *Service {
	return &Service{repo: repo, sessions: map[string]Session{}}
}

// Register (#24)
func (s *Service) Register(name, email, password string, role Role) (*User, error) {
	for _, u := range s.repo.List() {
		if u.Email == email {
			return nil, fmt.Errorf("ایمیل %s قبلاً ثبت شده است", email)
		}
	}
	u := &User{Name: name, Email: email, Role: role, Password: hashPassword(password), CreatedAt: time.Now()}
	return s.repo.Save(u), nil
}

// Login (#23) → توکن
func (s *Service) Login(email, password string) (string, *User, error) {
	for _, u := range s.repo.List() {
		if u.Email == email {
			if u.Password != hashPassword(password) {
				return "", nil, fmt.Errorf("ایمیل یا گذرواژه نادرست است")
			}
			token := randomToken()
			s.sessions[token] = Session{Token: token, UserID: u.ID, CreatedAt: time.Now()}
			return token, u, nil
		}
	}
	return "", nil, fmt.Errorf("ایمیل یا گذرواژه نادرست است")
}

// Authenticate (#21): توکن → کاربر
func (s *Service) Authenticate(token string) (*User, bool) {
	sess, ok := s.sessions[token]
	if !ok {
		return nil, false
	}
	u, err := s.repo.FindByID(sess.UserID)
	if err != nil {
		return nil, false
	}
	return u, true
}

// Logout (#25)
func (s *Service) Logout(token string) { delete(s.sessions, token) }

// Permissions (#36): نقش → مجوزها
var rolePermissions = map[Role][]string{
	RoleReader: {"article.view", "comment.create", "like.toggle"},
	RoleWriter: {"article.view", "article.create", "article.update", "comment.create", "like.toggle"},
	RoleAdmin:  {"*"},
}

// Can (#38 Gate): آیا کاربر مجوز دارد؟
func Can(u *User, perm string) bool {
	for _, p := range rolePermissions[u.Role] {
		if p == "*" || p == perm {
			return true
		}
	}
	return false
}

// Policy (#37): قوانین وابسته به داده — هر تابع یک قانون است
type Policy func(user *User) bool

// AuthorPolicy: حذف/ویرایش فقط برای نویسنده یا مدیر
func AuthorPolicy(authorID int) Policy {
	return func(user *User) bool {
		return user != nil && (user.Role == RoleAdmin || user.ID == authorID)
	}
}

// AdminOnly: فقط مدیر
func AdminOnly(user *User) bool {
	return user != nil && user.Role == RoleAdmin
}
