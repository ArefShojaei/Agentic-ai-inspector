// Ch12Patterns.cs — فصل ۱۲: الگوهای طراحی پرکاربرد در C# — Builder، Factory، Strategy، Mediator

using System;
using System.Collections.Generic;

namespace Examples;

public static class Ch12Patterns
{
    public static void Run()
    {
        // ══ ۱) Builder — ساخت گام‌به‌گامِ شیء پیچیده با fluent API ══
        // در C# مدرن: object initializer + init + required جای ساده‌ها را می‌گیرد؛
        // ولی برای validation مرحله‌ای/مقدار مشترک، Builder هنوز ارزشمند است.
        var query = new SqlQueryBuilder("users")
            .Where("age > 18")
            .Where("city = 'THR'")
            .OrderBy("name")
            .Limit(20)
            .Build();
        Console.WriteLine($"Builder: {query}");

        // ══ ۲) Factory — creation را از usage جدا کن ══
        INotifier email = NotifierFactory.Create("email");
        INotifier sms = NotifierFactory.Create("sms");
        email.Send("سلام");
        sms.Send("سلام");

        // Factory Method با generic و مکانیزم جدیدتر: static factory
        var range = Range.Create(1, 10);
        Console.WriteLine($"\nFactory (static): {range}");

        // ══ ۳) Strategy — الگوریتم قابل تعویض در runtime ══
        // در C# مدرن اغلب delegate/lambda کافی است؛ interface برای strategy های stateful
        var cart = 250_000m;
        foreach (var (name, strategy) in new (string, IDiscountStrategy)[]
                 {
                     ("بدون تخفیف", new NoDiscount()),
                     ("مشتری وفادار", new LoyalCustomerDiscount(0.15m)),
                     ("حراج فصلی",   new SeasonalDiscount(50_000, 0.10m)),
                 })
        {
            Console.WriteLine($"  {name,-12}: {strategy.Apply(cart):N0} ریال");
        }

        // ══ ۴) Mediator — مرکز ارتباط به‌جای گفت‌وگوی مستقیم اجزا ══
        // (ASP.NET Core pipeline و «حالت سادهٔ MediatR» همین‌اند — مفهومی در فصل ۱۲ README)
        var tower = new ControlTower();                    // mediator
        var p1 = new Airplane("IR-101", tower);
        var p2 = new Airplane("IR-202", tower);
        p1.RequestLanding();
        p2.RequestLanding();
        p1.Land();        // فرود اولی → mediator به نفر بعدی مجوز می‌دهد

        Console.WriteLine("\n«الگوها وابسته به زبان‌اند: در C# هرجا می‌شود از record، delegate و\nLINQ به‌جای الگوهای سنگین کلاسیک استفاده کرد — سادگی بر تشریفات»");
    }
}

// ════ Builder ════
public sealed class SqlQueryBuilder(string table)
{
    private readonly List<string> _where = [];
    private string _orderBy = "";
    private int _limit;

    public SqlQueryBuilder Where(string condition) { _where.Add(condition); return this; }
    public SqlQueryBuilder OrderBy(string column) { _orderBy = column; return this; }
    public SqlQueryBuilder Limit(int n) { _limit = n; return this; }

    public string Build()   // نقاط نهایی: اعتبارسنجی + ساخت شیء
    {
        var w = _where.Count > 0 ? " WHERE " + string.Join(" AND ", _where) : "";
        var o = _orderBy.Length > 0 ? $" ORDER BY {_orderBy}" : "";
        var l = _limit > 0 ? $" LIMIT {_limit}" : "";
        return $"SELECT * FROM {table}{w}{o}{l}";
    }
}

// ════ Factory ════
public interface INotifier { void Send(string message); }

public sealed class EmailNotifier : INotifier
{
    public void Send(string m) => Console.WriteLine($"📧 Email: {m}");
}

public sealed class SmsNotifier : INotifier
{
    public void Send(string m) => Console.WriteLine($"📱 SMS: {m}");
}

public static class NotifierFactory
{
    // کلید → نوع؛ creation فقط اینجا می‌ماند (single point of change)
    public static INotifier Create(string channel) => channel.ToLowerInvariant() switch
    {
        "email" => new EmailNotifier(),
        "sms"   => new SmsNotifier(),
        _       => throw new ArgumentException($"کانال ناشناخته: {channel}"),
    };
}

public readonly record struct Range(int Start, int End)
{
    public static Range Create(int start, int end) =>
        end < start ? throw new ArgumentException("end باید ≥ start باشد") : new Range(start, end);
    public override string ToString() => $"[{Start}..{End}]";
}

// ════ Strategy ════
public interface IDiscountStrategy { decimal Apply(decimal price); }

public sealed class NoDiscount : IDiscountStrategy
{
    public decimal Apply(decimal price) => price;
}

public sealed class LoyalCustomerDiscount(decimal percent) : IDiscountStrategy
{
    public decimal Apply(decimal price) => price * (1 - percent);
}

public sealed class SeasonalDiscount(decimal threshold, decimal percent) : IDiscountStrategy
{
    public decimal Apply(decimal price) => price > threshold ? price * (1 - percent) : price;
}

// ════ Mediator ════
public class ControlTower          // همهٔ هماهنگی اینجا — هواپیماها همدیگر را نمی‌شناسند
{
    private readonly Queue<string> _waiting = [];
    private string? _onRunway;      // هواپیمایی که روی باند است

    public void RequestLanding(string flight)
    {
        if (_onRunway is null)
        {
            _onRunway = flight;
            Console.WriteLine($"\n✈ {flight}: مجوز فرود صادر شد (باند آزاد)");
        }
        else
        {
            _waiting.Enqueue(flight);
            Console.WriteLine($"✈ {flight}: در صف ({string.Join(",", _waiting)})");
        }
    }

    public void Landed(string flight)
    {
        if (_onRunway != flight) return;
        _onRunway = null;
        if (_waiting.Count > 0)
        {
            _onRunway = _waiting.Dequeue();
            Console.WriteLine($"✈ {_onRunway}: باند آزاد شد — مجوز فرود");
        }
    }
}

public class Airplane(string flight, ControlTower tower)
{
    public void RequestLanding() => tower.RequestLanding(flight);
    public void Land() => tower.Landed(flight);   // اعلام فرود به mediator
}
