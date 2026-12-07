## PHP sanitize

Simple class used to sanitize, filter and cast data.

This package **sanitizes** data: it removes or converts unwanted characters and values. It does **not validate** data. A sanitized value is not necessarily a valid or safe one (for example, `url()` keeps `javascript:` URLs). Validate input separately where it matters.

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
- [email](#email)
- [url](#url)
- [path](#path)
- [escape](#escape)

## cast

**Description:**

Ensures a given variable will be returned as a specific type. Defaults to "string".

Every value can be cast to every type without warnings or exceptions:

- Arrays and objects (other than `Stringable` objects) cast to string as JSON.
- Objects cast to int or float as `1` when they have public properties, otherwise `0`.
- Resources cast to int as their ID, and to string as `Resource id #ID`. Closed resources cast to `0` and an empty string.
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

This only removes invalid characters. It does not validate the URL or its scheme, so values such as `javascript:alert(1)` are returned unchanged.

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

This method trims leading and trailing whitespace, removes null bytes, converts backslashes and repeated slashes to one single forward slash, and removes leading and trailing slashes and `.` segments.

By default, `..` segments are also removed, so the path cannot traverse to a parent directory. Set `$allow_traversal` to `true` to keep them.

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

## escape

**Description:**

Escape strings and arrays. Other data types return their original value.

Arrays are escaped recursively, and only their string values are changed. Invalid code unit sequences for the given encoding are replaced with the Unicode replacement character (U+FFFD) instead of returning an empty string.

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