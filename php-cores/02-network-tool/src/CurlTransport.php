<?php

declare(strict_types=1);

namespace Cores\Network;

use RuntimeException;

/**
 * پیاده‌سازی واقعی با cURL.
 * فقط این کلاس می‌داند که زیر کاپوت curl_* است؛
 * بقیهٔ سیستم با Transport قرارداد کار می‌کند (Strategy pattern).
 */
final class CurlTransport implements Transport
{
    public function request(string $method, string $url, array $options): array
    {
        $ch = curl_init($url);

        curl_setopt_array($ch, [
            CURLOPT_CUSTOMREQUEST  => strtoupper($method),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => $options['timeout'] ?? 10,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_HTTPHEADER     => $this->formatHeaders($options['headers'] ?? []),
            CURLOPT_SSL_VERIFYPEER => true,                      // هرگز false نکن؛ MITM!
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS      => 3,
        ]);

        if (($options['body'] ?? null) !== null) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, $options['body']);
        }

        $body     = curl_exec($ch);
        $status   = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $error    = curl_error($ch);
        curl_close($ch);

        if ($body === false) {
            // خطای شبکه (DNS، timeout، TLS) — با Exception واضح بگذر
            throw new RuntimeException('cURL failure: ' . $error);
        }

        return [
            'status'  => $status,
            'body'    => (string) $body,
            'headers' => [], // نگه‌داشتن هدرها نیازمند CURLOPT_HEADERFUNCTION است — تمرین تو!
        ];
    }

    /** @param array<string,string> $headers */
    private function formatHeaders(array $headers): array
    {
        $lines = [];
        foreach ($headers as $name => $value) {
            $lines[] = $name . ': ' . $value;
        }

        return $lines;
    }
}
