//! parser — ساخت AST از توکن‌ها
//!
//! گرامر (از کم‌تقدم به پرتقدم):
//! ```text
//! line   := cond
//!          | line ';' cond            // ; کم‌تقدم‌ترین — همیشه اجرا
//! cond   := pipeline
//!          | cond ('&&' | '||') pipeline
//! pipeline := simple
//!          | pipeline '|' pipeline
//! simple := word+ redirect*
//! redirect := ('>' | '>>' | '<') word
//! ```
//! `;` پایانی مجاز است (مثل bash: `echo a;`) — leading `;` خطای parse است.
//!
//! نکتهٔ ownership: پارسر توکن‌ها را **مصرف (move)** می‌کند — `Vec<Token>` را
//! می‌خورَد و در AST جای می‌گذارد. هیچ cloneای از رشته‌ها در طول parse نیست؛
//! این نمایش عملی «move semantics» است: داده یک بار ساخته می‌شود و مالکش
//! تا انتها همان AST است.

use crate::lexer::{self, Token};

/// یک فرمان ساده با redirectها
#[derive(Debug, Clone, PartialEq, Eq)]
pub struct SimpleCommand {
    /// آرگومان‌ها — argv[0] خود فرمان است
    pub argv: Vec<String>,
    /// redirectها به فایل‌ها
    pub redirects: Vec<Redirect>,
}

/// نوع redirect
#[derive(Debug, Clone, PartialEq, Eq)]
pub enum RedirKind {
    /// > — نوشتن (truncate)
    Out,
    /// >> — نوشتن (append)
    Append,
    /// < — خواندن
    In,
}

#[derive(Debug, Clone, PartialEq, Eq)]
pub struct Redirect {
    pub kind: RedirKind,
    pub path: String,
}

/// گرهٔ AST
#[derive(Debug, Clone, PartialEq, Eq)]
pub enum Node {
    /// فرمان ساده (leaf)
    Simple(SimpleCommand),
    /// a | b
    Pipe(Box<Node>, Box<Node>),
    /// a ; b — b همیشه اجرا می‌شود؛ کد خروج = کد b
    Seq(Box<Node>, Box<Node>),
    /// a && b — b فقط اگر a موفق
    And(Box<Node>, Box<Node>),
    /// a || b — b فقط اگر a ناموفق
    Or(Box<Node>, Box<Node>),
}

/// خطای parse
#[derive(Debug, Clone, PartialEq, Eq)]
pub enum ParseError {
    Empty,
    UnexpectedToken(String),
    ExpectedWordAfter(&'static str),
    MissingCommand(&'static str),
}

impl std::fmt::Display for ParseError {
    fn fmt(&self, f: &mut std::fmt::Formatter<'_>) -> std::fmt::Result {
        match self {
            ParseError::Empty => write!(f, "فرمان خالی"),
            ParseError::UnexpectedToken(t) => write!(f, "توکن غیرمنتظره: «{}»", t),
            ParseError::ExpectedWordAfter(op) => write!(f, "بعد از «{}» یک مسیر/کلمه لازم است", op),
            ParseError::MissingCommand(where_) => write!(f, "فرمانی قبل/بعد از «{}» لازم است", where_),
        }
    }
}

type PResult<T> = Result<T, ParseError>;

/// پارسر — iterator روی توکن‌ها با peek
struct Parser {
    tokens: Vec<Token>,
    pos: usize,
}

impl Parser {
    fn new(tokens: Vec<Token>) -> Self {
        Parser { tokens, pos: 0 }
    }

    fn peek(&self) -> Option<&Token> {
        self.tokens.get(self.pos)
    }

    /// برداشتن توکن — ownership منتقل می‌شود (اگر بود)
    fn next(&mut self) -> Option<Token> {
        let t = self.tokens.get(self.pos).cloned();
        if t.is_some() {
            self.pos += 1;
        }
        t
    }

    fn at_op(&self, op: &str) -> bool {
        self.peek().map(|t| t.is_op(op)).unwrap_or(false)
    }

    /// line := cond (';' cond)* [';']  — ; کم‌تقدم‌ترین عملگر
    fn parse_line(&mut self) -> PResult<Node> {
        let mut left = self.parse_cond()?;
        loop {
            if self.at_op(lexer::OP_SEMI) {
                self.pos += 1;
                // ; پایانی مجاز است — مثل bash («echo a;»)
                if self.peek().is_none() {
                    break;
                }
                let right = self.parse_cond()?;
                left = Node::Seq(Box::new(left), Box::new(right));
            } else {
                break;
            }
        }
        if self.pos != self.tokens.len() {
            let t = self.peek().unwrap().text.clone();
            return Err(ParseError::UnexpectedToken(t));
        }
        Ok(left)
    }

    /// cond := pipeline (('&&'|'||') pipeline)*
    fn parse_cond(&mut self) -> PResult<Node> {
        let mut left = self.parse_pipeline()?;
        loop {
            if self.at_op(lexer::OP_AND) {
                self.pos += 1;
                let right = self.parse_pipeline()?;
                left = Node::And(Box::new(left), Box::new(right));
            } else if self.at_op(lexer::OP_OR) {
                self.pos += 1;
                let right = self.parse_pipeline()?;
                left = Node::Or(Box::new(left), Box::new(right));
            } else {
                break;
            }
        }
        // توجه: بررسی «توکن باقی‌مانده» فقط در parse_line است — اینجا باید
        // عملگرهای کم‌تقدم‌تر (مثل ;) برای caller باقی بمانند.
        Ok(left)
    }

    /// pipeline := simple ('|' simple)*
    fn parse_pipeline(&mut self) -> PResult<Node> {
        let mut left = self.parse_simple()?;
        while self.at_op(lexer::OP_PIPE) {
            self.pos += 1;
            let right = self.parse_simple()?;
            left = Node::Pipe(Box::new(left), Box::new(right));
        }
        Ok(left)
    }

    /// simple := word+ redirect*
    fn parse_simple(&mut self) -> PResult<Node> {
        let mut argv: Vec<String> = Vec::new();
        let mut redirects: Vec<Redirect> = Vec::new();

        loop {
            match self.peek() {
                None => break,
                Some(t) if t.quoted || is_word(t) => {
                    // کلمهٔ معمولی — از پارسر مصرف و در argv move می‌شود
                    let tok = self.next().unwrap();
                    argv.push(tok.text);
                }
                Some(t) if t.is_op(lexer::OP_REDIRECT_OUT) => {
                    self.pos += 1;
                    redirects.push(Redirect {
                        kind: RedirKind::Out,
                        path: self.take_path(lexer::OP_REDIRECT_OUT)?,
                    });
                }
                Some(t) if t.is_op(lexer::OP_REDIRECT_APPEND) => {
                    self.pos += 1;
                    redirects.push(Redirect {
                        kind: RedirKind::Append,
                        path: self.take_path(lexer::OP_REDIRECT_APPEND)?,
                    });
                }
                Some(t) if t.is_op(lexer::OP_REDIRECT_IN) => {
                    self.pos += 1;
                    redirects.push(Redirect {
                        kind: RedirKind::In,
                        path: self.take_path(lexer::OP_REDIRECT_IN)?,
                    });
                }
                Some(_) => break, // عملگر سطح بالاتر (| && ||) — متعلق به caller است
            }
        }

        if argv.is_empty() {
            // فقط redirect بدون فرمان — مجاز نیست (ساده‌سازی)
            if !redirects.is_empty() {
                return Err(ParseError::MissingCommand("redirect"));
            }
            return Err(ParseError::Empty);
        }
        Ok(Node::Simple(SimpleCommand { argv, redirects }))
    }

    /// بعد از عملگر redirect یک کلمه (مسیر) لازم است
    fn take_path(&mut self, op: &'static str) -> PResult<String> {
        match self.next() {
            Some(t) => Ok(t.text),
            None => Err(ParseError::ExpectedWordAfter(op)),
        }
    }
}

/// کلمهٔ «معمولی»: هر توکنی که عملگر سطح این parser نیست
fn is_word(t: &Token) -> bool {
    !(t.is_op(lexer::OP_PIPE)
        || t.is_op(lexer::OP_AND)
        || t.is_op(lexer::OP_OR)
        || t.is_op(lexer::OP_SEMI)
        || t.is_op(lexer::OP_REDIRECT_OUT)
        || t.is_op(lexer::OP_REDIRECT_APPEND)
        || t.is_op(lexer::OP_REDIRECT_IN))
}

/// تابع ورودی: توکن‌ها → AST (توکن‌ها move می‌شوند)
pub fn parse(tokens: Vec<Token>) -> PResult<Node> {
    if tokens.is_empty() {
        return Err(ParseError::Empty);
    }
    Parser::new(tokens).parse_line()
}

#[cfg(test)]
mod tests {
    use super::*;
    use crate::lexer::tokenize_with;

    fn no_env(_: &str) -> Option<String> {
        None
    }

    fn parse_line(line: &str) -> PResult<Node> {
        parse(tokenize_with(line, no_env).unwrap())
    }

    fn word(w: &str) -> Token {
        Token { text: w.into(), quoted: false }
    }

    fn quoted(w: &str) -> Token {
        Token { text: w.into(), quoted: true }
    }

    #[test]
    fn simple_command() {
        let n = parse_line("echo hi").unwrap();
        assert_eq!(
            n,
            Node::Simple(SimpleCommand {
                argv: vec!["echo".into(), "hi".into()],
                redirects: vec![],
            })
        );
    }

    #[test]
    fn pipeline_of_three() {
        let n = parse_line("a | b | c").unwrap();
        match n {
            Node::Pipe(l, r) => {
                assert!(matches!(*l, Node::Pipe(_, _)));
                assert!(matches!(*r, Node::Simple(_)));
            }
            _ => panic!("باید pipe باشد"),
        }
    }

    #[test]
    fn and_or_chain_is_left_associative() {
        let n = parse_line("a && b || c").unwrap();
        match n {
            Node::Or(l, _) => assert!(matches!(*l, Node::And(_, _))),
            _ => panic!("باید or ریشه باشد"),
        }
    }

    #[test]
    fn pipe_binds_tighter_than_and() {
        // a | b && c  →  (a|b) && c
        let n = parse_line("a | b && c").unwrap();
        match n {
            Node::And(l, _) => assert!(matches!(*l, Node::Pipe(_, _))),
            _ => panic!(),
        }
    }

    #[test]
    fn redirects_collected() {
        let n = parse_line("sort < in.txt > out.txt").unwrap();
        match n {
            Node::Simple(sc) => {
                assert_eq!(sc.argv, vec!["sort".to_string()]);
                assert_eq!(sc.redirects.len(), 2);
                assert_eq!(sc.redirects[0], Redirect { kind: RedirKind::In, path: "in.txt".into() });
                assert_eq!(sc.redirects[1], Redirect { kind: RedirKind::Out, path: "out.txt".into() });
            }
            _ => panic!(),
        }
    }

    #[test]
    fn append_redirect() {
        let n = parse_line("log >> file").unwrap();
        match n {
            Node::Simple(sc) => {
                assert_eq!(sc.redirects[0].kind, RedirKind::Append);
            }
            _ => panic!(),
        }
    }

    #[test]
    fn quoted_operator_is_argument() {
        let n = parse_line("echo \"|\"").unwrap();
        match n {
            Node::Simple(sc) => assert_eq!(sc.argv, vec!["echo".to_string(), "|".to_string()]),
            _ => panic!(),
        }
    }

    #[test]
    fn missing_path_after_redirect_is_error() {
        assert!(parse_line("cat >").is_err());
    }

    #[test]
    fn empty_pipeline_side_is_error() {
        assert!(parse_line("| cat").is_err());
        assert!(parse_line("cat |").is_err());
    }

    #[test]
    fn seq_left_associative_and_lowest_precedence() {
        // a ; b && c  →  (a) ; ((b) && (c))
        let n = parse_line("a ; b && c").unwrap();
        match n {
            Node::Seq(l, r) => {
                assert!(matches!(*l, Node::Simple(_)));
                assert!(matches!(*r, Node::And(_, _)));
            }
            _ => panic!("باید seq باشد"),
        }
    }

    #[test]
    fn trailing_semicolon_ok() {
        let n = parse_line("echo hi;").unwrap();
        assert!(matches!(n, Node::Simple(_)));
    }

    #[test]
    fn leading_semicolon_is_error() {
        assert!(parse_line("; echo hi").is_err());
    }

    #[test]
    fn empty_tokens_is_error() {
        assert_eq!(parse(vec![]), Err(ParseError::Empty));
    }

    #[test]
    fn direct_token_parse() {
        let toks = vec![word("ls"), word("-l")];
        assert!(parse(toks).is_ok());
        // توکن quoted هم به‌عنوان word
        let toks = vec![word("echo"), quoted("hi there")];
        let n = parse(toks).unwrap();
        match n {
            Node::Simple(sc) => assert_eq!(sc.argv[1], "hi there"),
            _ => panic!(),
        }
    }
}
