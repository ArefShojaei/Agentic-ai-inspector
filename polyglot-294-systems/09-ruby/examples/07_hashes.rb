# درس ۷: Hash — دیکشنری با Symbol key
user = { name: "سارا", role: "admin", "email" => "s@x.co" }   # دو syntax
puts user[:name], user["email"]
puts user.fetch(:missing, "پیش‌فرض")

user[:age] = 25                   # افزودن
puts user.keys.inspect, user.values.inspect
user.each { |k, v| puts "#{k} = #{v}" }

# merge + transform:
defaults = { page: 1, per: 10 }
query = { per: 25 }
puts defaults.merge(query).inspect
puts user.transform_keys(&:to_s).inspect

# Hash به‌عنوان آرگومان کلیدواژه‌ای — رایج در DSLها:
def paginate(params)
  params = { page: 1, per: 10 }.merge(params)
  "صفحه #{params[:page]} × #{params[:per]}"
end
puts paginate(per: 50)
