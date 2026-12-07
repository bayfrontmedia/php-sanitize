<?php /** @noinspection PhpUnused */

declare(strict_types=1);

namespace Bayfront\Sanitize;

use Stringable;

/**
 * Sanitize, filter and cast data.
 *
 * Methods in this class never throw exceptions: every input returns a value.
 */
final class Sanitize
{

    /*
     * Cast type constants
     */

    public const CAST_ARRAY = 'array';
    public const CAST_BOOL = 'bool';
    public const CAST_FLOAT = 'float';
    public const CAST_INT = 'int';
    public const CAST_OBJECT = 'object';
    public const CAST_STRING = 'string';

    /*
     * Character set constants for the chars method
     */

    public const CHARS_ALPHA = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
    public const CHARS_ALPHANUMERIC = self::CHARS_ALPHA . self::CHARS_DIGITS;
    public const CHARS_DIGITS = '0123456789';
    public const CHARS_HEX = '0123456789abcdefABCDEF';

    /**
     * Ensures a given variable will be returned as a specific type.
     * Defaults to "string".
     *
     * This uses PHP's native type casting. For user input such as form or query string
     * values, use the bool, int or float methods instead:
     *
     * - bool recognizes values such as "false", "off" and "no" as false. cast returns
     *   true for any non-empty string other than "0".
     * - int and float remove characters such as currency symbols and thousands separators.
     *   cast returns 0 for "$1,234.56".
     *
     * Every value can be cast to every type without warnings or exceptions:
     *
     * - Arrays and objects (other than Stringable objects) cast to string as JSON.
     * - Objects cast to int or float as 1 when they have public properties, otherwise 0.
     * - Resources cast to int as their ID, and to string as "Resource id #ID".
     *   Closed resources cast to 0 and an empty string.
     * - The aliases "boolean", "integer" and "double" are accepted.
     * - An unknown type casts to string.
     *
     * @param mixed $var
     * @param string $type (Any CAST_* constant)
     * @return mixed
     */
    public static function cast(mixed $var, string $type = self::CAST_STRING): mixed
    {

        return match ($type) {
            self::CAST_ARRAY => (array)$var,
            self::CAST_BOOL, 'boolean' => (bool)$var,
            self::CAST_FLOAT, 'double' => (float)self::castToInt($var, true),
            self::CAST_INT, 'integer' => self::castToInt($var),
            self::CAST_OBJECT => (object)$var,
            default => self::castToString($var),
        };

    }

    /**
     * Cast any value to an int (or float, when $float is true) without warnings.
     *
     * @param mixed $var
     * @param bool $float
     * @return int|float
     */
    private static function castToInt(mixed $var, bool $float = false): int|float
    {

        if (is_object($var) || is_array($var)) {
            return (array)$var === [] ? 0 : 1;
        }

        if (is_scalar($var) || $var === null) {
            return $float ? (float)$var : (int)$var;
        }

        return is_resource($var) ? get_resource_id($var) : 0;

    }

    /**
     * Cast any value to a string without warnings.
     *
     * @param mixed $var
     * @return string
     */
    private static function castToString(mixed $var): string
    {

        if (is_scalar($var) || $var === null || $var instanceof Stringable) {
            return (string)$var;
        }

        if (is_array($var) || is_object($var)) {
            $json = json_encode($var, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE | JSON_PARTIAL_OUTPUT_ON_ERROR);
            return $json === false ? '' : $json;
        }

        return is_resource($var) ? 'Resource id #' . get_resource_id($var) : '';

    }

    /**
     * Converts a value to a boolean, recognizing common form values.
     *
     * Strings (and Stringable objects) are trimmed and compared case-insensitively:
     * "1", "true", "on" and "yes" return true. Any other string, including
     * "0", "false", "off", "no" and an empty string, returns false.
     *
     * Booleans are returned unchanged, and other scalars and null are cast to bool.
     * Arrays, objects and resources return false.
     *
     * @param mixed $value
     * @return bool
     */
    public static function bool(mixed $value): bool
    {

        if (is_string($value) || $value instanceof Stringable) {
            return filter_var((string)$value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) ?? false;
        }

        if (is_scalar($value) || $value === null) {
            return (bool)$value;
        }

        return false;

    }

    /**
     * Filters string for a valid integer.
     *
     * Everything after the first "." is removed, then every character other than
     * digits, "+" and "-" is removed, and the result is cast to int.
     * For example, "$1,234.56" returns 1234.
     *
     * This assumes "." is the decimal separator. Strings without a valid integer return 0.
     *
     * @param string $value
     * @return int
     */
    public static function int(string $value): int
    {
        return (int)filter_var(explode('.', $value, 2)[0], FILTER_SANITIZE_NUMBER_INT);
    }

    /**
     * Filters string for a valid float.
     *
     * Every character other than digits, "+", "-" and "." is removed, and the result
     * is cast to float. For example, "$1,234.56" returns 1234.56.
     *
     * This assumes "." is the decimal separator. Scientific notation is not supported.
     * Strings without a valid number return 0.0.
     *
     * @param string $value
     * @return float
     */
    public static function float(string $value): float
    {
        return (float)filter_var($value, FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION);
    }

    /**
     * Filters string for valid email characters.
     *
     * This only removes invalid characters. It does not validate the email address.
     *
     * @param string $email
     * @return string
     */
    public static function email(string $email): string
    {
        return (string)filter_var($email, FILTER_SANITIZE_EMAIL);
    }

    /**
     * Filters string for valid URL characters.
     *
     * This only removes invalid characters. It does not validate the URL or its scheme,
     * so values such as "javascript:alert(1)" are returned unchanged.
     *
     * @param string $url
     * @return string
     */
    public static function url(string $url): string
    {
        return (string)filter_var($url, FILTER_SANITIZE_URL);
    }

    /**
     * Filters string for valid path syntax, with optional trailing slash.
     *
     * Trims leading and trailing whitespace, removes null bytes, converts backslashes
     * and repeated slashes to one single forward slash, and removes leading and trailing
     * slashes and "." segments.
     *
     * By default, ".." segments are also removed, so the path cannot traverse to a
     * parent directory. Set $allow_traversal to true to keep them.
     *
     * @param string $path
     * @param bool $trailing (Require trailing slash)
     * @param bool $allow_traversal (Keep ".." segments)
     * @return string
     */
    public static function path(string $path, bool $trailing = true, bool $allow_traversal = false): string
    {

        $path = str_replace(["\0", '\\'], ['', '/'], trim($path));

        $segments = array_filter(
            explode('/', $path),
            static fn(string $segment): bool => $segment !== ''
                && $segment !== '.'
                && ($allow_traversal || $segment !== '..')
        );

        $path = implode('/', $segments);

        return $trailing ? $path . '/' : $path;

    }

    /**
     * Filters string for a valid file name.
     *
     * Removes control characters (including null bytes), slashes, backslashes and the
     * characters < > : " | ? *, then removes leading and trailing spaces and dots.
     * For example, "../.htaccess" returns "htaccess".
     *
     * Reserved Windows file names (such as "CON" or "NUL") and length are not checked.
     * An empty string is returned if no valid characters remain.
     *
     * @param string $filename
     * @return string
     */
    public static function filename(string $filename): string
    {

        $filename = (string)preg_replace('/[\x00-\x1F\x7F\/\\\\<>:"|?*]/', '', $filename);

        return trim($filename, ' .');

    }

    /**
     * Filters string for use in a header value.
     *
     * Removes carriage returns, line feeds and null bytes, so the value cannot add
     * extra lines to an HTTP or email header.
     *
     * @param string $value
     * @return string
     */
    public static function header(string $value): string
    {
        return str_replace(["\r", "\n", "\0"], '', $value);
    }

    /**
     * Filters string to keep only the allowed characters.
     *
     * $allowed is a list of characters, not a pattern: every character in it is kept,
     * and all others are removed. Any CHARS_* constant can be used, and combined with
     * other characters, such as Sanitize::CHARS_ALPHANUMERIC . '-_'.
     *
     * Multibyte UTF-8 characters are supported. If $string or $allowed is not valid UTF-8,
     * it is filtered byte by byte.
     *
     * @param string $string
     * @param string $allowed (Characters to keep)
     * @return string
     */
    public static function chars(string $string, string $allowed = self::CHARS_ALPHANUMERIC): string
    {

        if ($allowed === '') {
            return '';
        }

        // Use UTF-8 mode only when both strings are valid UTF-8, else filter byte by byte

        $modifier = preg_match('//u', $string . $allowed) === 1 ? 'u' : '';

        return (string)preg_replace('/[^' . preg_quote($allowed, '/') . ']/' . $modifier, '', $string);

    }

    /**
     * Escape string.
     *
     * @param string $string
     * @param string $encoding
     * @return string
     */
    private static function escapeString(string $string, string $encoding): string
    {
        return htmlspecialchars($string, ENT_QUOTES | ENT_SUBSTITUTE, $encoding);
    }

    /**
     * Escape strings and arrays. Other data types return their original value.
     *
     * Arrays are escaped recursively, and only their string values are changed.
     * Invalid code unit sequences for the given encoding are replaced with the
     * Unicode replacement character (U+FFFD) instead of returning an empty string.
     *
     * @param mixed $value
     * @param string $encoding (Any encoding supported by htmlspecialchars)
     * @return mixed
     */
    public static function escape(mixed $value, string $encoding = 'UTF-8'): mixed
    {

        if (is_string($value)) {
            return self::escapeString($value, $encoding);
        }

        if (is_array($value)) {

            array_walk_recursive($value, static function (mixed &$item) use ($encoding): void {
                if (is_string($item)) {
                    $item = self::escapeString($item, $encoding);
                }
            });

        }

        return $value;

    }

}
