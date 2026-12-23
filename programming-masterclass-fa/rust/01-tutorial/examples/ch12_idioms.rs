// فصل ۱۲ — idioms: builder، newtype و (مفهومی) typestate
// rustc -A dead_code ch12_idioms.rs && ./ch12_idioms

// ─── newtype: مقاوم‌سازی واحد‌ها و جلوگیری از قاطی شدن ───
#[derive(Debug, Clone, Copy, PartialEq)]
struct Meters(f64);
#[derive(Debug, Clone, Copy, PartialEq)]
struct Feet(f64);

impl std::ops::Add for Meters {
    type Output = Meters;
    fn add(self, other: Meters) -> Meters {
        Meters(self.0 + other.0) // متر + متر — منطقی
    }
}
// Meters + Feet کامپایل نمی‌شود — دقیقاً همان چیزی که می‌خواهیم!
impl From<Feet> for Meters {
    fn from(f: Feet) -> Meters {
        Meters(f.0 / 3.280_84)
    }
}

// ─── builder: struct با فیلدهای اختیاری زیاد ───
#[derive(Debug)]
struct Server {
    host: String,
    port: u16,
    timeout: Option<u32>,
    verbose: bool,
}

struct ServerBuilder {
    host: String,
    port: u16,
    timeout: Option<u32>,
    verbose: bool,
}

impl Default for ServerBuilder {
    fn default() -> Self {
        ServerBuilder {
            host: String::from("localhost"),
            port: 80,
            timeout: None,
            verbose: false,
        }
    }
}

impl ServerBuilder {
    pub fn new(host: &str) -> Self {
        Self {
            host: host.to_string(),
            ..Self::default()
        }
    }
    // consuming builder — هر متد self را می‌گیرد و برمی‌گرداند
    pub fn port(mut self, p: u16) -> Self {
        self.port = p;
        self
    }
    pub fn timeout(mut self, ms: u32) -> Self {
        self.timeout = Some(ms);
        self
    }
    pub fn verbose(mut self, v: bool) -> Self {
        self.verbose = v;
        self
    }
    pub fn build(self) -> Server {
        Server {
            host: self.host,
            port: self.port,
            timeout: self.timeout,
            verbose: self.verbose,
        }
    }
}

impl Server {
    pub fn builder(host: &str) -> ServerBuilder {
        ServerBuilder::new(host)
    }
}

// ─── typestate (ساده‌شده): وضعیت در نوع ───
// فایل «باز» متد close دارد؛ «بسته» متد open — اشتباه غیرممکن
struct OpenFile;
struct ClosedFile;

struct File<State> {
    name: String,
    _state: std::marker::PhantomData<State>, // بدون فیلد واقعی
}

impl File<OpenFile> {
    fn read(&self) -> String {
        format!("[محتوای {}]", self.name)
    }
    fn close(self) -> File<ClosedFile> {
        // مصرف open → ساخت closed
        File {
            name: self.name,
            _state: std::marker::PhantomData,
        }
    }
}
impl File<ClosedFile> {
    fn open(name: &str) -> File<OpenFile> {
        File {
            name: name.to_string(),
            _state: std::marker::PhantomData,
        }
    }
}

fn main() {
    // newtype:
    let a = Meters(100.0);
    let b = Meters(50.0);
    let total = a + b;
    println!("متر: {:?} → پا: {:?}", total, Feet(total.0 * 3.280_84));
    let m: Meters = Feet(328.084).into();
    println!("تبدیل پا→متر: {:?}", m);
    // let wrong = Meters(1.0) + Feet(1.0); // ⚠️ کامپایل نمی‌شود — واحد قاطی نشد

    // builder — زنجیرهٔ خوانا:
    let s = Server::builder("example.com")
        .port(8080)
        .timeout(3000)
        .verbose(true)
        .build();
    println!("server = {:?}", s);

    let default_server = Server::builder("local").build();
    println!("default = {:?}", default_server);

    // typestate:
    let f = File::<ClosedFile>::open("data.txt");
    let content = f.read();
    println!("{}", content);
    let closed = f.close();
    // closed.read();  // ⚠️ کامپایل نمی‌شود: فایل بسته read ندارد!
    let reopened = File::<ClosedFile>::open(&closed.name);
    println!("بازخوانی: {}", reopened.read());
}
