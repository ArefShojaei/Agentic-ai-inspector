# درس ۶: Array — و Enumerable
nums = [5, 3, 8, 1, 9]
puts nums.length, nums[0], nums[-1], nums.first, nums.last
puts nums[1..2].inspect

nums << 10                        # push
puts nums.sort.inspect, nums.reverse.inspect
puts [1, [2, 3]].flatten.inspect
puts (1..5).to_a.inspect

# هر چیز چندلایه:
users = [
  { name: "سارا", age: 25, role: :editor },
  { name: "علی",  age: 30, role: :admin },
  { name: "رضا",  age: 17, role: :reader },
]
puts users.map { |u| u[:name] }.inspect
puts users.select { |u| u[:age] >= 18 }.map { |u| u[:name] }.inspect
puts users.sum { |u| u[:age] }.fdiv(users.size)       # میانگین
puts users.find { |u| u[:role] == :admin }[:name]
puts users.count { |u| u[:role] == :editor }
puts users.sort_by { |u| -u[:age] }.first(2).map { |u| u[:name] }.inspect
puts users.group_by { |u| u[:role] }.keys.inspect
