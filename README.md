## PHP sanitize

Simple class used to sanitize, filter and cast data.

This package **sanitizes** data: it removes or converts unwanted characters and values. 
It does **not validate** data. A sanitized value is not necessarily a valid or safe one 
(for example, `url()` keeps `javascript:` URLs). Validate input separately where it matters.

No method in this package throws an exception.

- [License](#license)
- [Author](#author)
- [Requirements](#requirements)
- [Installation](#installation)
- [Tests](#tests)
- [Usage](#usage)

## License

This project is open source and available under the [MIT License](LICENSE).

## Author

<img src="https://cdn1.onbayfront.com/bfm/brand/bfm-logo.svg" alt="Bayfront Media" width="250" />

- [Bayfront Media homepage](https://www.bayfrontmedia.com?utm_source=github&amp;utm_medium=direct)
- [Bayfront Media GitHub](https://github.com/bayfrontmedia)

## Requirements

* PHP `^8.4` (Tested up to `8.5`)

## Installation

```shell
composer require bayfrontmedia/php-sanitize
```

## Tests

```shell
composer install
composer test
composer analyse
```

## Usage

- [cast](#cast)
- [bool](#bool)
- [int](#int)
- [float](#float)
- [email](#email)
- [url](#url)
- [path](#path)
- [filename](#filename)
- [header](#header)
- [chars](#chars)
- [escape](#escape)

## cast

**Description:**

Ensures a given variable will be returned as a specific type. Defaults to "string".

This uses PHP's native type casting. For user input such as form or query string values, 
use [bool](#bool), [int](#int) or [float](#float) instead:

- `bool` recognizes values such as `"false"`, `"off"` and `"no"` as `false`. `cast` 
  returns `true` for any non-empty string other than `"0"`.
- `int` and `float` remove characters such as currency symbols and thousands separators. `cast` 
  returns `0` for `"$1,234.56"`.

Every value can be cast to every type without warnings or exceptions:

- Arrays and objects (other than `Stringable` objects) cast to string as JSON.
- Objects cast to int or float as `1` when they have public properties, otherwise `0`.
- Resources cast to int as their ID, and to string as `Resource id #ID`. 
  Closed resources cast to `0` and an empty string.
- The aliases `boolean`, `integer` and `double` are accepted.
- An unknown type casts to string.

**Parameters:**

- `$var` (mixed)
- `$type = self::CAST_STRING` (string): Any `CAST_*` constant

Valid cast types are available as the following constants:

- `CAST_ARRAY`: array
- `CAST_BOOL`: bool
- `CAST_FLOAT`: float
- `CAST_INT`: int
- `CAST_OBJECT`: object
- `CAST_STRING`: string

**Returns:**

- (mixed)

**Example:**

```php
use Bayfront\Sanitize\Sanitize;

$input = '1.42';

echo Sanitize::cast($input, Sanitize::CAST_FLOAT);

```

## bool

**Description:**

Converts a value to a boolean, recognizing common form values.

Strings (and `Stringable` objects) are trimmed and compared case-insensitively: `1`, `true`, `on` and `yes` return `true`. 
Any other string, including `0`, `false`, `off`, `no` and an empty string, returns `false`.

Booleans are returned unchanged, and other scalars and `null` are cast to bool. Arrays, objects and resources return `false`.

**Parameters:**

- `$value` (mixed)

**Returns:**

- (bool)

**Example:**

```php
use Bayfront\Sanitize\Sanitize;

Sanitize::bool('yes'); // true

Sanitize::bool('false'); // false
```

## int

**Description:**

Filters string for a valid integer.

Everything after the first `.` is removed, then every character other than digits, `+` and `-` is removed, 
and the result is cast to int. For example, `$1,234.56` returns `1234`.

This assumes `.` is the decimal separator. Strings without a valid integer return `0`.

**Parameters:**

- `$value` (string)

**Returns:**

- (int)

**Example:**

```php
use Bayfront\Sanitize\Sanitize;

echo Sanitize::int('$1,234.56'); // 1234
```

## float

**Description:**

Filters string for a valid float.

Every character other than digits, `+`, `-` and `.` is removed, and the result is cast to float. 
For example, `$1,234.56` returns `1234.56`.

This assumes `.` is the decimal separator. Scientific notation is not supported. 
Strings without a valid number return `0.0`.

**Parameters:**

- `$value` (string)

**Returns:**

- (float)

**Example:**

```php
use Bayfront\Sanitize\Sanitize;

echo Sanitize::float('$1,234.56'); // 1234.56
```

## email

**Description:**

Filters string for valid email characters.

This only removes invalid characters. It does not validate the email address.

**Parameters:**

- `$email` (string)

**Returns:**

- (string)

**Example:**

```php
use Bayfront\Sanitize\Sanitize;

echo Sanitize::email('email@example.com');
```

## url

**Description:**

Filters string for valid URL characters.

This only removes invalid characters. It does not validate the URL or its scheme, 
so values such as `javascript:alert(1)` are returned unchanged.

**Parameters:**

- `$url` (string)

**Returns:**

- (string)

**Example:**

```php
use Bayfront\Sanitize\Sanitize;

echo Sanitize::url('https://www.example.com');
```

## path

**Description:**

Filters string for valid path syntax, with optional trailing slash.

This method trims leading and trailing whitespace, removes null bytes, converts backslashes and repeated slashes 
to one single forward slash, and removes leading and trailing slashes and `.` segments.

By default, `..` segments are also removed, so the path cannot traverse to a parent directory. 
Set `$allow_traversal` to `true` to keep them.

**Parameters:**

- `$path` (string)
- `$trailing = true` (bool): Require trailing slash
- `$allow_traversal = false` (bool): Keep `..` segments

**Returns:**

- (string)

**Example:**

```php
use Bayfront\Sanitize\Sanitize;

$path = '/some/ bad//path';

echo Sanitize::path($path); // some/ bad/path/

echo Sanitize::path('../../etc/passwd', false); // etc/passwd

echo Sanitize::path('../../etc/passwd', false, true); // ../../etc/passwd

```

## filename

**Description:**

Filters string for a valid file name.

Removes control characters (including null bytes), slashes, backslashes and the characters `< > : " | ? *`, 
then removes leading and trailing spaces and dots. For example, `../.htaccess` returns `htaccess`.

Reserved Windows file names (such as `CON` or `NUL`) and length are not checked. 
An empty string is returned if no valid characters remain.

**Parameters:**

- `$filename` (string)

**Returns:**

- (string)

**Example:**

```php
use Bayfront\Sanitize\Sanitize;

echo Sanitize::filename('my:file?.txt'); // myfile.txt
```

## header

**Description:**

Filters string for use in a header value.

Removes carriage returns, line feeds and null bytes, so the value cannot add extra lines to an HTTP or email header.

**Parameters:**

- `$value` (string)

**Returns:**

- (string)

**Example:**

```php
use Bayfront\Sanitize\Sanitize;

echo Sanitize::header("value\r\nSet-Cookie: a=b"); // valueSet-Cookie: a=b
```

## chars

**Description:**

Filters string to keep only the allowed characters.

`$allowed` is a list of characters, not a pattern: every character in it is kept, and all others are removed. 
Any `CHARS_*` constant can be used, and combined with other characters, such as `Sanitize::CHARS_ALPHANUMERIC . '-_'`.

Multibyte UTF-8 characters are supported. If `$string` or `$allowed` is not valid UTF-8, it is filtered byte by byte.

**Parameters:**

- `$string` (string)
- `$allowed = self::CHARS_ALPHANUMERIC` (string): Characters to keep

Character sets are available as the following constants:

- `CHARS_ALPHA`: `a-z` and `A-Z`
- `CHARS_ALPHANUMERIC`: `a-z`, `A-Z` and `0-9`
- `CHARS_DIGITS`: `0-9`
- `CHARS_HEX`: `0-9`, `a-f` and `A-F`

**Returns:**

- (string)

**Example:**

```php
use Bayfront\Sanitize\Sanitize;

echo Sanitize::chars('order #A-123_x!', Sanitize::CHARS_ALPHANUMERIC . '-_'); // orderA-123_x
```

## escape

**Description:**

Escape strings and arrays. Other data types return their original value.

Arrays are escaped recursively, and only their string values are changed. 
Invalid code unit sequences for the given encoding are replaced with the Unicode replacement character 
(U+FFFD) instead of returning an empty string.

**NOTE:** Use caution when escaping entire arrays, as strings should typically only be escaped when outputting to HTML.

See: [https://www.php.net/manual/en/function.htmlspecialchars.php](https://www.php.net/manual/en/function.htmlspecialchars.php)

**Parameters:**

- `$value` (mixed)
- `$encoding = 'UTF-8'` (string): Any encoding supported by `htmlspecialchars`

**Returns:**

- (mixed)

**Example:**

```php
use Bayfront\Sanitize\Sanitize;

$html = '<a href="#">Hyperlink</a>';

echo Sanitize::escape($html);

```