<?php

declare(strict_types=1);

/**
 * دموی مینیمال الگوی Abstract Factory (کارخانه‌ی انتزاعی)
 * اجرا: php example/abstract_factory.php
 */

// ---- خانواده‌ی محصولات: دکمه و ورودی ----
interface Button
{
    public function render(): string;
}

interface Input
{
    public function render(): string;
}

// ---- خانواده‌ی ویندوز ----
final class WindowsButton implements Button
{
    public function render(): string
    {
        return '[ دکمه‌ی تخت ویندوزی ]';
    }
}

final class WindowsInput implements Input
{
    public function render(): string
    {
        return '[ ورودی با حاشیه‌ی ویندوزی ]';
    }
}

// ---- خانواده‌ی مک ----
final class MacButton implements Button
{
    public function render(): string
    {
        return '( دکمه‌ی گردِ مکی )';
    }
}

final class MacInput implements Input
{
    public function render(): string
    {
        return '( ورودی بدون حاشیه‌ی مکی )';
    }
}

// ---- کارخانه‌ی انتزاعی: یک «قرارداد خانواده‌سازی» ----
interface UiFactory
{
    public function createButton(): Button;

    public function createInput(): Input;
}

final class WindowsFactory implements UiFactory
{
    public function createButton(): Button
    {
        return new WindowsButton();
    }

    public function createInput(): Input
    {
        return new WindowsInput();
    }
}

final class MacFactory implements UiFactory
{
    public function createButton(): Button
    {
        return new MacButton();
    }

    public function createInput(): Input
    {
        return new MacInput();
    }
}

// ---- کد مشتری: فقط کارخانه‌ی انتزاعی را می‌شناسد ----
function renderForm(UiFactory $factory): string
{
    // هیچ‌وقت دکمه‌ی مک را با ورودیِ ویندوزی ترکیب نمی‌کنیم — چون هر دو از یک کارخانه می‌آیند
    return $factory->createButton()->render() . ' + ' . $factory->createInput()->render();
}

echo 'ویندوز: ', renderForm(new WindowsFactory()), PHP_EOL;
echo 'مک    : ', renderForm(new MacFactory()), PHP_EOL;
