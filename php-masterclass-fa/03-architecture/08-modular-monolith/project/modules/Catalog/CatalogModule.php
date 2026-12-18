<?php

declare(strict_types=1);

namespace Modular\Modules\Catalog;

use Modular\Modules\Catalog\Api\CatalogApi;
use Modular\Shared\Module;
use Modular\Shared\ModuleRegistry;

/**
 * ماژول کاتالوگ — کتاب‌ها و قیمت‌ها؛ صاحب مرز «چه کتابی، چند پول».
 */
final class CatalogModule implements Module
{
    public function name(): string
    {
        return 'catalog';
    }

    public function boot(ModuleRegistry $registry): void
    {
        $service = new CatalogService(new BookRepository());

        // تنها درگاه رسمی این ماژول برای بقیه
        $registry->expose(CatalogApi::class, $service);
    }
}
