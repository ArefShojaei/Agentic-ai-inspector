// درس ۱۷: async/await — نوشتن کد async به سبک sync
// اجرا: node examples/17_async_await.js

const wait = (ms) => new Promise(res => setTimeout(res, ms));

async function registerUser(name) {
  console.log(`۱) ثبت‌نام ${name}...`);
  await wait(100);                                  // توقف بدون بلاک کردن thread
  console.log("۲) ساخت حساب کاربری");
  await wait(100);
  console.log("۳) ارسال job ایمیل به صف (Queue #169)");
  await wait(100);
  return { id: 1, name };
}

async function main() {
  try {
    const user = await registerUser("مینا");          // انتظارِ نتیجه بدون .then
    console.log("✅ کاربر:", user);

    // اجرای موازی — نباید دو await پشت‌سرهم بی‌دلیل serialize شود:
    const [profile, stats] = await Promise.all([
      wait(50).then(() => "پروفایل"),
      wait(80).then(() => "آمار"),
    ]);
    console.log("موازی:", profile, "+", stats);
  } catch (err) {
    console.error("خطا:", err.message);
  }
}
main();

// نکته‌ی مهم فایل زمینه: «ارسال ایمیل نباید باعث معطل ماندن درخواست شود» —
// async/await ابزار اصلی برای این جداسازی در JS است.
