<?php

declare(strict_types=1);

namespace LspAfter;

require_once __DIR__ . '/PaymentGateway.php';

/**
 * زیرقراردادِ روش‌های «قابل استرداد».
 * اینجا و فقط اینجا refund تضمین می‌شود — تضمین از جنس نوع، نه از جنس امید.
 */
interface RefundableGateway extends PaymentGateway
{
    public function refund(string $transactionId, int $amountToman): TransactionResult;
}
