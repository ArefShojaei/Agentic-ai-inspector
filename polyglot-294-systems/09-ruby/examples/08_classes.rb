# درس ۸: کلاس — attr_accessor، initialize، self
class Article
  attr_accessor :title           # reader + writer خودکار
  attr_reader :views             # فقط خواندنی

  def initialize(title)         # constructor
    @title = title              # @ = instance variable
    @views = 0
  end

  def read
    @views += 1
    self                        # بر گرداندن self برای زنجیره
  end

  def summary
    "«#{@title}» — #{@views} بازدید"
  end

  def self.compare(a, b)        # متد کلاس
    b.views <=> a.views          # spaceship
  end

  def to_s                      # نمایش رشته‌ای
    summary
  end
end

a1 = Article.new("Ruby").read.read
a2 = Article.new("Rails").read
puts a1, a2
puts Article.compare(a1, a2) == 1 ? "a1 پربازدیدتر" : "a2"
puts a1.is_a?(Article)
# puts a1.views = 5  ← خطا: views فقط reader دارد (encapsulation)
