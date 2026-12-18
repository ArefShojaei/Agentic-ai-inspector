# درس ۱۱: Exception hierarchy — ensure/rescue/retry
class AppError < StandardError
  attr_reader :status
  def initialize(msg, status = 500)
    super(msg)
    @status = status
  end
end
class ValidationError < AppError
  def initialize(errors)
    super("اعتبارسنجی ناموفق", 422)
    @errors = errors
  end
  attr_reader :errors
end

def find_article(id)
  raise ValidationError.new(id: ["باید مثبت باشد"]) if id <= 0
  raise AppError.new("مقاله یافت نشد", 404) if id > 100
  { id: id }
end

[5, 0, 150].each do |id|
  begin
    puts find_article(id)
  rescue ValidationError => e
    puts "⛔ #{e.status}: #{e.errors.inspect}"
  rescue AppError => e
    puts "⛔ #{e.status}: #{e.message}"
  ensure
    puts "  → درخواست #{id} تمام شد"
  end
end

# retry:
attempts = 0
begin
  attempts += 1
  raise "شبکه قطع" if attempts < 3
  puts "موفق در تلاش #{attempts}"
rescue
  retry                            # دوباره begin
end
