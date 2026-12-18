<?php

declare(strict_types=1);

/**
 * دموی مینیمال الگوی وضعیت (State)
 * رفتار شیء بسته به وضعیتش عوض می‌شود — اینجا با enum و match.
 * اجرا: php example/example.php
 */

/** وضعیت سند: پیش‌نویس → در بازبینی → منتشرشده */
enum DocumentStatus: string
{
    case Draft = 'draft';
    case InReview = 'in_review';
    case Published = 'published';

    /** انتقال‌های مجاز از هر وضعیت */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Draft     => [self::InReview, self::Published],
            self::InReview  => [self::Published, self::Draft],
            self::Published => [], // منتشرشده دیگر تغییر نمی‌کند
        };
    }

    /** آیا می‌توان از این وضعیت به وضعیت مقصد رفت؟ */
    public function canTransitionTo(self $target): bool
    {
        return in_array($target, $this->allowedTransitions(), true);
    }

    public function label(): string
    {
        return match ($this) {
            self::Draft     => 'پیش‌نویس',
            self::InReview  => 'در بازبینی',
            self::Published => 'منتشرشده',
        };
    }
}

/** سند: رفتارش به وضعیت فعلی وابسته است */
final class Document
{
    public function __construct(
        private DocumentStatus $status = DocumentStatus::Draft,
    ) {
    }

    public function status(): DocumentStatus
    {
        return $this->status;
    }

    /** تغییر وضعیت فقط از مسیرهای مجاز */
    public function transitionTo(DocumentStatus $target): void
    {
        if (!$this->status->canTransitionTo($target)) {
            throw new InvalidArgumentException(sprintf(
                'انتقال غیرمجاز: از «%s» نمی‌توان به «%s» رفت.',
                $this->status->label(),
                $target->label(),
            ));
        }

        $this->status = $target;
    }
}

// ----------------- اجرا -----------------

$doc = new Document();
echo 'وضعیت اولیه: ', $doc->status()->label(), PHP_EOL;

$doc->transitionTo(DocumentStatus::InReview);
echo 'بعد از ارسال برای بازبینی: ', $doc->status()->label(), PHP_EOL;

$doc->transitionTo(DocumentStatus::Published);
echo 'بعد از تأیید: ', $doc->status()->label(), PHP_EOL;

// انتقال غیرمجاز → خطا
try {
    $doc->transitionTo(DocumentStatus::Draft);
} catch (InvalidArgumentException $e) {
    echo 'خطا: ', $e->getMessage(), PHP_EOL;
}
