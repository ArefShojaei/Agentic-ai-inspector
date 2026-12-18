<?php

// ❌ چرا بد است: «God-class» مدیریت همه‌چیز — مشتری، سفارش، آدرس، گزارش، تخفیف.
// کلاس از نظر syntax سالم است اما هر اصل شیءگرایی را نقض می‌کند.

const ST_NEW = 'new';
const ST_PAID = 'paid';
const TYPE_A = 1;   // ❌ بد: ثابت‌های پراکنده و بی‌خانمان؛ 1 یعنی چه؟ عادی؟ آنلاین؟
const TYPE_B = 2;

class Manager
{
    // ❌ بد: property های عمومی — هیچ encapsulation ای نیست؛ هر جایی از کد می‌تواند $o->total را دستکاری کند
    public $custs = [];
    public $ords = [];
    public $logs = [];
    public $t = 0;           // ❌ بد: اسمِ یک‌حرفی برای «جمع کل»
    public $flag = false;

    // ❌ بد: نام متد «doStuff» هیچ چیزی درباره‌ی کار نمی‌گوید؛ فعل مشخصی هم ندارد
    public function doStuff($c, $o)
    {
        // ❌ بد: Law of Demeter نقض شده — «قطار» (Train Wreck):
        // سفارش → مشتری → آدرس → شهر؛ با سه نقطه به دوستانِ دوستِ خودمان می‌رسیم
        $city = $o['cust']['addr']['city'];

        // ❌ بد: داده‌ی مشتری و سفارش در آرایه‌های عمومی این کلاس دفن شده — منبع حقیقت مبهم
        $this->custs[$c['id']] = $c;
        $this->ords[] = $o;

        if ($o['type'] == TYPE_A) {
            $this->t += $o['amt'] * 1.1;      // ❌ بد: magic number — 1.1 یعنی مالیات؟ کارمزد؟ حدس بزنید
        } elseif ($o['type'] == TYPE_B) {
            $this->t += $o['amt'] * 1.15;     // ❌ بد: نرخ دوم، همان ابهام
        }
        if ($o['amt'] > 1000000) {
            $this->flag = true;               // ❌ بد: بولی بی‌نام؛ «flag» چه وضعیتی را نگه می‌دارد؟
            $this->t = $this->t - 50000;      // ❌ بد: تخفیفِ خام دفن‌شده در if
        }
        // ❌ بد: سه مسئولیت در یک متد: محاسبه + ثبت state + تولید خروجی HTML
        $this->logs[] = "order to $city: " . $this->t;
        return $this->t;
    }

    // ❌ بد: متد همه‌کاره‌ی دیگری که «هر چیزی» از شیء می‌پرسد و خودش تصمیم می‌گیرد
    public function handle($x, $mode)
    {
        if ($mode == 'csv') {
            return implode(';', $this->logs);
        }
        if ($mode == 'html') {
            return '<ul><li>' . implode('</li><li>', $this->logs) . '</li></ul>';
        }
        // ❌ بد: return null برای حالت ناشناخته — فراخواننده باید null را چک کند یا بترکد
        return null;
    }

    // ❌ بد: تابعِ اتصال به همه‌چیز — رشد این کلاس بی‌سقف است؛ rename و test و merge همه جهنم می‌شوند
    public function processAndReportAndMaybeSend($id, $send)
    {
        $o = $this->ords[$id] ?? null;
        if ($o === null) {
            return 'ERR';                     // ❌ بد: کد خطای رشته‌ای خام (مبحث ۶.۴)
        }
        $out = $this->doStuff($this->custs[$o['cust']['id']], $o);
        if ($send) {
            $out .= ' [sent]';                // ❌ بد: خروجی به‌مثابه رشته‌ی تجمعی
        }
        return $out;
    }
}
