# درس ۵: Block، Proc، Lambda — قلب Ruby (پایه‌ی DSL و Middleware)
# block — ناشناس، با yield:
def with_logging
  puts "→ قبل"
  result = yield                # اجرای block
  puts "← بعد: #{result}"
  result
end
with_logging { "کار اصلی" }

# block با پارامتر:
def twice
  yield 1
  yield 2
end
twice { |i| puts "شمارش: #{i}" }

# &block — گرفتن block به‌عنوان شیء:
def call_it(&blk)
  blk.call("arg")               # blk یک Proc است
end
puts call_it { |x| "got #{x}" }

# Proc (آزاد) و lambda (سخت‌گیر):
square = ->(x) { x * x }         # lambda
p1 = proc { |x| x ? x * 2 : 0 }
puts square.call(5), p1.call(3)
puts [1, 2, 3].map { |n| n * 10 }.inspect     # block در متد — رایج‌ترین الگو
