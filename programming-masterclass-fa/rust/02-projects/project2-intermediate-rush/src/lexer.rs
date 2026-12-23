//! tokenizer — تبدیل خط خام به توکن
//!
//! نکته‌های آموزشی:
//! - رشتهٔ ورودی قرض گرفته می‌شود (&str) و توکن‌ها مالکیت متن خودشان را دارند (String)
//! - سه context برای کاراکترها: بدون quote، '...' (literal)، "..." (توسعه‌پذیر)
//! - یک token که از quote یا escape یا $-expansion آمده باشد `quoted` است —
//!   پس parser آن را به‌عنوان عملگر (مثل > یا |) نمی‌بیند؛ دقیقاً رفتار sh.
//!
//! معنای دقیق `quoted`:
//!   quoted == false ⇒ توکن «فقط» از کاراکترهای ساده ساخته شده (هرگز عملگر نیست،
//!     چون عملگرها جدا tokenize می‌شوند — ولی برای پارسر علامت «متن ساده» است)
//!   quoted == true  ⇒ توکن از quote/escape/expansion آمده و هرگز عملگر نمی‌شود

/// نوع توکن
#[derive(Debug, Clone, PartialEq, Eq)]
pub struct Token {
    /// متن توکن (بعد از برداشتن quoteها)
    pub text: String,
    /// آیا از quote/escape/expansion آمده؟ (⇒ عملگر نیست)
    pub quoted: bool,
}

impl Token {
    /// آیا این توکن عملگر داده‌شده است؟ (فقط توکن بدون quote)
    pub fn is_op(&self, op: &str) -> bool {
        !self.quoted && self.text == op
    }
}

/// عملگرهای نحوی
pub const OP_PIPE: &str = "|";
pub const OP_AND: &str = "&&";
pub const OP_OR: &str = "||";
pub const OP_REDIRECT_OUT: &str = ">";
pub const OP_REDIRECT_APPEND: &str = ">>";
pub const OP_REDIRECT_IN: &str = "<";
pub const OP_SEMI: &str = ";"; // جداکنندهٔ فرمان‌ها — مثل sh

/// خطاها
#[derive(Debug, Clone, PartialEq, Eq)]
pub enum LexError {
    UnterminatedQuote(char),
    DanglingEscape,
    BadAmpersand,
}

impl std::fmt::Display for LexError {
    fn fmt(&self, f: &mut std::fmt::Formatter<'_>) -> std::fmt::Result {
        match self {
            LexError::UnterminatedQuote(q) => write!(f, "quote «{}» بسته نشده", q),
            LexError::DanglingEscape => write!(f, "\\ در آخر خط"),
            LexError::BadAmpersand => write!(f, "& تکی پشتیبانی نمی‌شود (فقط &&)"),
        }
    }
}

/// نتیجهٔ tokenize
type TokResult = Result<Vec<Token>, LexError>;

/// بسط متغیر با نام — به‌صورت closure پاس می‌شود (dependency injection)
/// تا بتوان بدون دست زدن به محیطِ جهانی، تست نوشت.
// (allow: false-positive unused_assignments از macro در آخرین فراخوانی flush)
#[allow(unused_assignments)]
pub fn tokenize_with<F>(line: &str, lookup: F) -> TokResult
where
    F: Fn(&str) -> Option<String>,
{
    let chars: Vec<char> = line.chars().collect(); // UTF-8 → Vec<char> برای index امن
    let mut tokens: Vec<Token> = Vec::new();

    // کلمهٔ در حال ساخت:
    let mut cur = String::new();
    let mut cur_plain_only = true; // آیا فقط از کاراکترهای ساده ساخته شده؟
    let mut has_cur = false;

    macro_rules! flush {
        () => {
            if has_cur {
                tokens.push(Token {
                    text: std::mem::take(&mut cur),
                    quoted: !cur_plain_only,
                });
                cur_plain_only = true;
                has_cur = false;
            }
        };
    }

    let mut i = 0usize;
    while i < chars.len() {
        let c = chars[i];
        match c {
            ' ' | '\t' => {
                flush!();
                i += 1;
            }
            '\'' => {
                // single quote — همه‌چیز literal تا ' بعدی
                let mut j = i + 1;
                while j < chars.len() && chars[j] != '\'' {
                    cur.push(chars[j]);
                    j += 1;
                }
                if j >= chars.len() {
                    return Err(LexError::UnterminatedQuote('\''));
                }
                cur_plain_only = false;
                has_cur = true;
                i = j + 1;
            }
            '"' => {
                let mut j = i + 1;
                while j < chars.len() && chars[j] != '"' {
                    match chars[j] {
                        '\\' if j + 1 < chars.len() => {
                            // در double quote فقط \" و \\ معنا دارند؛ ساده‌سازی: هر دو
                            cur.push(chars[j + 1]);
                            j += 2;
                        }
                        '$' => {
                            // بسط داخل double quote
                            let (name, next) = read_var_name(&chars, j + 1);
                            if name.is_empty() {
                                cur.push('$');
                            } else {
                                cur.push_str(&lookup(&name).unwrap_or_default());
                            }
                            j = next;
                        }
                        other => {
                            cur.push(other);
                            j += 1;
                        }
                    }
                }
                if j >= chars.len() {
                    return Err(LexError::UnterminatedQuote('"'));
                }
                cur_plain_only = false;
                has_cur = true;
                i = j + 1;
            }
            '\\' => {
                // escape کاراکتر بعدی — خاص بودنش از بین می‌رود
                let next = chars.get(i + 1).copied().ok_or(LexError::DanglingEscape)?;
                cur.push(next);
                cur_plain_only = false;
                has_cur = true;
                i += 2;
            }
            '|' => {
                flush!();
                if chars.get(i + 1) == Some(&'|') {
                    // || (or) — نه &&!
                    tokens.push(Token { text: OP_OR.into(), quoted: false });
                    i += 2;
                } else {
                    tokens.push(Token { text: OP_PIPE.into(), quoted: false });
                    i += 1;
                }
            }
            '&' => {
                flush!();
                if chars.get(i + 1) == Some(&'&') {
                    tokens.push(Token { text: OP_AND.into(), quoted: false });
                    i += 2;
                } else {
                    return Err(LexError::BadAmpersand);
                }
            }
            '>' => {
                flush!();
                if chars.get(i + 1) == Some(&'>') {
                    tokens.push(Token { text: OP_REDIRECT_APPEND.into(), quoted: false });
                    i += 2;
                } else {
                    tokens.push(Token { text: OP_REDIRECT_OUT.into(), quoted: false });
                    i += 1;
                }
            }
            '<' => {
                flush!();
                tokens.push(Token { text: OP_REDIRECT_IN.into(), quoted: false });
                i += 1;
            }
            ';' => {
                // جداکنندهٔ فرمان‌ها — a ; b ; c (کم‌تقدم‌ترین عملگر)
                flush!();
                tokens.push(Token { text: OP_SEMI.into(), quoted: false });
                i += 1;
            }
            '$' => {
                // بسط متغیر در context بدون quote
                let (name, next) = read_var_name(&chars, i + 1);
                if name.is_empty() {
                    cur.push('$'); // $ تکی literal می‌ماند
                } else {
                    cur.push_str(&lookup(&name).unwrap_or_default());
                }
                cur_plain_only = false; // متنِ بسط‌یافته هرگز عملگر نیست
                has_cur = true;
                i = next;
            }
            other => {
                cur.push(other);
                has_cur = true;
                i += 1;
            }
        }
    }
    flush!();
    Ok(tokens)
}

/// خواندن نام متغیر بعد از $ — پشتیبانی ${NAME} و $NAME و $?
/// برگرداندن: (نام، index بعد از پایان)
fn read_var_name(chars: &[char], start: usize) -> (String, usize) {
    // حالت ${...}
    if chars.get(start) == Some(&'{') {
        let mut j = start + 1;
        let mut name = String::new();
        while j < chars.len() && chars[j] != '}' {
            name.push(chars[j]);
            j += 1;
        }
        return (name, (j + 1).min(chars.len())); // } را رد کن
    }
    // حالت $? — وضعیت آخرین فرمان (توسط caller تفسیر می‌شود)
    if chars.get(start) == Some(&'?') {
        return ("?".into(), start + 1);
    }
    // نام عادی: حروف/عدد/_
    let mut j = start;
    let mut name = String::new();
    while j < chars.len() && (chars[j].is_alphanumeric() || chars[j] == '_') {
        name.push(chars[j]);
        j += 1;
    }
    (name, j) // خالی مجاز است — caller $ تکی را literal می‌کند
}

/// tokenize با محیط واقعی (std::env) — wrapper راحت
pub fn tokenize(line: &str) -> TokResult {
    tokenize_with(line, lookup_env)
}

/// جست‌وجوی متغیر از محیط واقعی
pub fn lookup_env(name: &str) -> Option<String> {
    std::env::var(name).ok()
}

#[cfg(test)]
mod tests {
    use super::*;

    fn no_env(_: &str) -> Option<String> {
        None
    }
    fn fake_env(name: &str) -> Option<String> {
        match name {
            "HOME" => Some("/home/rustacean".into()),
            "USER" => Some("ferris".into()),
            _ => None,
        }
    }

    fn texts(toks: &[Token]) -> Vec<&str> {
        toks.iter().map(|t| t.text.as_str()).collect()
    }

    #[test]
    fn simple_words() {
        let t = tokenize_with("echo hello world", no_env).unwrap();
        assert_eq!(texts(&t), vec!["echo", "hello", "world"]);
    }

    #[test]
    fn single_quotes_preserve_everything() {
        let t = tokenize_with("echo '$HOME  *'", fake_env).unwrap();
        assert_eq!(texts(&t), vec!["echo", "$HOME  *"]);
        assert!(t[1].quoted);
    }

    #[test]
    fn double_quotes_expand() {
        let t = tokenize_with("echo \"$USER و $NOPE\"", fake_env).unwrap();
        assert_eq!(texts(&t), vec!["echo", "ferris و "]);
    }

    #[test]
    fn unquoted_expansion() {
        let t = tokenize_with("cat $HOME/x.txt", fake_env).unwrap();
        assert_eq!(texts(&t), vec!["cat", "/home/rustacean/x.txt"]);
    }

    #[test]
    fn brace_expansion() {
        let t = tokenize_with("echo ${USER}!", fake_env).unwrap();
        assert_eq!(texts(&t), vec!["echo", "ferris!"]);
    }

    #[test]
    fn escapes_remove_specialness() {
        let t = tokenize_with("echo a\\ b \\>", no_env).unwrap();
        assert_eq!(texts(&t), vec!["echo", "a b", ">"]);
        assert!(t[2].quoted); // از escape آمده → عملگر نیست
    }

    #[test]
    fn quoted_redirect_is_not_operator() {
        let t = tokenize_with("echo \">\"", no_env).unwrap();
        assert_eq!(t[1].text, ">");
        assert!(t[1].quoted);
        assert!(!t[1].is_op(">"));
    }

    #[test]
    fn expanded_value_is_never_operator() {
        // اگر متغیر مقدارش «>» باشد نباید redirect شود — مثل sh
        let t = tokenize_with("echo $R", |n| {
            if n == "R" { Some(">".into()) } else { None }
        })
        .unwrap();
        assert!(t[1].quoted);
        assert!(!t[1].is_op(">"));
    }

    #[test]
    fn operators_tokenized() {
        let t = tokenize_with("a | b && c || d > e >> f < g", no_env).unwrap();
        let ops: Vec<&str> = t.iter().filter(|x| !x.quoted).map(|x| x.text.as_str()).collect();
        assert_eq!(
            ops,
            vec!["a", "|", "b", "&&", "c", "||", "d", ">", "e", ">>", "f", "<", "g"]
        );
    }

    #[test]
    fn unterminated_quotes_error() {
        assert!(tokenize_with("echo 'abc", no_env).is_err());
        assert!(tokenize_with("echo \"abc", no_env).is_err());
    }

    #[test]
    fn single_amp_error() {
        assert!(tokenize_with("a & b", no_env).is_err());
    }

    #[test]
    fn empty_line() {
        assert!(tokenize_with("   ", no_env).unwrap().is_empty());
    }

    #[test]
    fn persian_words() {
        let t = tokenize_with("echo «سلام» دنیا", no_env).unwrap();
        assert_eq!(texts(&t), vec!["echo", "«سلام»", "دنیا"]);
    }

    #[test]
    fn empty_quotes_make_empty_token() {
        let t = tokenize_with("echo ''", no_env).unwrap();
        assert_eq!(t.len(), 2);
        assert_eq!(t[1].text, "");
        assert!(t[1].quoted);
    }

    #[test]
    fn semicolon_tokenized() {
        let t = tokenize_with("a ; b ;c", no_env).unwrap();
        let ops: Vec<&str> = t.iter().filter(|x| !x.quoted).map(|x| x.text.as_str()).collect();
        assert_eq!(ops, vec!["a", ";", "b", ";", "c"]);
    }

    #[test]
    fn lone_dollar_is_literal() {
        let t = tokenize_with("echo $", no_env).unwrap();
        assert_eq!(texts(&t), vec!["echo", "$"]);
    }
}
