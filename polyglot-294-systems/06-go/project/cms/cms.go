// Package cms: Article (#57) · Slug (#72) · Draft/Publish (#69/#70)
// Comment (#60) · Like (#61) · Moderation (#66)
// سرویس‌ها روی Repository (#128) و EventBus (#12) کار می‌کنند.
package cms

import (
	"fmt"
	"strings"
	"time"

	"polyglot/minifw/repository"
)

// Article: مدل مقاله با Draft/Publish و SoftDelete
type Article struct {
	ID        int
	Title     string
	Slug      string // #72
	Content   string
	AuthorID  int
	Status    string // draft | published (#69/#70)
	Views     int
	Likes     int
	CreatedAt time.Time
	UpdatedAt time.Time
	Deleted   bool
	DeletedAt *time.Time // #147
}

func (a *Article) GetID() int              { return a.ID }
func (a *Article) SetID(id int)            { a.ID = id }
func (a *Article) MarkDeleted(t time.Time) { a.Deleted, a.DeletedAt = true, &t }
func (a *Article) IsDeleted() bool         { return a.Deleted }

// Slugify (#72): ساخت اسلاگ خوانا — فاصله→خط تیره، حرف کوچک، نویسه‌های اضافه حذف
func Slugify(title string) string {
	s := strings.ToLower(strings.TrimSpace(title))
	s = strings.ReplaceAll(s, " ", "-")
	var b strings.Builder
	for _, r := range s {
		if (r >= 'a' && r <= 'z') || (r >= '0' && r <= '9') || r == '-' ||
			(r >= 0x0600 && r <= 0x06FF) { // حروف فارسی
			b.WriteRune(r)
		}
	}
	return strings.Trim(b.String(), "-")
}

// Comment: مدل دیدگاه با وضعیت moderation (#60, #66)
type Comment struct {
	ID        int
	ArticleID int
	UserID    int
	Body      string
	Status    string // pending | approved | rejected (#66)
	CreatedAt time.Time
	Deleted   bool
}

func (c *Comment) GetID() int              { return c.ID }
func (c *Comment) SetID(id int)            { c.ID = id }
func (c *Comment) MarkDeleted(t time.Time) { c.Deleted = true }
func (c *Comment) IsDeleted() bool         { return c.Deleted }

// Publisher: قرارداد رویداد — سرویس به EventBus وصل است (Event #11)
type Publisher interface {
	Publish(name string, payload map[string]any)
}

// ArticleService: منطق کسب‌وکار مقاله‌ها (#57)
type ArticleService struct {
	repo repository.Repository[*Article]
	pub  Publisher
}

func NewArticleService(repo repository.Repository[*Article], pub Publisher) *ArticleService {
	return &ArticleService{repo: repo, pub: pub}
}

func (s *ArticleService) Create(authorID int, title, content string) (*Article, error) {
	a := &Article{
		Title: title, Content: content, AuthorID: authorID,
		Slug: Slugify(title), Status: "draft", // پیش‌نویس (#69)
		CreatedAt: time.Now(), UpdatedAt: time.Now(),
	}
	s.repo.Save(a)
	s.pub.Publish("article.created", map[string]any{"id": a.ID, "title": a.Title, "authorID": authorID})
	return a, nil
}

// Publish: draft → published (#70)
func (s *ArticleService) Publish(id, actorID int) (*Article, error) {
	a, err := s.repo.FindByID(id)
	if err != nil {
		return nil, err
	}
	a.Status = "published"
	a.UpdatedAt = time.Now()
	s.repo.Update(a)
	s.pub.Publish("article.published", map[string]any{"id": a.ID, "slug": a.Slug, "authorID": actorID})
	return a, nil
}

func (s *ArticleService) Update(id int, title, content string) (*Article, error) {
	a, err := s.repo.FindByID(id)
	if err != nil {
		return nil, err
	}
	if title != "" {
		a.Title, a.Slug = title, Slugify(title)
	}
	if content != "" {
		a.Content = content
	}
	a.UpdatedAt = time.Now()
	s.repo.Update(a)
	s.pub.Publish("article.updated", map[string]any{"id": a.ID, "title": a.Title})
	return a, nil
}

// SoftDelete (#147)
func (s *ArticleService) SoftDelete(id int) error {
	if err := s.repo.SoftDelete(id); err != nil {
		return err
	}
	s.pub.Publish("article.deleted", map[string]any{"id": id})
	return nil
}

// Get: فقط published برای عموم — draft دیده نمی‌شود
func (s *ArticleService) Get(id int) (*Article, error) {
	a, err := s.repo.FindByID(id)
	if err != nil || a.Status != "published" {
		return nil, fmt.Errorf("مقاله منتشرشده‌ای با شناسه %d نیست", id)
	}
	a.Views++ // آمار بازدید
	s.repo.Update(a)
	return a, nil
}

// ListPublished: برای لیست عمومی
func (s *ArticleService) ListPublished() []*Article {
	out := []*Article{}
	for _, a := range s.repo.List() {
		if a.Status == "published" {
			out = append(out, a)
		}
	}
	return out
}

// RepoFindByID: دسترسی controller به مقاله (برای بررسی Policy قبل از عملیات)
func (s *ArticleService) RepoFindByID(id int) (*Article, error) { return s.repo.FindByID(id) }

// CountAll: تعداد همه‌ی مقاله‌های زنده (آمار داشبورد)
func (s *ArticleService) CountAll() int { return s.repo.Count() }

// Like (#61): toggle لایک یک کاربر روی مقاله
func (s *ArticleService) Like(articleID, userID int) error {
	a, err := s.repo.FindByID(articleID)
	if err != nil {
		return err
	}
	a.Likes++
	s.repo.Update(a)
	s.pub.Publish("article.liked", map[string]any{"articleID": articleID, "userID": userID})
	return nil
}

// CommentService: منطق دیدگاه‌ها (#60)
type CommentService struct {
	repo     repository.Repository[*Comment]
	articles repository.Repository[*Article]
	pub      Publisher
}

func NewCommentService(repo repository.Repository[*Comment], articles repository.Repository[*Article], pub Publisher) *CommentService {
	return &CommentService{repo: repo, articles: articles, pub: pub}
}

// Create: دیدگاه جدید → pending تا تأیید مدیر (#66)
func (s *CommentService) Create(articleID, userID int, body string) (*Comment, error) {
	if _, err := s.articles.FindByID(articleID); err != nil {
		return nil, err
	}
	c := &Comment{ArticleID: articleID, UserID: userID, Body: body, Status: "pending", CreatedAt: time.Now()}
	s.repo.Save(c)
	s.pub.Publish("comment.created", map[string]any{"id": c.ID, "articleID": articleID, "userID": userID})
	return c, nil
}

// Moderate (#66): approve یا reject — فقط admin (در controller چک می‌شود)
func (s *CommentService) Moderate(id int, decision string) (*Comment, error) {
	c, err := s.repo.FindByID(id)
	if err != nil {
		return nil, err
	}
	if decision != "approved" && decision != "rejected" {
		return nil, fmt.Errorf("تصمیم باید approved یا rejected باشد")
	}
	c.Status = decision
	s.repo.Update(c)
	s.pub.Publish("comment.moderated", map[string]any{"id": c.ID, "status": decision})
	return c, nil
}

// ApprovedOf: دیدگاه‌های تأییدشده یک مقاله برای نمایش عمومی
func (s *CommentService) ApprovedOf(articleID int) []*Comment {
	out := []*Comment{}
	for _, c := range s.repo.List() {
		if c.ArticleID == articleID && c.Status == "approved" {
			out = append(out, c)
		}
	}
	return out
}

// Pending: صف بررسی دیدگاه‌ها برای داشبورد ادمین
func (s *CommentService) Pending() []*Comment {
	out := []*Comment{}
	for _, c := range s.repo.List() {
		if c.Status == "pending" {
			out = append(out, c)
		}
	}
	return out
}
