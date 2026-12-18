# درس ۱۰: mixin قدرتمند — Enumerable از هر کلاس با فقط `<=>`:
class Article
  include Comparable
  attr_reader :views
  def initialize(title, views)
    @title, @views = title, views
  end
  attr_reader :title
  def <=>(other)
    @views <=> other.views
  end
end

arts = [Article.new("A", 10), Article.new("B", 30), Article.new("C", 20)]
puts arts.max.title                    # Comparable → max/min/sort رایگان!
puts arts.sort.map(&:title).inspect    # &:symbol → به‌عنوان block

# Enumerable با each:
class Articles
  include Enumerable
  def initialize(*items); @items = items; end
  def each(&blk); @items.each(&blk); end
end

list = Articles.new("a", "b", "c")
puts list.map(&:upcase).inspect        # map/select/reduce همه رایگان شدند!
puts list.select { |s| s == "b" }.inspect
