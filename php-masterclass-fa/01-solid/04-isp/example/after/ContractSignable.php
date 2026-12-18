<?php

declare(strict_types=1);

/** رابط ریز: هر که می‌تواند سند امضا کند */
interface ContractSignable
{
    public function signContract(string $documentTitle): string;
}
