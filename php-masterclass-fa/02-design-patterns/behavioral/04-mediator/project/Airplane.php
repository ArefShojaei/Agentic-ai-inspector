<?php

declare(strict_types=1);

/** هواپیما (همکار) — با هیچ هواپیمای دیگری مستقیم حرف نمی‌زند */
final class Airplane
{
    public function __construct(
        private readonly TowerMediator $tower,
        public readonly string $flightNo,
    ) {
    }

    public function takeoff(): void
    {
        $this->tower->requestTakeoff($this);
    }

    public function land(): void
    {
        $this->tower->requestLanding($this);
    }

    public function notify(string $message): void
    {
        echo "  پرواز {$this->flightNo}: {$message}", PHP_EOL;
    }
}
