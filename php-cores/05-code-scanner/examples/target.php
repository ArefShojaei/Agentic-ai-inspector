<?php

// فایل هدف اسکن — عمداً پر از مشکلات ساختاری/امنیتی؛ اجرا نمی‌شود.

function find_users_by_filters($conn, $table, $where, $order, $limit)
{
    // امضای ۵ پارامتری → توصیه DTO
    $sql = 'SELECT * FROM ' . $table . ' WHERE ' . $where;
    $rows = $conn->query($sql);

    return $rows;   // بدون return type
}

function render_page()
{
    $id = $_GET['id'];                 // superglobal مستقیم

    if ($id === 'debug') {
        eval('var_dump(get_defined_vars());');   // RCE
    }

    global $config;                    // وضعیت پنهانی

    return 'page';                     // بدون return type
}

class LegacyReport
{
    public function build($from, $to, $format, $scale, $titles, $footer)
    {
        $x = 1;                         // ۶ پارامتر + متد بلند (شروع عمداً طولانی)
        $x++;
        $x++;
        $x++;
        $x++;
        $x++;
        $x++;
        $x++;
        $x++;
        $x++;
        $x++;
        $x++;
        $x++;
        $x++;
        $x++;
        $x++;
        $x++;
        $x++;
        $x++;
        $x++;
        $x++;
        $x++;
        $x++;
        $x++;
        $x++;
        $x++;
        $x++;
        $x++;
        $x++;
        $x++;
        $x++;
        $x++;
        $x++;
        $x++;
        $x++;
        $x++;
        $x++;
        $x++;
        $x++;
        $x++;
        $x++;
        $x++;
        $x++;
        $x++;
        $x++;
        $x++;
        $x++;
        return $x;
    }

    public function ping(): string      // ✔ مثال سالم: امضای تایپ‌دار
    {
        return 'pong';
    }
}

// حلقه زیر فقط برای این است که پیدا نشود — کامنت ایمن است چون tokenizer رشته را از کد جدا می‌کند
// eval('x') داخل کامنت → scanner نباید آن را گزارش کند
