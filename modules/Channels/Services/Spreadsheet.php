<?php

namespace Modules\Channels\Services;

use XMLReader;
use ZipArchive;

/** Reads CSV and Excel (.xlsx) as a list of items, one per row, with the names of the first row. */
final class Spreadsheet
{
    private const MAX_UNPACKED = 209715200;
    private const MAX_COLUMNS = 200;

    /** Name of a column as it is compared: "Cor do artigo" is "cor_do_artigo". */
    public static function name(string $title): string
    {
        helper('text');
        $name = trim(strtolower(preg_replace('/[^A-Za-z0-9]+/', '_', convert_accented_characters(trim($title))) ?? ''), '_');
        if ($name === '') {
            // Titles in Chinese, for example, have no letters left.
            return trim($title) === '' ? '' : 'c_' . substr(md5(trim($title)), 0, 10);
        }

        return ctype_digit($name[0]) ? 'c_' . $name : $name;
    }

    /** @return list<array<string, string>> */
    public static function read(string $path): array
    {
        $start = (string) file_get_contents($path, false, null, 0, 4);
        $names = null;
        $items = [];
        foreach ($start === "PK\x03\x04" ? self::xlsx($path) : self::csv($path) as $row) {
            if (implode('', $row) === '') {
                continue;
            }
            if ($names === null) {
                $names = array_map(self::name(...), $row);
                continue;
            }
            $item = [];
            foreach ($names as $column => $name) {
                if ($name !== '' && !isset($item[$name])) {
                    $item[$name] = trim($row[$column] ?? '');
                }
            }
            $items[] = $item;
            if (count($items) > Feed::MAX_ITEMS) {
                throw new ChannelException(lang('Channels.too_many', [Feed::MAX_ITEMS]));
            }
        }

        return $items === [] ? throw new ChannelException(lang('Channels.no_rows')) : $items;
    }

    /** CSV with BOM and semicolons, which Excel opens in columns. @param list<array<string, string>> $items */
    public static function write(array $items): string
    {
        $names = [];
        foreach ($items as $item) {
            $names += array_fill_keys(array_keys($item), true);
        }
        $names = array_keys($names);
        $file = fopen('php://temp', 'r+');
        fwrite($file, "\xEF\xBB\xBF");
        fputcsv($file, $names, ';', '"', '');
        foreach ($items as $item) {
            fputcsv($file, array_map(static fn (string $name): string => self::safe((string) ($item[$name] ?? '')), $names), ';', '"', '');
        }
        rewind($file);

        return (string) stream_get_contents($file);
    }

    /** Excel would run a text that starts like a formula. */
    private static function safe(string $value): string
    {
        return $value !== '' && str_contains("=+-@\t\r", $value[0]) && !is_numeric($value) ? "'" . $value : $value;
    }

    /** @return iterable<array<int, string>> */
    private static function csv(string $path): iterable
    {
        $content = (string) file_get_contents($path);
        $content = str_starts_with($content, "\xEF\xBB\xBF") ? substr($content, 3) : $content;
        if (!mb_check_encoding($content, 'UTF-8')) {
            // What Excel saves in Windows when nobody chooses UTF-8.
            $content = mb_convert_encoding($content, 'UTF-8', 'Windows-1252');
        }
        $first = strtok($content, "\r\n") ?: '';
        $separators = [];
        foreach ([';', ',', "\t"] as $separator) {
            $separators[$separator] = substr_count($first, $separator);
        }
        arsort($separators);
        $file = fopen('php://temp', 'r+');
        fwrite($file, $content);
        rewind($file);
        while (($row = fgetcsv($file, null, (string) array_key_first($separators), '"', '')) !== false) {
            yield array_map(strval(...), array_slice($row, 0, self::MAX_COLUMNS));
        }
    }

    /** First sheet of the file. @return iterable<array<int, string>> */
    private static function xlsx(string $path): iterable
    {
        $zip = new ZipArchive();
        if ($zip->open($path, ZipArchive::RDONLY) !== true) {
            throw new ChannelException(lang('Channels.unreadable'));
        }
        $size = 0;
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $size += $zip->statIndex($i)['size'] ?? 0;
        }
        $sheet = self::firstSheet($zip);
        $shared = $zip->locateName('xl/sharedStrings.xml') !== false;
        $dates = self::dates((string) $zip->getFromName('xl/styles.xml'));
        $old = str_contains((string) $zip->getFromName('xl/workbook.xml'), 'date1904="1"');
        $zip->close();
        // A small file can hide a huge one.
        if ($sheet === null || $size > self::MAX_UNPACKED) {
            throw new ChannelException(lang('Channels.unreadable'));
        }
        $texts = $shared ? self::texts($path) : [];
        $reader = self::open($path, $sheet);
        $row = null;
        $column = $next = 0;
        $type = $value = '';
        $style = 0;
        while ($reader->read()) {
            $name = $reader->localName;
            if ($reader->nodeType === XMLReader::ELEMENT) {
                if ($name === 'row') {
                    $row = [];
                    $next = 0;
                } elseif ($name === 'c') {
                    $column = self::column((string) $reader->getAttribute('r')) ?? $next;
                    $next = $column + 1;
                    $type = (string) $reader->getAttribute('t');
                    $style = (int) $reader->getAttribute('s');
                    $value = '';
                } elseif ($name === 'v' || $name === 't') {
                    $value .= $reader->readString();
                }
                if (!$reader->isEmptyElement || !in_array($name, ['row', 'c'], true)) {
                    continue;
                }
            } elseif ($reader->nodeType !== XMLReader::END_ELEMENT) {
                continue;
            }
            if ($name === 'c' && $row !== null && $column < self::MAX_COLUMNS) {
                $row[$column] = match (true) {
                    $type === 's' => $texts[(int) $value] ?? '',
                    $type === 'e' => '',
                    $type === '' || $type === 'n' => self::number($value, isset($dates[$style]), $old),
                    default => $value,
                };
            } elseif ($name === 'row' && $row !== null) {
                yield $row;
                $row = null;
            }
        }
        $reader->close();
    }

    private static function firstSheet(ZipArchive $zip): ?string
    {
        $book = (string) $zip->getFromName('xl/workbook.xml');
        $links = (string) $zip->getFromName('xl/_rels/workbook.xml.rels');
        if (preg_match('/<(?:\w+:)?sheet\s[^>]*?\w+:id="([^"]+)"/', $book, $sheet)
            && preg_match_all('/<Relationship\s[^>]*>/', $links, $all)) {
            foreach ($all[0] as $link) {
                if (str_contains($link, ' Id="' . $sheet[1] . '"') && preg_match('/ Target="([^"]+)"/', $link, $target)) {
                    $name = str_starts_with($target[1], '/') ? substr($target[1], 1) : 'xl/' . $target[1];

                    return $zip->locateName($name) === false ? null : $name;
                }
            }
        }

        return $zip->locateName('xl/worksheets/sheet1.xml') === false ? null : 'xl/worksheets/sheet1.xml';
    }

    /** Cell styles that show a date: in the file, a date is only a number. @return array<int, true> */
    private static function dates(string $styles): array
    {
        $formats = array_fill_keys([...range(14, 17), 22, ...range(27, 31), 36, ...range(50, 58)], true);
        preg_match_all('/<(?:\w+:)?numFmt\s[^>]*>/', $styles, $own);
        foreach ($own[0] as $format) {
            if (preg_match('/numFmtId="(\d+)"/', $format, $id) && preg_match('/formatCode="([^"]*)"/', $format, $code)) {
                // Without colors and fixed texts, only dates have a year or a day.
                $plain = preg_replace('/\[[^\]]*\]|&quot;.*?&quot;|\\\\./', '', $code[1]) ?? '';
                if (preg_match('/[yd]/i', $plain)) {
                    $formats[(int) $id[1]] = true;
                }
            }
        }
        $dates = [];
        if (preg_match('~<(?:\w+:)?cellXfs.*?</(?:\w+:)?cellXfs>~s', $styles, $cells)) {
            preg_match_all('/<(?:\w+:)?xf\s[^>]*>/', $cells[0], $all);
            foreach ($all[0] as $index => $cell) {
                if (preg_match('/numFmtId="(\d+)"/', $cell, $id) && isset($formats[(int) $id[1]])) {
                    $dates[$index] = true;
                }
            }
        }

        return $dates;
    }

    /** @return list<string> */
    private static function texts(string $path): array
    {
        $reader = self::open($path, 'xl/sharedStrings.xml');
        $texts = [];
        $text = null;
        $phonetic = false;
        while ($reader->read()) {
            $name = $reader->localName;
            $starts = $reader->nodeType === XMLReader::ELEMENT;
            if ($name === 'si' && $starts) {
                $text = '';
            }
            if ($name === 'rPh') {
                $phonetic = $starts && !$reader->isEmptyElement;
            }
            if ($name === 't' && $starts && !$phonetic) {
                $text .= $reader->readString();
            }
            if ($name === 'si' && (!$starts || $reader->isEmptyElement)) {
                $texts[] = (string) $text;
            }
        }
        $reader->close();

        return $texts;
    }

    private static function open(string $path, string $entry): XMLReader
    {
        $reader = new XMLReader();
        if (!@$reader->open('zip://' . str_replace('\\', '/', realpath($path) ?: $path) . '#' . $entry, null, LIBXML_NONET | LIBXML_NOWARNING | LIBXML_NOERROR)) {
            throw new ChannelException(lang('Channels.unreadable'));
        }

        return $reader;
    }

    private static function number(string $value, bool $date, bool $old): string
    {
        if (!is_numeric($value)) {
            return $value;
        }
        if ($date) {
            // Days since the end of 1899, or since 1904 in old files of Mac.
            return gmdate('Y-m-d', (int) round(((float) $value - ($old ? 24107 : 25569)) * 86400));
        }

        // Excel writes 0.1 as 0.10000000000000001 and a long code as 5.60123456789E+12.
        return preg_match('/\A-?\d+\z/', $value) ? $value : rtrim(rtrim(sprintf('%.10F', (float) $value), '0'), '.');
    }

    private static function column(string $cell): ?int
    {
        $letters = rtrim($cell, '0123456789');
        if ($letters === '' || strlen($letters) > 3 || !ctype_upper($letters)) {
            return null;
        }
        $number = 0;
        foreach (str_split($letters) as $letter) {
            $number = $number * 26 + ord($letter) - 64;
        }

        return $number - 1;
    }
}
