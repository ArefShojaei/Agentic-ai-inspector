<?php

declare(strict_types=1);

/** کنترلر صفحه‌ی اصلی */
final class HomeController
{
    public function index(): Response
    {
        return new Response('صفحه‌ی اصلی فروشگاه — خوش آمدید!');
    }

    public function about(): Response
    {
        return new Response('درباره‌ی ما — این یک مینی‌فریم‌ورک آموزشی است.');
    }
}
