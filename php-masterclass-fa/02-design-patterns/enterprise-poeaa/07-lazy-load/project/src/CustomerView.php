<?php

declare(strict_types=1);

/** قرارداد مشترک مشتری — تا Proxy بتواند جای مشتری واقعی بنشیند */
interface CustomerView
{
    public function name(): string;

    public function email(): string;
}
