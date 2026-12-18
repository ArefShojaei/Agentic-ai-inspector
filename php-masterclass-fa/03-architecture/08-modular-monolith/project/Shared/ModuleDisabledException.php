<?php

declare(strict_types=1);

namespace Modular\Shared;

/**
 * خطای «ماژولِ صاحبِ این قرارداد غیرفعال است» — مرزِ روشن به‌جای Fatal.
 */
final class ModuleDisabledException extends \RuntimeException
{
}
