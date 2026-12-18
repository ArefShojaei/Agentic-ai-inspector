# درس ۴: متدها — آرگومان پیش‌فرض، keyword args، تعداد متغیر
def add(a, b)
  a + b                        # آخرین expression برگردانده می‌شود!
end

def greet(name = "مهمان", greeting: "سلام")
  "#{greeting}، #{name}!"
end

def sum(*nums)                  # splat
  nums.sum
end

def options(**opts)             # double splat — hash
  opts.map { |k, v| "#{k}=#{v}" }.join(", ")
end

puts add(2, 3)
puts greet, greet("مینا", greeting: "درود")
puts sum(1, 2, 3, 4)
puts options(page: 1, per: 10)
