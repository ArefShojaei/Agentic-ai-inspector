# درس ۹: Module — namespace و mixin
module Security
  ROLE_PERMS = { admin: [:read, :write, :delete], editor: [:read, :write], reader: [:read] }

  def can?(role, action)
    ROLE_PERMS.fetch(role, []).include?(action)
  end

  # نسخه‌ی ماژول-سطح (module function): callable بدون include شدن
  def self.can?(role, action)
    ROLE_PERMS.fetch(role, []).include?(action)
  end
end

class User
  include Security                        # mixin — متدها به‌صورت public instance method می‌آیند
  def initialize(role)
    @role = role
  end
  def write?
    can?(@role, :write)
  end
end

u = User.new(:editor)
puts u.write?, u.can?(:admin, :delete)
puts Security.can?(:admin, :delete)

# namespace:
module App
  module Core
    class Container; end
  end
end
puts App::Core::Container.name
