<?php

declare(strict_types=1);

/**
 * دموی مینیمال الگوی میانجی (Mediator)
 * سه کاربر چت‌روم که فقط از طریق میانجی حرف می‌زنند، نه مستقیم.
 * اجرا: php example/example.php
 */

/** قرارداد میانجی */
interface ChatMediator
{
    public function send(string $message, string $from): void;
    public function broadcast(string $message): void;
}

/** قرارداد همکار (Colleague) — فقط با میانجی حرف می‌زند */
interface Chatter
{
    public function receive(string $message): void;
    public function getName(): string;
}

/** چت‌روم = میانجی */
final class ChatRoom implements ChatMediator
{
    /** @var array<string, Chatter> نام => کاربر */
    private array $users = [];

    public function join(Chatter $user): void
    {
        $this->users[$user->getName()] = $user;
    }

    public function send(string $message, string $from): void
    {
        // میانجی پیام را به همه به‌جز فرستنده می‌رساند
        foreach ($this->users as $name => $user) {
            if ($name !== $from) {
                $user->receive("{$from}: {$message}");
            }
        }
    }

    public function broadcast(string $message): void
    {
        foreach ($this->users as $user) {
            $user->receive("اعلان سیستم: {$message}");
        }
    }
}

/** کاربر چت = همکار */
final class ChatUser implements Chatter
{
    public function __construct(private readonly ChatMediator $room, private readonly string $name)
    {
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function say(string $message): void
    {
        // توجه: کاربر هیچ اشاره‌ای به بقیه‌ی کاربران ندارد — فقط به میانجی
        $this->room->send($message, $this->name);
    }

    public function receive(string $message): void
    {
        echo "  [{$this->name}] دریافت: {$message}", PHP_EOL;
    }
}

// ----------------- اجرا -----------------

$room = new ChatRoom();

$sara = new ChatUser($room, 'سارا');
$ali = new ChatUser($room, 'علی');
$reza = new ChatUser($room, 'رضا');

$room->join($sara);
$room->join($ali);
$room->join($reza);

echo 'سارا پیام می‌دهد:', PHP_EOL;
$sara->say('سلام به همگی!');

echo 'اعلان سیستمی به همه:', PHP_EOL;
$room->broadcast('چت‌روم ساعت ۲۲ بسته می‌شود.');
