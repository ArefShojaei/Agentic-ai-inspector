//! بسط متغیرها — لایهٔ نازک روی lexer برای پشتیبانی از $? و محیط شل

use crate::lexer;

/// وضعیت شل که در بسط $ لازم است
#[derive(Debug, Clone)]
pub struct ShellContext {
    /// کد خروج آخرین فرمان (برای $?)
    pub last_status: i32,
}

impl Default for ShellContext {
    fn default() -> Self {
        ShellContext { last_status: 0 }
    }
}

impl ShellContext {
    /// tokenize با تزریق وضعیت شل — $? هم بسط می‌یابد
    pub fn tokenize(&self, line: &str) -> Result<Vec<lexer::Token>, lexer::LexError> {
        let status = self.last_status;
        lexer::tokenize_with(line, move |name| lookup(name, status))
    }
}

fn lookup(name: &str, last_status: i32) -> Option<String> {
    if name == "?" {
        return Some(last_status.to_string());
    }
    std::env::var(name).ok()
}

#[cfg(test)]
mod tests {
    use super::*;

    #[test]
    fn dollar_question_expands() {
        let ctx = ShellContext { last_status: 42 };
        // $? بدون quote کلمهٔ خودش را می‌سازد (مثل sh) — پس کل argv را با هم مقایسه می‌کنیم
        let t = ctx.tokenize("echo کد $? بود").unwrap();
        let joined: Vec<&str> = t.iter().map(|x| x.text.as_str()).collect();
        assert_eq!(joined, vec!["echo", "کد", "42", "بود"]);
        // و داخل quote جزو کلمهٔ قبلی می‌شود:
        let t = ctx.tokenize("echo \"کد $? بود\"").unwrap();
        assert_eq!(t[1].text, "کد 42 بود");
    }

    #[test]
    fn env_vars_still_work() {
        // متغیر تستی موقتی
        std::env::set_var("RUSH_TEST_VAR", "مقدار");
        let ctx = ShellContext::default();
        let t = ctx.tokenize("echo $RUSH_TEST_VAR").unwrap();
        assert_eq!(t[1].text, "مقدار");
        let _ = std::env::remove_var("RUSH_TEST_VAR");
    }
}
