<?php

/**
 * مهاجرت ۰۰۳ — جداول فروشگاه و زیرساخت:
 * products, inventory, cart_items, coupons, orders, order_items,
 * payments, wallet_transactions, invoices, telegram_links
 */

declare(strict_types=1);

use App\Database\Migration;
use App\Database\Schema;
use App\Database\Blueprint;

return Migration::define(
    '003_create_commerce_tables',
    function (Schema $schema): void {
        // محصولات
        $schema->create('products', function (Blueprint $t): void {
            $t->id();
            $t->string('title');
            $t->string('slug')->unique();
            $t->text('description');
            $t->integer('price'); // قیمت به ریال (عدد صحیح؛ پول اعشار ندارد!)
            $t->foreignId('category_id');
            $t->timestamps();
            $t->integer('deleted_at')->nullable();
        });

        // موجودی (ستون reserved برای رزرو سبد)
        $schema->create('inventory', function (Blueprint $t): void {
            $t->foreignId('product_id');
            $t->integer('quantity')->default(0);
            $t->integer('reserved')->default(0);
        });

        // آیتم‌های سبد خرید
        $schema->create('cart_items', function (Blueprint $t): void {
            $t->id();
            $t->string('cart_id', 64);
            $t->foreignId('product_id');
            $t->integer('quantity');
            $t->timestamps();
        });

        // کدهای تخفیف
        $schema->create('coupons', function (Blueprint $t): void {
            $t->id();
            $t->string('code')->unique();
            $t->string('type'); // percent | fixed
            $t->integer('value');
            $t->integer('max_discount')->nullable();
            $t->integer('min_amount')->default(0);
            $t->integer('usage_limit')->default(100);
            $t->integer('used_count')->default(0);
            $t->timestamps();
        });

        // سفارش‌ها
        $schema->create('orders', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('user_id');
            $t->integer('subtotal');
            $t->integer('discount')->default(0);
            $t->integer('total');
            $t->string('status')->default('pending');
            $t->timestamps();
        });

        // آیتم‌های سفارش — snapshot قیمت
        $schema->create('order_items', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('order_id');
            $t->foreignId('product_id');
            $t->string('title');
            $t->integer('quantity');
            $t->integer('unit_price');
            $t->timestamps();
        });

        // تراکنش‌های درگاه
        $schema->create('payments', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('order_id');
            $t->integer('amount');
            $t->string('gateway');
            $t->string('authority', 128);
            $t->string('status');
            $t->timestamps();
        });

        // گردش کیف پول (Ledger)
        $schema->create('wallet_transactions', function (Blueprint $t): void {
            $t->id();
            $t->foreignId('user_id');
            $t->string('type'); // credit | debit
            $t->integer('amount');
            $t->string('ref_type');
            $t->foreignId('ref_id');
            $t->text('description');
            $t->timestamps();
        });

        // فاکتورها
        $schema->create('invoices', function (Blueprint $t): void {
            $t->id();
            $t->string('number', 20)->unique();
            $t->foreignId('order_id');
            $t->foreignId('user_id');
            $t->integer('total');
            $t->string('issued_at');
            $t->timestamps();
        });

        // اتصال کاربران به چت تلگرام (برای کانال اعلان تلگرام)
        $schema->create('telegram_links', function (Blueprint $t): void {
            $t->foreignId('user_id');
            $t->integer('chat_id');
            $t->timestamps();
        });
    },
    function (Schema $schema): void {
        foreach (['telegram_links', 'invoices', 'wallet_transactions', 'payments', 'order_items', 'orders', 'coupons', 'cart_items', 'inventory', 'products'] as $table) {
            $schema->dropIfExists($table);
        }
    }
);
