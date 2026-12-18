<?php

declare(strict_types=1);

/**
 * دموی مینیمال الگوی Builder (سازنده)
 * اجرا: php example/builder.php
 */

/** محصول نهایی: پیام ایمیلی آماده‌ی ارسال */
final class Email
{
    public function __construct(
        public readonly string $to,
        public readonly string $subject,
        public readonly string $body,
        public readonly array $cc = [],
        public readonly array $attachments = [],
    ) {
    }
}

/** Builder: هر متد، یک قسمت را می‌سازد و خودِ شیء را برمی‌گرداند (زنجیره‌ای) */
final class EmailBuilder
{
    private string $to = '';
    private string $subject = '(بدون موضوع)';
    private string $body = '';
    private array $cc = [];
    private array $attachments = [];

    public function to(string $address): self
    {
        $this->to = $address;

        return $this; // بازگشت self یعنی زنجیره‌شدن متدها
    }

    public function subject(string $subject): self
    {
        $this->subject = $subject;

        return $this;
    }

    public function body(string $body): self
    {
        $this->body = $body;

        return $this;
    }

    public function cc(string $address): self
    {
        $this->cc[] = $address;

        return $this;
    }

    public function attach(string $path): self
    {
        $this->attachments[] = $path;

        return $this;
    }

    /** متد build: لحظه‌ی ساختِ واقعی محصول، با اعتبارسنجی */
    public function build(): Email
    {
        if ($this->to === '') {
            throw new RuntimeException('آدرس گیرنده الزامی است');
        }

        return new Email($this->to, $this->subject, $this->body, $this->cc, $this->attachments);
    }
}

// ---- کد مشتری: خوانا، مرحله‌ای، فقط بخش‌های لازم ----
$email = (new EmailBuilder())
    ->to('zahra@example.ir')
    ->subject('صورت‌حساب دی')
    ->body('صورت‌حساب شما پیوست است.')
    ->cc('finance@example.ir')
    ->attach('invoice-42.pdf')
    ->build();

echo 'به: ', $email->to, ' | موضوع: ', $email->subject, ' | پیوست‌ها: ',
    implode('، ', $email->attachments), PHP_EOL;
