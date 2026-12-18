// ─────────────────────────────────────────────────────────────
// Mini.Auth — Auth#21-25, Role#35, Permission#36, Policy#37, Token#28
// namespace Mini.Auth
// ─────────────────────────────────────────────────────────────
namespace Mini.Auth;

using Mini.Core;

public enum Role { Reader = 1, Editor = 2, Admin = 3 }

public record User(int Id, string Name, string Email, Role Role, string PasswordHash);

// ── Token#28: توکن ساده‌ی شبیه‌سازی‌شده (هش غیرامن — فقط برای دمو) ──
public static class Token
{
    public static string Issue(string secret, int userId)
        => Convert.ToHexString(System.Security.Cryptography.SHA1.HashData(
               System.Text.Encoding.UTF8.GetBytes(secret + ":" + userId)))[..24].ToLower()
           + "-" + userId;
}

// ── Permission#36 ──
public static class Permissions
{
    public static readonly Dictionary<string, Role> Required = new()
    {
        ["articles.create"] = Role.Editor,
        ["articles.update"] = Role.Editor,
        ["articles.delete"] = Role.Editor,   // تصمیم نهایی با Policy است
        ["comments.moderate"] = Role.Admin,
        ["admin.dashboard"] = Role.Admin,
        ["comments.create"] = Role.Reader,
        ["likes.create"] = Role.Reader,
    };

    public static bool Can(Role role, string action)
        => Required.TryGetValue(action, out var min) && role >= min;
}

// ── Policy#37: قواعد نویسنده‌محور ──
public static class Policies
{
    public static bool CanUpdate(User user, Cms.Article article) => user.Role switch
    {
        Role.Admin => true,
        Role.Editor => article.AuthorId == user.Id,
        _ => false,
    };

    public static bool CanDelete(User user, Cms.Article article) => CanUpdate(user, article);
}

// ── سرویس احراز هویت: Login#23 و Register ──
// marker کوچک برای تزریق container (الگوی Service Provider#18)
public interface IContainerAware { }

public class AuthService : IContainerAware
{
    private readonly IContainer? _c;
    public AuthService(IContainer c) { _c = c; }
    private readonly List<User> _users = [];
    private readonly Dictionary<string, int> _tokens = new();   // token → userId
    private readonly HashSet<string> _emails = new();
    private int _nextId = 1;

    public string Secret { get; set; } = "mini-secret";

    public User Register(string name, string email, string password, Role role)
    {
        new Validator()
            .Require("name", name).Min("name", name, 2)
            .Require("email", email).Email("email", email)
            .Require("password", password).Min("password", password, 4)
            .ThrowIfInvalid();
        if (!_emails.Add(email.ToLower()))
            throw new HttpException(422, $"email: «{email}» قبلاً ثبت شده");
        var user = new User(_nextId++, name, email, role, Hash(password));
        _users.Add(user);
        return user;
    }

    public (User user, string token) Login(string email, string password)
    {
        var user = _users.FirstOrDefault(u => u.Email.Equals(email, StringComparison.OrdinalIgnoreCase))
            ?? throw new HttpException(401, "ایمیل یا رمز اشتباه است");
        if (user.PasswordHash != Hash(password)) throw new HttpException(401, "ایمیل یا رمز اشتباه است");
        var token = Token.Issue(Secret, user.Id);
        _tokens[token] = user.Id;
        return (user, token);
    }

    public User? ByToken(string? token)
        => token != null && _tokens.TryGetValue(token, out var id) ? _users.FirstOrDefault(u => u.Id == id) : null;

    public IReadOnlyList<User> All => _users;

    static string Hash(string s) =>
        Convert.ToHexString(System.Security.Cryptography.SHA256.HashData(System.Text.Encoding.UTF8.GetBytes(s)))[..32];
}
