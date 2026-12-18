<?php

declare(strict_types=1);

/**
 * قرارداد «شِمای ظاهری» برای هر ویجت UI — رشته‌ی بازگشتی HTML است
 */
interface UiComponent
{
    public function render(): string;
}

/** دکمه — عضوی از خانواده‌ی UI Kit */
interface Button extends UiComponent
{
}

/** هشدار — عضوی از خانواده‌ی UI Kit */
interface Alert extends UiComponent
{
}

/** کارت — عضوی از خانواده‌ی UI Kit */
interface Card extends UiComponent
{
}
