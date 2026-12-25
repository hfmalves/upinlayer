<?php

namespace Modules\Catalog\Database\Seeds;

/** Draws a small PNG without any image extension: a coloured square inside a light frame. */
final class SamplePhoto
{
    private const SIZE = 400;
    private const FRAME = 60;

    public static function png(int $red, int $green, int $blue): string
    {
        $light = "\xF2\xF2\xF2";
        $inside = self::SIZE - 2 * self::FRAME;
        $empty = "\0" . str_repeat($light, self::SIZE);
        $side = str_repeat($light, self::FRAME);
        $middle = "\0" . $side . str_repeat(chr($red) . chr($green) . chr($blue), $inside) . $side;
        $pixels = str_repeat($empty, self::FRAME) . str_repeat($middle, $inside) . str_repeat($empty, self::FRAME);

        return "\x89PNG\r\n\x1a\n"
            . self::chunk('IHDR', pack('NNCCCCC', self::SIZE, self::SIZE, 8, 2, 0, 0, 0))
            . self::chunk('IDAT', gzcompress($pixels))
            . self::chunk('IEND', '');
    }

    private static function chunk(string $type, string $data): string
    {
        return pack('N', strlen($data)) . $type . $data . pack('N', crc32($type . $data));
    }
}
