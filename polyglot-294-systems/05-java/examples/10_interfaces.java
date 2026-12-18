// درس ۱۰: Interface، Polymorphism و default methods
// اجرا: java examples/10_interfaces.java
//
// Interface = قرارداد: کلاس باید این متدها را پیاده کند.
// یک کلاس فقط یک پدر دارد اما می‌تواند چند interface را implements کند.

public class Interfaces {

    // ---- قرارداد پرداخت ----
    interface PaymentGateway {
        String pay(double amount);               // متد abstract (بدنه ندارد)

        // default method: پیاده‌سازی پیش‌فرض (Java 8+)
        default String refund(double amount) {
            return "بازگشت " + amount + " از درگاه عمومی";
        }
    }

    // ---- قرارداد گزارش‌گیری ----
    interface Reportable {
        String report();
    }

    // ---- پیاده‌سازی دو قرارداد هم‌زمان ----
    static class ZarinPalGateway implements PaymentGateway, Reportable {
        @Override public String pay(double amount) { return "پرداخت " + amount + " با زرین‌پال"; }
        @Override public String report() { return "گزارش تراکنش زرین‌پال"; }
    }

    static class StripeGateway implements PaymentGateway {
        @Override public String pay(double amount) { return "Paid " + amount + " via Stripe"; }
        @Override public String refund(double amount) {   // بازنویسی default
            return "Refund " + amount + " via Stripe API";
        }
    }

    // ---- Interface به‌عنوان نوع پارامتر → Polymorphism کامل ----
    static class Checkout {
        private final PaymentGateway gateway;
        Checkout(PaymentGateway gateway) { this.gateway = gateway; }   // تزریق وابستگی!
        String checkout(double amount) { return gateway.pay(amount); }
    }

    public static void main(String[] args) {
        Checkout c1 = new Checkout(new ZarinPalGateway());
        Checkout c2 = new Checkout(new StripeGateway());
        System.out.println(c1.checkout(250000));       // با زرین‌پال
        System.out.println(c2.checkout(19.99));        // با Stripe
        System.out.println(c2.checkout(0));            // نمایش refund در ادامه

        PaymentGateway[] gateways = { new ZarinPalGateway(), new StripeGateway() };
        for (PaymentGateway g : gateways) {
            System.out.println("  " + g.pay(100) + " / " + g.refund(50));
        }

        // گزارش: فقط کلاسی که Reportable دارد
        ZarinPalGateway zp = new ZarinPalGateway();
        System.out.println(zp.report());

        // Anonymous class: پیاده‌سازی درجا بدون نام کلاس (پایه‌ی event handlerها)
        PaymentGateway fake = new PaymentGateway() {
            @Override public String pay(double amount) { return "درگاه آزمایشی: " + amount; }
        };
        System.out.println(fake.pay(500));
    }
}
