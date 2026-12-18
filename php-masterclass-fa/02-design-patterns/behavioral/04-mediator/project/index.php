<?php

declare(strict_types=1);

/**
 * مینی‌پروژه: چت‌روم + برج مراقبت پرواز — دو سناریوی واقعی الگوی میانجی.
 * در هر دو، همکارها (کاربران/هواپیماها) فقط با میانجی حرف می‌زنند.
 * اجرا: php project/index.php
 */

require_once __DIR__ . '/ChatRoomMediator.php';
require_once __DIR__ . '/ChatUser.php';
require_once __DIR__ . '/ChatRoom.php';
require_once __DIR__ . '/TowerMediator.php';
require_once __DIR__ . '/Airplane.php';
require_once __DIR__ . '/ControlTower.php';

echo '================ صحنه ۱: چت‌روم ================', PHP_EOL, PHP_EOL;

$room = new ChatRoom();

$sara = new ChatUser($room, 'سارا');
$ali = new ChatUser($room, 'علی');
$mina = new ChatUser($room, 'مینا');

$sara->register();
$ali->register();
$mina->register();

echo '-- سارا پیام عمومی می‌دهد (به همه می‌رسد):', PHP_EOL;
$sara->sayPublic('سلام به همگی، کسی گزارش ۳ را دید؟');

echo '-- علی به مینا پیام خصوصی می‌دهد (فقط به مینا می‌رسد):', PHP_EOL;
$ali->sayPrivate('مینا جان، فایل را برات ایمیل کردم.', 'مینا');

echo '-- کاربر بلاک‌شده پیام عمومی می‌دهد (وسطی‌ها تحویل نمی‌دهند):', PHP_EOL;
$room->mute('علی');
$ali->sayPublic('سلام به همه!');
$room->unmute('علی');

echo '-- پیام به کاربرِ ناموجود:', PHP_EOL;
$mina->sayPrivate('سلام!', 'ناشناس');

echo PHP_EOL, '================ صحنه ۲: برج مراقبت پرواز ================', PHP_EOL, PHP_EOL;

$tower = new ControlTower();

$ir442 = new Airplane($tower, 'IR442');
$ep123 = new Airplane($tower, 'EP123');
$qb999 = new Airplane($tower, 'QB999');

echo '-- هر دو هواپیما هم‌زمان درخواست برخاست می‌دهند:', PHP_EOL;
$ir442->takeoff(); // باند آزاد است؛ فوراً مجوز می‌گیرد
$ep123->takeoff(); // باند اشغال است؛ می‌رود صف

echo '-- باند آزاد می‌شود؛ نوبت صف می‌رسد:', PHP_EOL;
$tower->runwayCleared();

echo '-- پرواز سوم هم درخواست فرود می‌دهد و باند دوباره اشغال می‌شود:', PHP_EOL;
$qb999->land();
$ir442->takeoff(); // باید صف شود

echo '-- دو بار پشت‌سرهم باند آزاد می‌شود:', PHP_EOL;
$tower->runwayCleared();
$tower->runwayCleared();
