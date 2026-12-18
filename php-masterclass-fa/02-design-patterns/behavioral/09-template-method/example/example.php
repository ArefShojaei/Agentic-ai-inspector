<?php

declare(strict_types=1);

/**
 * دموی مینیمال الگوی متد الگو (Template Method)
 * اسکلت الگوریتم (render) در والد final شده؛ جزئیات در فرزند.
 * اجرا: php example/example.php
 */

abstract class PageRenderer
{
    /** متد الگو: ساختار ثابت رندر صفحه — فرزند نمی‌تواند عوضش کند */
    final public function render(): string
    {
        return $this->header() . $this->body() . $this->footer();
    }

    /** مشترک بین همه‌ی فرزندان */
    private function header(): string
    {
        return '== صفحه ==' . PHP_EOL;
    }

    /** جزئیات، متفاوت در هر فرزند */
    abstract protected function body(): string;

    private function footer(): string
    {
        return PHP_EOL . '== پایان ==';
    }
}

final class HomePageRenderer extends PageRenderer
{
    protected function body(): string
    {
        return 'محتوای صفحه‌ی اصلی: خوش آمدید!';
    }
}

final class ContactPageRenderer extends PageRenderer
{
    protected function body(): string
    {
        return 'محتوای صفحه‌ی تماس: ایمیل ما support@example.com';
    }
}

echo (new HomePageRenderer())->render(), PHP_EOL, PHP_EOL;
echo (new ContactPageRenderer())->render(), PHP_EOL;
