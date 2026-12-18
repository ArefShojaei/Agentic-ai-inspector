// cms.hpp — CMS (#57 Article, #60 Comment, #61 Like, #66 Moderation, #37 Policy)
// ============================================================================
// لایه‌ی دامنه: ArticleService و CommentService روی Repository های مجرد کار
// می‌کنند و Policy (نویسنده/Admin) را اعمال می‌کنند. Controllers (مجرد + واقعی)
// در فایل app.hpp سیمی می‌شوند.
#pragma once

#include <algorithm>
#include <memory>
#include <string>
#include <vector>

#include "auth.hpp"
#include "core.hpp"
#include "logger.hpp"
#include "repository.hpp"
#include "validation.hpp"

namespace minifw {

// ---- Policy (#37): قواعد مجوزدهی روی منبع مشخص ----
class Policy {
public:
    // فقط نویسنده‌ی خودش یا admin می‌تواند مقاله را ویرایش/حذف کند
    static void ensureCanEditArticle(const User& user, const Article& article) {
        if (user.role == Role::Admin) return;
        if (user.username != article.author)
            throw ForbiddenError("فقط نویسنده‌ی مقاله یا مدیر می‌تواند آن را ویرایش کند");
        if (!hasPermission(user.role, "articles.update.own"))
            throw ForbiddenError("نقش شما اجازه‌ی ویرایش مقاله را ندارد");
    }

    static void ensureCanModerate(const User& user) {
        if (!hasPermission(user.role, "comments.moderate"))
            throw ForbiddenError("فقط مدیر می‌تواند نظر را تایید/رد کند");
    }

    static void ensureCanViewDashboard(const User& user) {
        if (!hasPermission(user.role, "admin.dashboard"))
            throw ForbiddenError("داشبورد مدیریت فقط برای مدیر مجاز است");
    }
};

class CmsService {
    Repository<Article>& articles_;
    Repository<Comment>& comments_;
    EventBus& bus_;
    const Logger& logger_;

public:
    CmsService(Repository<Article>& articles, Repository<Comment>& comments,
               EventBus& bus, const Logger& logger)
        : articles_(articles), comments_(comments), bus_(bus), logger_(logger) {}

    // ---- Article (#57) ----
    Article createArticle(const std::string& title, const std::string& body,
                          const std::string& author) {
        Article a;
        a.title = title;
        a.body = body;
        a.author = author;
        a.slug = makeSlug(title);          // Slug #72
        Article saved = articles_.save(a);
        bus_.emit("article.created", saved.slug);
        logger_.audit("ایجاد مقاله «" + title + "» توسط " + author);
        return saved;
    }

    std::optional<Article> findArticle(int id) const {
        return articles_.findById(id);
    }

    std::vector<Article> listArticles(bool publishedOnly) const {
        auto all = articles_.findAll();
        if (!publishedOnly) return all;
        std::vector<Article> out;
        for (const auto& a : all)
            if (a.published) out.push_back(a);
        return out;
    }

    void updateArticle(const User& user, int id,
                        const std::map<std::string, std::string>& fields) {
        auto article = articles_.findById(id);
        if (!article) throw NotFoundError("مقاله پیدا نشد: id=" + std::to_string(id));
        Policy::ensureCanEditArticle(user, *article);       // Policy #37

        articles_.update(id, [&](Article& a) {
            if (fields.count("title")) a.title = fields.at("title");
            if (fields.count("body"))   a.body = fields.at("body");
            if (fields.count("published")) a.published = fields.at("published") == "true";
        });
        logger_.audit("به‌روزرسانی مقاله id=" + std::to_string(id) + " توسط " + user.username);
        bus_.emit("article.updated", std::to_string(id));
    }

    void deleteArticle(const User& user, int id) {
        auto article = articles_.findById(id);
        if (!article) throw NotFoundError("مقاله پیدا نشد: id=" + std::to_string(id));
        Policy::ensureCanEditArticle(user, *article);
        articles_.softDelete(id);                           // SoftDelete #147
        logger_.audit("حذف (نرم) مقاله id=" + std::to_string(id) + " توسط " + user.username);
        bus_.emit("article.deleted", std::to_string(id));
    }

    // ---- Comment (#60) ----
    Comment addComment(int articleId, const std::string& author,
                       const std::string& text) {
        if (!articles_.findById(articleId))
            throw NotFoundError("مقاله پیدا نشد: id=" + std::to_string(articleId));
        Comment c;
        c.articleId = articleId;
        c.author = author;
        c.text = text;
        Comment saved = comments_.save(c);
        logger_.audit("ثبت نظر روی مقاله " + std::to_string(articleId) + " توسط " + author);
        bus_.emit("comment.created", std::to_string(saved.id));
        return saved;
    }

    // ---- Moderation (#66): فقط admin ----
    void moderateComment(const User& user, int commentId, bool approve) {
        Policy::ensureCanModerate(user);
        auto ok = comments_.update(commentId, [&](Comment& c) {
            c.moderated = true;
            c.approved = approve;
        });
        if (!ok) throw NotFoundError("نظر پیدا نشد: id=" + std::to_string(commentId));
        logger_.audit(std::string(approve ? "تایید" : "رد") + " نظر id="
                      + std::to_string(commentId) + " توسط " + user.username);
        bus_.emit("comment.moderated", std::to_string(commentId));
    }

    std::vector<Comment> commentsOf(int articleId) const {
        std::vector<Comment> out;
        for (const auto& c : comments_.findAll())
            if (c.articleId == articleId) out.push_back(c);
        return out;
    }

    // ---- Like (#61) ----
    void likeArticle(int id) {
        if (!articles_.findById(id))
            throw NotFoundError("مقاله پیدا نشد: id=" + std::to_string(id));
        articles_.update(id, [](Article& a) { ++a.likes; });
        bus_.emit("article.liked", std::to_string(id));
    }

    // ---- Dashboard (#66-خارجی): آمار برای admin ----
    struct Dashboard {
        int articleCount;
        int publishedCount;
        int commentCount;
        int pendingComments;
        int totalLikes;
    };

    Dashboard dashboard() const {
        Dashboard d{0, 0, 0, 0, 0};
        for (const auto& a : articles_.findAll()) {
            ++d.articleCount;
            if (a.published) ++d.publishedCount;
            d.totalLikes += a.likes;
        }
        for (const auto& c : comments_.findAll()) {
            ++d.commentCount;
            if (!c.moderated) ++d.pendingComments;
        }
        return d;
    }
};

} // namespace minifw
