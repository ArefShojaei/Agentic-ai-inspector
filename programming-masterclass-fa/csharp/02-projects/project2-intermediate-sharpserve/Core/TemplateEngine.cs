// Core/TemplateEngine.cs — موتور قالب ساده با {{name}}، {{#if}} و {{#each}}

using System.Text;
using System.Text.RegularExpressions;

namespace SharpServe.Core;

/// <summary>
/// Template engine مینیمال (شبیه Handlebars):
///   {{key}}          → جای‌گذاری مقدار (HTML-escaped)
///   {{#if key}} … {{/if}}          → شرط (truthiness: null/false/خالی = false)
///   {{#each key}} … {{/each}}      → تکرار روی IEnumerable؛ داخلش {{this}} و {{فیلدها}}
/// از دیتای anonymous object / Dictionary پشتیبانی می‌کند (reflection).
/// </summary>
public static partial class TemplateEngine
{
    public static string Render(string template, object model)
    {
        var ctx = new Context(model);
        var result = new StringBuilder();
        RenderBlock(template, ctx, result);
        return result.ToString();
    }

    // ── block-level rendering (مدیریت if/each) ──
    private static void RenderBlock(string text, Context ctx, StringBuilder output)
    {
        var pos = 0;
        while (pos < text.Length)
        {
            var open = text.IndexOf("{{", pos);
            if (open < 0) { output.Append(text[pos..]); break; }

            output.Append(text[pos..open]);      // متنِ قبل از تگ — در هر دو حالت (خام/عادی)

            // {{{key}}} → خروجی خام (بدون escape) — برای HTML آماده
            if (open + 2 < text.Length && text[open + 2] == '{')
            {
                var closeRaw = text.IndexOf("}}}", open);
                if (closeRaw < 0) { output.Append(text[open..]); break; }
                var rawTag = text[(open + 3)..closeRaw].Trim();
                output.Append(Resolve(rawTag, ctx));            // بدون Escape
                pos = closeRaw + 3;
                continue;
            }

            var close = text.IndexOf("}}", open);
            if (close < 0) { output.Append(text[open..]); break; }

            var tag = text[(open + 2)..close].Trim();
            pos = close + 2;

            switch (tag)
            {
                case string t when t.StartsWith("#if "):
                    pos = RenderIf(text, pos, t[4..].Trim(), ctx, output);
                    break;
                case string t when t.StartsWith("#each "):
                    pos = RenderEach(text, pos, t[6..].Trim(), ctx, output);
                    break;
                case { Length: 0 }:
                    break;                              // {{}} خالی → هیچ
                default:
                    output.Append(Escape(Resolve(tag, ctx)));    // مقدار ساده
                    break;
            }
        }
    }

    private static int RenderIf(string text, int pos, string key, Context ctx, StringBuilder output)
    {
        var (body, end) = ExtractBlock(text, pos, "#if", "/if");
        if (Truthy(Resolve(key, ctx)))
            RenderBlock(body, ctx, output);
        return end;
    }

    private static int RenderEach(string text, int pos, string key, Context ctx, StringBuilder output)
    {
        var (body, end) = ExtractBlock(text, pos, "#each", "/each");
        var value = ResolveRaw(key, ctx);

        // string خودش IEnumerable<char> است نه IEnumerable<object> — پس شرط اضافه لازم نیست
        if (value is IEnumerable<object> items)
        {
            var index = 0;
            foreach (var item in items)
            {
                // هر آیتم → context جدید با this و @index
                RenderBlock(body, ctx.Push(item, index++), output);
            }
        }
        return end;
    }

    // پیدا کردن بلوکِ متقارن {{#x}} … {{/x}} (با پشتیبانی از تودرتویی هم‌نام)
    private static (string Body, int End) ExtractBlock(string text, int pos, string openTag, string closeTag)
    {
        int depth = 1, scan = pos;
        while (scan < text.Length && depth > 0)
        {
            var next = text.IndexOf("{{", scan);
            if (next < 0) return (text[pos..], text.Length);

            var close = text.IndexOf("}}", next);
            if (close < 0) return (text[pos..], text.Length);

            var tag = text[(next + 2)..close].Trim();
            if (tag.StartsWith("#" + openTag[1..])) depth++;
            else if (tag == closeTag) depth--;

            if (depth == 0)
            {
                return (text[pos..next], close + 2);
            }
            scan = close + 2;
        }
        return (text[pos..], text.Length);
    }

    // ── resolution: مسیر نقطه‌ای (a.b) + this + @index ──
    // اول نسبت به آیتمِ جاریِ حلقه (Current) و اگر چیزی نبود نسبت به مدلِ ریشه
    private static object? ResolveRaw(string path, Context ctx)
    {
        if (ctx.Current is not null)
        {
            var inner = ResolveOn(path, ctx.Current, ctx);
            if (inner is not null) return inner;
        }
        return ResolveOn(path, ctx.Root, ctx);
    }

    private static string Resolve(string path, Context ctx) => ResolveRaw(path, ctx)?.ToString() ?? "";

    private static object? ResolveOn(string path, object start, Context ctx)
    {
        object? current = start;
        foreach (var part in path.Split('.'))
        {
            if (current is null) return null;

            if (part == "this") { /* مسیر this.x از همین context ادامه می‌دهد */ }
            else if (part == "@index") { return ctx.Index; }
            else if (current is IDictionary<string, object?> dict)
            {
                if (!dict.TryGetValue(part, out current)) return null;
            }
            else
            {
                var prop = current.GetType().GetProperty(part,
                    System.Reflection.BindingFlags.Public | System.Reflection.BindingFlags.Instance | System.Reflection.BindingFlags.IgnoreCase);
                if (prop is null) return null;
                current = prop.GetValue(current);
            }
        }
        return current;
    }

    private static bool Truthy(string? s) => s is not null && s.Length > 0 && s is not "False" and not "false" and not "0";

    // XSS اساسی — خروجی HTML همیشه escape شود
    private static string Escape(string s) => s
        .Replace("&", "&amp;").Replace("<", "&lt;").Replace(">", "&gt;")
        .Replace("\"", "&quot;").Replace("'", "&#39;");

    private sealed class Context(object root, object? current = null, int index = -1)
    {
        public object Root { get; } = root;
        public object? Current { get; } = current;
        public int Index { get; } = index;

        public Context Push(object item, int index) => new(Root, item, index);
    }
}
