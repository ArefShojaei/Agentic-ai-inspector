<?php

declare(strict_types=1);

require_once __DIR__ . '/Codec.php';

/**
 * فایل ویدئویی ورودی — نام، پسوند و کدکِ مبدأ را از اسم فایل درمی‌آورد.
 */
final class VideoFile
{
    public readonly string $basename;
    public readonly string $extension;
    public readonly Codec $sourceCodec;

    public function __construct(string $filename)
    {
        $this->basename = pathinfo($filename, PATHINFO_FILENAME);
        $this->extension = strtolower((string) pathinfo($filename, PATHINFO_EXTENSION));
        $this->sourceCodec = Codec::fromExtension($this->extension);
    }
}
