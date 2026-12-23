// Framework/Attributes.cs — attribute های routing و validation (شبیه ASP.NET)

using System.Text.RegularExpressions;

namespace MiniMvc.Framework;

// ═══ Routing attributes ═══

/// <summary>مسیر GET — مثل [HttpGet("/posts/{id:int}")]. اگر template نداشت، از اسم متد ساخته می‌شود.</summary>
[AttributeUsage(AttributeTargets.Method)]
public sealed class HttpGetAttribute(string? template = null) : Attribute, IHttpMethodAttribute
{
    public string Method => "GET";
    public string? Template => template;
}

[AttributeUsage(AttributeTargets.Method)]
public sealed class HttpPostAttribute(string? template = null) : Attribute, IHttpMethodAttribute
{
    public string Method => "POST";
    public string? Template => template;
}

[AttributeUsage(AttributeTargets.Method)]
public sealed class HttpPutAttribute(string? template = null) : Attribute, IHttpMethodAttribute
{
    public string Method => "PUT";
    public string? Template => template;
}

[AttributeUsage(AttributeTargets.Method)]
public sealed class HttpDeleteAttribute(string? template = null) : Attribute, IHttpMethodAttribute
{
    public string Method => "DELETE";
    public string? Template => template;
}

internal interface IHttpMethodAttribute
{
    string Method { get; }
    string? Template { get; }
}

// ═══ Validation attributes ═══

/// <summary>فیلد الزامی — null/whitespace/خالی خطا می‌دهد.</summary>
[AttributeUsage(AttributeTargets.Property)]
public sealed class RequiredAttribute(string? message = null) : Attribute
{
    public string? Message => message;
}

/// <summary>حداکثر طول رشته.</summary>
[AttributeUsage(AttributeTargets.Property)]
public sealed class MaxLengthAttribute(int length, string? message = null) : Attribute
{
    public int Length => length;
    public string? Message => message;
}

/// <summary>حداقل طول رشته.</summary>
[AttributeUsage(AttributeTargets.Property)]
public sealed class MinLengthAttribute(int length, string? message = null) : Attribute
{
    public int Length => length;
    public string? Message => message;
}

/// <summary>بازهٔ عددی (شامل).</summary>
[AttributeUsage(AttributeTargets.Property)]
public sealed class RangeAttribute(int min, int max, string? message = null) : Attribute
{
    public int Min => min;
    public int Max => max;
    public string? Message => message;
}

// ═══ Helper مشترک attribute ها ═══

public static class AttributeInfo
{
    /// <summary>پیام خطا یا پیام پیش‌فرضِ فارسی.</summary>
    public static string ErrorOr(this Attribute attr, string fallback) =>
        (string?)attr.GetType().GetProperty("Message")?.GetValue(attr) ?? fallback;
}

/// <summary>خطای validation با جزئیات — status 400.</summary>
public class ValidationException(List<string> errors) : Exception("validation failed")
{
    public List<string> Errors { get; } = errors;
}
