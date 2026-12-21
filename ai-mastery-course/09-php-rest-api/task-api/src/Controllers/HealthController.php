<?php

// HealthController: liveness probe for uptime monitoring.
// کنترلر سلامت: نشانگر زنده‌بودن سرویس برای مانیتورینگ.

declare(strict_types=1);

namespace Api\Controllers;

use Api\Core\Request;
use Api\Core\Response;

final class HealthController
{
    public function index(Request $request): Response
    {
        // Simple status payload: any 200 means "I am alive"
        // بدنه ساده: هر پاسخ 200 یعنی «زنده‌ام»
        return Response::ok([
            'status' => 'ok',
            'time' => date('c'),
            'version' => '1.0.0',
        ]);
    }
}
