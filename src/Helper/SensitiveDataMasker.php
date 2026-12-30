<?php

namespace Hgabka\LoggerBundle\Helper;

use function is_array;
use function is_string;

/**
 * Hides the values of the request data whose name tells that they are secrets, before they are saved or sent.
 */
final readonly class SensitiveDataMasker
{
    public const string MASK = '***';

    private const string PATTERN = '/passw|(^|_)pass($|_)|pwd|jelsz|secret|token|api[_-]?key|authorization|credential|cvv|cvc/i';

    /**
     * @param array<array-key, mixed> $data
     *
     * @return array<array-key, mixed>
     */
    public static function mask(array $data): array
    {
        foreach ($data as $key => $value) {
            // the whole branch goes: the fields of a repeated password are "first" and "second"
            if (is_string($key) && preg_match(self::PATTERN, $key)) {
                $data[$key] = self::MASK;
            } elseif (is_array($value)) {
                $data[$key] = self::mask($value);
            }
        }

        return $data;
    }
}
