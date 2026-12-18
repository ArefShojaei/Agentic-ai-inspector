// درس ۲۲: Auth، Role و Policy (#21-25, #35-38) — احراز هویت و مجوزها
// اجرا: dart run examples/22_auth.dart

// ═══ Authentication: شما «کسی» هستید ═══
class User {
  final int id;
  final String name;
  final String role; // reader | editor | admin
  const User(this.id, this.name, this.role);
  @override
  String toString() => '$name($role)';
}

class Auth {
  final Map<String, int> _tokens = {}; // token → userId
  final Map<int, User> _users = {};
  final Map<String, User> _byEmail = {};
  final Map<int, String> _passwords = {};
  int _nextId = 1;

  String register(String name, String email, String password) {
    if (_byEmail.containsKey(email)) throw StateError('ایمیل تکراری است');
    var user = User(_nextId++, name, 'reader');
    _users[user.id] = user;
    _byEmail[email] = user;
    _passwords[user.id] = _hash(password);
    return _issueToken(user);
  }

  String login(String email, String password) {
    var user = _byEmail[email];
    if (user == null || _passwords[user.id] != _hash(password)) {
      throw StateError('401 ایمیل یا رمز اشتباه');
    }
    return _issueToken(user);
  }

  // در دنیای واقعی از SHA-256 و salt استفاده کنید؛ اینجا فقط الگو:
  String _hash(String pw) => pw.split('').reversed.join();

  String _issueToken(User u) {
    var token = 'tok_${u.id}_${DateTime.now().millisecondsSinceEpoch % 100000}';
    _tokens[token] = u.id;
    return token;
  }

  User? userByToken(String? token) =>
      token == null ? null : _users[_tokens[token]];
}

// ═══ Authorization: «اجازه» دارید یا نه ═══
class Permissions {
  // هر نقش مجموعه‌ای از مجوزها دارد:
  static const rolePermissions = <String, Set<String>>{
    'reader': {'article.view', 'comment.create'},
    'editor': {'article.view', 'article.create', 'article.update', 'comment.create', 'comment.moderate'},
    'admin': {'*'}, // همه‌چیز
  };

  static bool can(String role, String permission) {
    var perms = rolePermissions[role] ?? const {};
    return perms.contains('*') || perms.contains(permission);
  }
}

// Policy: قواعد «مربوط به یک منبع» — مثلاً فقط نویسنده یا ادمین:
class ArticlePolicy {
  static bool update(User user, Map<String, dynamic> article) =>
      Permissions.can(user.role, 'article.update') &&
      (article['authorId'] == user.id || user.role == 'admin');

  static bool delete(User user, Map<String, dynamic> article) =>
      user.role == 'admin'; // حذف فقط ادمین!
}

void main() {
  var auth = Auth();

  var aliToken = auth.register('علی', 'ali@x.dev', 'pass123'); // reader
  var saraToken = auth.register('سارا', 'sara@x.dev', 'pass456'); // reader
  var sara = auth.userByToken(saraToken)!;

  print('ورود سارا: token=$saraToken');

  // Authentication جاری:
  print('کاربرِ توکن اول: ${auth.userByToken(aliToken)}');
  print('توکن جعلی: ${auth.userByToken('tok_999_1')}'); // null

  try {
    auth.login('sara@x.dev', 'wrong');
  } on StateError catch (e) {
    print('خطا: ${e.message}');
  }

  // ═══ Role و Permission ═══
  print('');
  print('reader می‌تواند comment.create؟ ${Permissions.can('reader', 'comment.create')}');
  print('reader می‌تواند article.create؟ ${Permissions.can('reader', 'article.create')}');
  print('admin می‌تواند هرچیز؟ ${Permissions.can('admin', 'any.thing')}');

  // ═══ Policy روی مقاله ═══
  print('');
  var article = {'id': 1, 'title': 'آموزش Dart', 'authorId': sara.id};
  // سارا reader است → نمی‌تواند:
  print('سارا(reader) ویرایش مقاله خودش؟ ${ArticlePolicy.update(sara, article)}');

  // حالا سارا را editor فرض کنیم (نقش‌ها در پروژه واقعی از DB می‌آیند):
  var editorSara = User(sara.id, sara.name, 'editor');
  print('سارا(editor) ویرایش مقاله خودش؟ ${ArticlePolicy.update(editorSara, article)}');

  // مقاله‌ی نفر دیگر:
  var otherArticle = {'id': 2, 'title': 'مقاله رضا', 'authorId': 99};
  print('سارا(editor) ویرایش مقاله دیگران؟ ${ArticlePolicy.update(editorSara, otherArticle)}');

  var admin = const User(777, 'مدیر', 'admin');
  print('ادمین ویرایش مقاله دیگران؟ ${ArticlePolicy.update(admin, otherArticle)}');
  print('ادمین حذف؟ ${ArticlePolicy.delete(admin, otherArticle)}');
  print('editor حذف؟ ${ArticlePolicy.delete(editorSara, article)}');
}
