// Ch05Oop.java — encapsulation، وراثت، polymorphism، interface با default/static/private
// javac Ch05Oop.java && java Ch05Oop
public class Ch05Oop {

    // ── encapsulation: فیلد private + دسترسی کنترل‌شده ──
    static class Account {
        private final String owner;   // final: یک‌بار انتصاب
        private long balance;         // واحد: ریال

        Account(String owner, long opening) {
            this.owner = owner;
            this.balance = opening;
        }
        public void deposit(long amount) {
            if (amount <= 0) throw new IllegalArgumentException("مبلغ نامعتبر");
            balance += amount;                    // اعتبارسنجی در تنها نقطه‌ی تغییر
        }
        public boolean withdraw(long amount) {
            if (amount > balance) return false;   // state باید درون متد مدیریت شود
            balance -= amount;
            return true;
        }
        public long getBalance() { return balance; }
        public String getOwner()   { return owner; }
    }

    // ── وراثت + override + polymorphism ──
    static class Animal {
        protected String name;
        Animal(String name) { this.name = name; }
        public String sound() { return "..."; }
        public String intro() { return name + " می‌گوید: " + sound(); }
    }
    static class Dog extends Animal {
        Dog(String name) { super(name); }          // constructor والد اول اجرا می‌شود
        @Override public String sound() { return "هاپ هاپ"; }
    }
    static class Cat extends Animal {
        Cat(String name) { super(name); }
        @Override public String sound() { return "میو"; }
    }

    // ── interface: default و static و private method ──
    interface Payment {
        void pay(long amount);
        default String currency() { return "IRR"; }          // پیاده‌سازی پیش‌فرض
        static Payment noop() { return amount -> { }; }    // static factory
        private void log(long amount) {                      // helper مشترک (Java 9+)
            System.out.println("  [payment] " + amount + " " + currency());
        }
        default void payAndLog(long amount) { log(amount); pay(amount); }
    }
    static class CardPayment implements Payment {
        @Override public void pay(long amount) { System.out.println("پرداخت کارتی: " + amount); }
    }

    public static void main(String[] args) {
        // encapsulation در عمل
        var acc = new Account("علی", 500_000);
        acc.deposit(250_000);
        System.out.println("موجودی: " + acc.getBalance());
        System.out.println("برداشت بیش از موجودی: " + acc.withdraw(2_000_000));

        // polymorphism: نوع static تعیین «چه چیزی مجاز»، نوع dynamic «چه چیزی اجرا»
        Animal[] zoo = { new Dog("راکی"), new Cat("پیشی"), new Animal("?" )};
        for (Animal a : zoo) System.out.println(a.intro());

        // instanceof با pattern (Java 16+)
        for (Animal a : zoo) {
            if (a instanceof Dog d) System.out.println("سگ پیدا شد: " + d.name);
        }

        // interface با default/static/private
        Payment p = new CardPayment();
        p.payAndLog(99_000);
        System.out.println("واحد: " + p.currency());

        // object های جاوا: هر کلاس از Object ارث می‌برد
        System.out.println("toString پیش‌فرض: " + p);
        System.out.println("hashCode: " + p.hashCode());
        System.out.println("کلاس: " + p.getClass().getSimpleName());
    }
}
