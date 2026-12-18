<?php

declare(strict_types=1);

/**
 * مینی‌پروژه‌ی MVP و MVVM — یک اپ تسک‌لیست CLI در دو نسخه:
 *
 *   بخش ۱ (MVP):  Presenter بعد از هر تغییر، صریحاً View منفعل را به‌روز می‌کند.
 *   بخش ۲ (MVVM): ViewModel فقط رویداد انتشار می‌دهد؛ View مقید (Bound)
 *                 خودش را به‌روز می‌کند — بدون Presenter.
 *
 * هر دو بخش روی همان دامنه‌ی «مدیریت تسک» اجرا می‌شوند تا تفاوت
 * سبک به‌روزرسانی را ملموس ببینید.
 */

require_once __DIR__ . '/MVP/Task.php';
require_once __DIR__ . '/MVP/TaskList.php';
require_once __DIR__ . '/MVP/TaskListView.php';
require_once __DIR__ . '/MVP/TaskListPresenter.php';
require_once __DIR__ . '/MVVM/Observable.php';
require_once __DIR__ . '/MVVM/TaskViewModel.php';
require_once __DIR__ . '/MVVM/BoundTextView.php';

echo '══════════════════════════════════════════════════════' . PHP_EOL;
echo ' بخش ۱: MVP — تسک‌لیست با Presenter و View منفعل' . PHP_EOL;
echo '══════════════════════════════════════════════════════' . PHP_EOL . PHP_EOL;

// Presenter صاحب صحنه است: هم Model را می‌چرخاند هم View را (صریحاً) به‌روز می‌کند
$presenter = new TaskListPresenter(new TaskList(), new TaskListView());

$presenter->addTask('بازبینی PR تیم بک‌اند');
$presenter->addTask('نوشتن مستندات API سفارش');
$presenter->addTask('رفع باگ پرداخت');
$presenter->addTask('جلسه‌ی برنامه‌ریزی اسپرینت');
$presenter->toggleTask(1); // بازبینی PR انجام شد
$presenter->removeTask(3); // باگ پرداخت واگذار شد به تیم دیگر

echo 'توجه کنید: بعد از هر عمل، خودِ Presenter بود که متد رندرِ View را صدا زد.' . PHP_EOL . PHP_EOL;

echo '══════════════════════════════════════════════════════' . PHP_EOL;
echo ' بخش ۲: MVVM — تسک‌لیست با ViewModel و View مقید' . PHP_EOL;
echo '══════════════════════════════════════════════════════' . PHP_EOL . PHP_EOL;

$viewModel = new TaskViewModel();

// View در سازنده خودش را به ViewModel مقید می‌کند (شبیه‌سازی Data Binding)
new BoundTextView($viewModel);

$viewModel->addTask('بازبینی PR تیم بک‌اند');
$viewModel->addTask('نوشتن مستندات API سفارش');
$viewModel->addTask('رفع باگ پرداخت');
$viewModel->toggleTask(1); // بازبینی PR انجام شد
$viewModel->setFilter('pending'); // فقط تسک‌های باز
$viewModel->setFilter('all');     // برگشت به همه

echo 'توجه کنید: هیچ کلاسی متد رندرِ View را صریحاً صدا نزد —' . PHP_EOL;
echo 'View خودش مشترکِ رویدادِ «state تغییر کرد» بود و هر بار خودش را به‌روز کرد.' . PHP_EOL . PHP_EOL;

echo '✅ پایان — همان دامنه، دو سبک هماهنگی.' . PHP_EOL;
