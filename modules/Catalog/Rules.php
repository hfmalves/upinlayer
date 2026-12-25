<?php

namespace Modules\Catalog;

/** Checks shared by the forms of the catalogue and, later, by the imports. */
final class Rules
{
    /** EPC of the tag in hexadecimal: 96 bits are 24 characters, and the longest has 124. */
    public const RFID = [
        'max' => 124,
        'upper' => true,
        'unique' => true,
        'rules' => ['regex_match[/\A([0-9A-F]{4}){4,31}\z/]'],
        'help' => 'rfid_help',
    ];

    public const PRICE = ['max' => 15, 'decimal' => true, 'rules' => ['regex_match[/\A\d{1,10}(\.\d{1,4})?\z/]']];

    public const CURRENCIES = ['EUR', 'USD', 'GBP', 'CHF', 'CNY', 'JPY', 'BRL', 'PLN', 'SEK', 'DKK', 'NOK', 'CZK', 'RON', 'HUF', 'TRY', 'MAD', 'AOA', 'MZN'];

    private const NOT_COUNTRIES = ['AC', 'CP', 'CQ', 'DG', 'EA', 'EU', 'EZ', 'IC', 'QO', 'TA', 'UN', 'XA', 'XB', 'ZZ'];

    /** GTIN and GLN end with a digit calculated from the others (GS1). */
    public static function checkDigit(string $code): bool
    {
        if (!preg_match('/\A\d{8,14}\z/', $code)) {
            return false;
        }
        $sum = 0;
        foreach (str_split(strrev(substr($code, 0, -1))) as $position => $digit) {
            $sum += (int) $digit * ($position % 2 === 0 ? 3 : 1);
        }

        return (10 - ($sum % 10)) % 10 === (int) substr($code, -1);
    }

    public static function gln(string $code): bool
    {
        return strlen($code) === 13 && self::checkDigit($code);
    }

    public static function gtin(string $code): bool
    {
        return in_array(strlen($code), [8, 12, 13, 14], true) && self::checkDigit($code);
    }

    /** What the user reads for a value: names instead of ids, and decimals without zeros at the end. */
    public static function text(array $field, ?string $value): string
    {
        $value ??= '';
        if (($field['type'] ?? '') === 'checks') {
            return implode(', ', array_intersect_key($field['options'], array_flip(explode(',', $value))));
        }
        if (!empty($field['decimal']) && str_contains($value, '.')) {
            return rtrim(rtrim($value, '0'), '.');
        }

        return (string) ($field['options'][$value] ?? $value);
    }

    /** @return array<string, string> ISO code => name in the language of the user, in alphabetical order. */
    public static function countries(): array
    {
        $locale = service('language')->getLocale();
        // The application uses "ch" for Chinese.
        $locale = $locale === 'ch' ? 'zh' : $locale;
        $countries = [];
        foreach (\ResourceBundle::create($locale, 'ICUDATA-region')->get('Countries') as $code => $name) {
            if (preg_match('/\A[A-Z]{2}\z/', (string) $code) && !in_array($code, self::NOT_COUNTRIES, true)) {
                $countries[$code] = $name;
            }
        }
        (new \Collator($locale))->asort($countries);

        return $countries;
    }
}
