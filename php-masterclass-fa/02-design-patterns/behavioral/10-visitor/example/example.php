<?php

declare(strict_types=1);

/**
 * دموی مینیمال الگوی بازدیدکننده (Visitor)
 * افزودن عملیات جدید به شکل‌ها، بدون دست‌زدن به خود کلاس‌های شکل.
 * اجرا: php example/example.php
 */

/** بازیگران ساختار — فقط یک متد پذیرش دارند */
interface Shape
{
    public function accept(ShapeVisitor $visitor): void;
}

final class Circle implements Shape
{
    public function __construct(public readonly float $radius)
    {
    }

    public function accept(ShapeVisitor $visitor): void
    {
        $visitor->visitCircle($this); // «من دایره‌ام؛ خودت بگو با من چه کار کنی»
    }
}

final class Square implements Shape
{
    public function __construct(public readonly float $side)
    {
    }

    public function accept(ShapeVisitor $visitor): void
    {
        $visitor->visitSquare($this);
    }
}

/** بازدیدکننده: عملیاتی که روی همه‌ی انواعِ ساختار می‌تواند انجام دهد */
interface ShapeVisitor
{
    public function visitCircle(Circle $circle): void;
    public function visitSquare(Square $square): void;
}

/** عملیات ۱: محاسبه‌ی مساحت */
final class AreaCalculatorVisitor implements ShapeVisitor
{
    public float $total = 0.0;

    public function visitCircle(Circle $circle): void
    {
        $this->total += 3.14 * $circle->radius ** 2;
    }

    public function visitSquare(Square $square): void
    {
        $this->total += $square->side ** 2;
    }
}

/** عملیات ۲: شرح فارسی شکل‌ها */
final class DescriptionVisitor implements ShapeVisitor
{
    public function visitCircle(Circle $circle): void
    {
        echo 'دایره با شعاع ', $circle->radius, PHP_EOL;
    }

    public function visitSquare(Square $square): void
    {
        echo 'مربع با ضلع ', $square->side, PHP_EOL;
    }
}

// ----------------- اجرا -----------------

/** @var Shape[] */
$shapes = [new Circle(2), new Square(3), new Circle(1)];

// عملیات جدید، بدون ویرایش Circle/Square:
$area = new AreaCalculatorVisitor();
foreach ($shapes as $shape) {
    $shape->accept($area);
}
echo 'مجموع مساحت‌ها: ', $area->total, PHP_EOL;

$description = new DescriptionVisitor();
foreach ($shapes as $shape) {
    $shape->accept($description);
}
