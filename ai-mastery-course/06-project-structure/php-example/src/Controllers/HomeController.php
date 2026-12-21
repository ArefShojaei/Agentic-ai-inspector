<?php

// Home page controller
// کنترلر صفحه اصلی

declare(strict_types=1);

namespace App\Controllers;

use App\Core\App;

class HomeController
{
    // Render the home page
    // رندر صفحه اصلی
    public function index(): string
    {
        return App::render('home/index.php', [
            'title' => 'خانه',
        ]);
    }
}
