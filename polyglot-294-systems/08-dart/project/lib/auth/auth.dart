// auth/auth.dart — Authentication (#21-25) + Token (#28)
// + Role (#35) + Permission (#36) + Policy (#37) + Gate (#38)

library;

import 'dart:math';

import '../core/events.dart';

class User {
  final int id;
  final String name;
  final String email;
  final String role;
  User(this.id, this.name, this.email, this.role);

  Map<String, dynamic> toMap() => {'id': id, 'name': name, 'email': email, 'role': role};
}

class AuthService {
  final Map<String, int> _tokens = {}; // token → userId
  final Map<int, User> _users = {};
  final Map<String, User> _byEmail = {};
  final Map<int, String> _passwords = {};
  final Map<int, Set<String>> _permissions = {}; // مجوزهای اضافه‌ی کاربر
  final Map<String, int> _tokenTtl = {};
  int _nextId = 1;
  final Random _rnd = Random();

  /// Register (#24):
  User register(String name, String email, String password, {String role = 'reader'}) {
    if (_byEmail.containsKey(email)) {
      throw Exception('ایمیل قبلاً ثبت شده است');
    }
    var user = User(_nextId++, name, email, role);
    _users[user.id] = user;
    _byEmail[email] = user;
    _passwords[user.id] = _hash(password);
    _permissions[user.id] = {};
    return user;
  }

  /// Login (#23) → token (#28):
  String login(String email, String password) {
    var user = _byEmail[email];
    if (user == null || _passwords[user.id] != _hash(password)) {
      throw Exception('ایمیل یا رمز عبور اشتباه است');
    }
    var token = _newToken(user.id);
    return token;
  }

  void logout(String? token) {
    if (token != null) _tokens.remove(token); // Logout (#25)
  }

  String _newToken(int userId) {
    var token = List.generate(24, (_) => _rnd.nextInt(16).toRadixString(16)).join();
    _tokens['$token-${_tokenTtl.length}'] = userId; // suffix یکتا
    return '$token-${_tokenTtl.length}';
  }

  /// هش ساده برای دمو — در دنیای واقعی: bcrypt/argon2.
  String _hash(String pw) {
    var bytes = pw.codeUnits;
    var out = <int>[];
    for (var i = 0; i < bytes.length; i++) {
      out.add((bytes[i] + (i + 1) * 31) % 256); // هش وابسته به موقعیت
    }
    return out.map((b) => b.toRadixString(16).padLeft(2, '0')).join();
  }

  User? userByToken(String? token) =>
      token == null ? null : _users[_tokens[token]];

  User userByTokenOrFail(String? token) =>
      userByToken(token) ?? (throw UnauthorizedException());

  void grantPermission(int userId, String permission) =>
      _permissions.putIfAbsent(userId, () => {}).add(permission);
}

/// Role (#35) + Permission (#36):
class Gate {
  static const rolePermissions = <String, Set<String>>{
    'reader': {'article.view', 'comment.create', 'article.like'},
    'editor': {'article.view', 'article.create', 'article.update', 'article.publish',
        'comment.create', 'article.like', 'comment.moderate'},
    'admin': {'*'},
  };

  /// مجوز نقش + مجوزهای شخصی کاربر.
  static bool can(AuthService auth, User user, String permission) {
    if (user.role == 'admin') return true; // admin همه‌چیز
    var rolePerms = rolePermissions[user.role] ?? const <String>{};
    var extra = auth._permissions[user.id] ?? const <String>{};
    return rolePerms.contains(permission) || extra.contains(permission);
  }
}

/// Policy (#37) — قواعد مربوط به یک منبع (مقاله).
class ArticlePolicy {
  static bool update(User user, Map<String, dynamic> article) =>
      user.role == 'admin' || article['authorId'] == user.id;

  static bool delete(User user, Map<String, dynamic> article) =>
      user.role == 'admin'; // حذف فقط ادمین

  static bool moderate(User user) =>
      user.role == 'admin' || user.role == 'editor';

  static bool publish(User user, Map<String, dynamic> article) =>
      user.role == 'admin' || article['authorId'] == user.id;
}
