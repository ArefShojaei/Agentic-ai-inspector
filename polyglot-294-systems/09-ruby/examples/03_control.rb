# درس ۳: شرط/حلقه — با modifierهای روبی
age = 20
if age >= 18
  puts "بزرگسال"
elsif age >= 13
  puts "نوجوان"
else
  puts "کودک"
end

puts "بزرگسال!" if age >= 18           # modifier — روبی‌وار!
puts "نوجوان" unless age >= 20

# unless/until:
puts "بدون توکن" if nil
puts "شمارش:" 
3.times { |i| print i, " " }
puts
(1..5).each { |i| print i, " " }
puts
1.step(10, 3) { |i| print i, " " }
puts

# while + until:
n = 3
n -= 1 while n > 0
puts "n=#{n}"

# case/when:
role = "editor"
message = case role
  when "admin"  then "همه مجوزها"
  when "editor" then "مقاله‌ها"
  else "فقط خواندن"
end
puts message
