// درس ۱۶: Promise — پایه‌ی کد غیرهمگام
// اجرا: node examples/16_promise.js

// Promise = «وعده‌ای» برای یک نتیجه‌ی آینده که یا موفق (resolve) یا ناموفق (reject) می‌شود.

function fetchUser(id) {
  return new Promise((resolve, reject) => {
    setTimeout(() => {                          // شبیه‌سازی شبکه
      if (id > 0) resolve({ id, name: `user-${id}` });
      else reject(new Error("شناسه نامعتبر"));
    }, 100);
  });
}

// حالت ۱: زنجیره‌ی then/catch:
fetchUser(1)
  .then(user => { console.log("دریافت شد:", user.name); return fetchUser(2); })
  .then(user => console.log("دومین:", user.name))
  .catch(err => console.error("خطا:", err.message))
  .finally(() => console.log("پایان (finally همیشه اجرا می‌شود)"));

// حالت ۲: چند درخواست هم‌زمان — Promise.all:
Promise.all([fetchUser(3), fetchUser(4), fetchUser(5)])
  .then(users => console.log("همه:", users.map(u => u.name).join(", ")))
  .catch(err => console.error("یکی شکست خورد:", err.message));

// حالت ۳: اولین موفق — Promise.race:
Promise.race([fetchUser(9), fetchUser(0)])
  .then(u => console.log("اولین:", u.name))
  .catch(e => console.log("اولین (شکست):", e.message));

// حالت ۴: خطای عمدی:
fetchUser(0)
  .then(() => console.log("نمی‌رسیم اینجا"))
  .catch(err => console.log("گرفته شد:", err.message));
