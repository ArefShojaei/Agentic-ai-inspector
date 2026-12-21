<?php

// Base layout: shared HTML shell for every page
// لایه پایه: پوسته مشترک HTML برای همه صفحات

?>
<!doctype html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title ?? 'فروشگاه نمونه') ?></title>
    <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>
<header>
    <a class="brand" href="/">فروشگاه نمونه</a>
    <nav>
        <a href="/">خانه</a>
        <a href="/products">محصولات</a>
    </nav>
</header>
<main>
    <?= $content ?>
</main>
<footer>پروژه نمونه فصل ۶ — فولدربندی پروژه</footer>
</body>
</html>
