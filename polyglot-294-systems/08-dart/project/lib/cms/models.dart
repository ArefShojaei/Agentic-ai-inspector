// cms/models.dart — Article (#57) · Category (#58) · Comment (#60)
// · Like (#61) · Draft (#69) · Publishing (#70)

library;

import '../core/repository.dart';
import '../routing/router.dart';

class Article extends Entity {
  String title;
  String content;
  String slug;
  int authorId;
  int? categoryId;
  String status; // draft | published
  int views = 0;
  final Set<int> likedBy = {}; // Like System (#61)

  Article(this.title, this.content, this.authorId,
      {this.categoryId, this.status = 'draft'}) // Draft (#69)
      : slug = slugify(title);

  Article copyWith({String? title, String? content, int? categoryId}) {
    var a = Article(title ?? this.title, content ?? this.content, authorId,
        categoryId: categoryId ?? this.categoryId, status: status);
    a.id = id;
    a.views = views;
    a.slug = slug;
    return a;
  }

  Map<String, dynamic> toMap() => {
        'id': id,
        'title': title,
        'slug': slug,
        'content': content,
        'authorId': authorId,
        'categoryId': categoryId,
        'status': status,
        'views': views,
        'likes': likedBy.length,
        'createdAt': createdAt.toIso8601String(),
        'updatedAt': updatedAt?.toIso8601String(),
        'deleted': deleted,
      };

  bool get isPublished => status == 'published';
}

class Category extends Entity {
  final String name;
  Category(this.name);

  Map<String, dynamic> toMap() =>
      {'id': id, 'name': name, 'createdAt': createdAt.toIso8601String()};
}

class Comment extends Entity {
  final int articleId;
  final int authorId;
  String content;
  String status; // pending | approved | rejected — Moderation (#66)

  Comment(this.articleId, this.authorId, this.content)
      : status = 'pending';

  Map<String, dynamic> toMap() => {
        'id': id,
        'articleId': articleId,
        'authorId': authorId,
        'content': content,
        'status': status, // pending تا تأیید شود
        'createdAt': createdAt.toIso8601String(),
      };
}

/// Repository های تایپ‌دار:
class ArticleRepository extends Repository<Article> {}
class CategoryRepository extends Repository<Category> {}
class CommentRepository extends Repository<Comment> {}
