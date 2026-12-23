package store

import "time"

// now جداشده برای تست‌پذیری — در تست‌ها می‌توان زمان را قفل کرد (اینجا ساده نگه داشتیم)
var now = time.Now
