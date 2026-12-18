# درس ۲: متغیرها، Symbol، nil، تبدیل
name = "سارا"                 # بدون تعریف نوع — local با حروف کوچک
age = 25
price = 19.99
nothing = nil                  # مثل null
sym = :admin                   # Symbol — شناسه‌ی سبک (کلید hash بهینه)

puts name, age, price, nothing.nil?, sym
puts "سارا" + String(42)       # تبدیل صریح
puts 10.to_s + "!"
puts "42".to_i + 1
puts :admin.to_s
# متغیر instance با @  —  ثابت با حروف بزرگ:
Count = 10
puts Count
