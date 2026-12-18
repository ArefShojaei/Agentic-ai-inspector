<?php

declare(strict_types=1);

/**
 * برج مراقبت (میانجی) — تنها بانی باند فرودگاه است.
 * اگر باند اشغال باشد، درخواست را در صف نگه می‌دارد و بعداً آزاد می‌کند.
 */
final class ControlTower implements TowerMediator
{
    private ?Airplane $runwayOccupiedBy = null;

    /** @var Airplane[] درخواست‌های در انتظار */
    private array $waitingQueue = [];

    public function requestTakeoff(Airplane $plane): void
    {
        if ($this->runwayOccupiedBy !== null) {
            echo "  برج: باند اشغال است (پرواز {$this->runwayOccupiedBy->flightNo})؛ "
                . "پرواز {$plane->flightNo} در صف نشست.", PHP_EOL;
            $this->waitingQueue[] = $plane;

            return;
        }

        $this->occupy($plane, 'مجاز به برخاست');
    }

    public function requestLanding(Airplane $plane): void
    {
        if ($this->runwayOccupiedBy !== null) {
            echo "  برج: باند اشغال است (پرواز {$this->runwayOccupiedBy->flightNo})؛ "
                . "پرواز {$plane->flightNo} در صف نشست.", PHP_EOL;
            $this->waitingQueue[] = $plane;

            return;
        }

        $this->occupy($plane, 'مجاز به فرود');
    }

    /** آزادسازی باند — فقط همین‌جای وسط منطق زنجیره‌ی صف جریان دارد */
    public function runwayCleared(): void
    {
        $this->runwayOccupiedBy = null;
        echo '  برج: باند آزاد شد.', PHP_EOL;

        if ($next = array_shift($this->waitingQueue)) {
            $this->occupy($next, 'نوبت شماست؛ مجاز به حرکت');
        }
    }

    private function occupy(Airplane $plane, string $message): void
    {
        $this->runwayOccupiedBy = $plane;
        $plane->notify($message);
    }
}
