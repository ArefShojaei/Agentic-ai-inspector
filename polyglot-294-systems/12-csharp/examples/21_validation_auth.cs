// درس ۲۱: Validation و Auth/Role با enum و Policy
// Validation#134 + Auth#21-25 + Role#35 + Permission#36 + Policy#37
// اجرا: dotnet run -- 21

namespace Examples;

// ── Validation#134: قواعد قابل‌ترکیب ──
public static class Validator
{
    public static (bool ok, List<string> errors) Check(params (string field, bool valid, string msg)[] rules)
    {
        var errors = rules.Where(r => !r.valid).Select(r => $"{r.field}: {r.msg}").ToList();
        return (errors.Count == 0, errors);
    }
}

// ── Role#35 با enum + سطح دسترسی ──
public enum Role { Guest = 0, Reader = 1, Editor = 2, Admin = 3 }

// ── Permission#36: هر عملیات حداقلِ نقش لازم را تعیین می‌کند ──
public static class Permissions
{
    private static readonly Dictionary<string, Role> _required = new()
    {
        ["article.create"] = Role.Editor,
        ["article.delete"] = Role.Admin,
        ["comment.moderate"] = Role.Admin,
        ["dashboard.view"] = Role.Admin,
    };

    public static bool Can(Role role, string action)
        => _required.TryGetValue(action, out var min) && role >= min;   // مقایسه‌ی سطحی با enum
}

// ── Policy#37: قاعده‌ی پیچیده‌تر از «حداقل نقش» — مثلاً نویسنده‌ی خودش ──
public record Article(int Id, int AuthorId, string Title);
public record UserContext(int Id, Role Role);

public static class Policies
{
    // policy ویرایش: نویسنده‌ی خودش یا admin
    public static bool CanEdit(UserContext user, Article article)
        => user.Role switch
        {
            Role.Admin => true,
            Role.Editor => article.AuthorId == user.Id,
            _ => false,
        };
}

public static class Lesson21
{
    public static void Run()
    {
        // ۱) اعتبارسنجی فرم ثبت‌نام
        string email = "not-an-email", name = "", age = "15";
        var (ok, errors) = Validator.Check(
            ("email", email.Contains('@') && email.EndsWith(".com"), "قالب ایمیل نامعتبر است"),
            ("name", !string.IsNullOrWhiteSpace(name), "نام خالی است"),
            ("age", int.TryParse(age, out var a) && a >= 18, "سن باید ≥ ۱۸ باشد")
        );
        Console.WriteLine($"اعتبارسنجی: ok={ok}");
        errors.ForEach(e => Console.WriteLine($"  ✗ {e}"));

        // ۲) نقش‌ها و مجوزها
        Console.WriteLine($"\nEditor می‌تواند article.create؟ {Permissions.Can(Role.Editor, "article.create")}");
        Console.WriteLine($"Editor می‌تواند article.delete؟ {Permissions.Can(Role.Editor, "article.delete")}");
        Console.WriteLine($"Admin می‌تواند dashboard.view؟ {Permissions.Can(Role.Admin, "dashboard.view")}");
        Console.WriteLine($"Guest می‌تواند comment.moderate؟ {Permissions.Can(Role.Guest, "comment.moderate")}");

        // ۳) policy نویسنده
        var article = new Article(1, AuthorId: 5, "معرفی C#");
        var editor5 = new UserContext(5, Role.Editor);
        var editor6 = new UserContext(6, Role.Editor);
        var admin = new UserContext(9, Role.Admin);

        Console.WriteLine($"\nنویسنده‌ی خودش ویرایش می‌کند؟ {Policies.CanEdit(editor5, article)}");
        Console.WriteLine($"editor دیگر؟ {Policies.CanEdit(editor6, article)}");
        Console.WriteLine($"admin؟ {Policies.CanEdit(admin, article)}");

        // ۴) pattern matching روی نقش برای پیام مناسب
        foreach (var u in new[] { editor5, editor6, admin })
        {
            string verdict = (u, Policies.CanEdit(u, article)) switch
            {
                ({ Role: Role.Admin }, true) => "admin همیشه می‌تواند",
                (_, true) => "نویسنده‌ی خودش است",
                _ => "اجازه‌ی لازم را ندارد (403)",
            };
            Console.WriteLine($"  کاربر {u.Id} ({u.Role}): {verdict}");
        }
    }
}
