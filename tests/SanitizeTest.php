<?php

declare(strict_types=1);

namespace Bayfront\Sanitize\Tests;

use Bayfront\Sanitize\Sanitize;
use PHPUnit\Framework\TestCase;
use stdClass;
use Stringable;

final class SanitizeTest extends TestCase
{

    /*
     * cast
     */

    public function testCastDefaultsToString(): void
    {
        $this->assertSame('1.42', Sanitize::cast(1.42));
    }

    public function testCastScalars(): void
    {
        $this->assertSame(1.42, Sanitize::cast('1.42', Sanitize::CAST_FLOAT));
        $this->assertSame(1, Sanitize::cast('1.42', Sanitize::CAST_INT));
        $this->assertTrue(Sanitize::cast('1', Sanitize::CAST_BOOL));
        $this->assertSame(['a'], Sanitize::cast('a', Sanitize::CAST_ARRAY));
        $this->assertEquals((object)['a' => 1], Sanitize::cast(['a' => 1], Sanitize::CAST_OBJECT));
    }

    public function testCastAcceptsAliases(): void
    {
        $this->assertSame(5, Sanitize::cast('5', 'integer'));
        $this->assertSame(5.0, Sanitize::cast('5', 'double'));
        $this->assertTrue(Sanitize::cast('5', 'boolean'));
    }

    public function testCastUnknownTypeCastsToString(): void
    {
        $this->assertSame('5', Sanitize::cast(5, 'nonsense'));
    }

    public function testCastArrayToStringIsJson(): void
    {
        $this->assertSame('{"a":"é/b"}', Sanitize::cast(['a' => 'é/b']));
        $this->assertSame('[1,2]', Sanitize::cast([1, 2]));
    }

    public function testCastObjectToString(): void
    {
        $object = new stdClass();
        $object->a = 1;

        $this->assertSame('{"a":1}', Sanitize::cast($object));

        $stringable = new class implements Stringable {
            public function __toString(): string
            {
                return 'text';
            }
        };

        $this->assertSame('text', Sanitize::cast($stringable));
    }

    public function testCastObjectToNumber(): void
    {
        $this->assertSame(0, Sanitize::cast(new stdClass(), Sanitize::CAST_INT));
        $this->assertSame(1.0, Sanitize::cast((object)['a' => 1], Sanitize::CAST_FLOAT));
    }

    public function testCastNullToString(): void
    {
        $this->assertSame('', Sanitize::cast(null));
    }

    public function testCastResource(): void
    {
        $resource = fopen('php://memory', 'r');
        $this->assertIsResource($resource);

        $id = get_resource_id($resource);

        $this->assertSame('Resource id #' . $id, Sanitize::cast($resource));
        $this->assertSame($id, Sanitize::cast($resource, Sanitize::CAST_INT));

        fclose($resource);

        $this->assertSame('', Sanitize::cast($resource));
        $this->assertSame(0, Sanitize::cast($resource, Sanitize::CAST_INT));
    }

    /*
     * bool / int / float
     */

    public function testBoolRecognizesFormValues(): void
    {
        foreach (['1', 'true', 'on', 'yes', ' YES ', 'True'] as $value) {
            $this->assertTrue(Sanitize::bool($value), $value);
        }

        foreach (['0', 'false', 'off', 'no', '', 'maybe'] as $value) {
            $this->assertFalse(Sanitize::bool($value), $value);
        }
    }

    public function testBoolOtherTypes(): void
    {
        $this->assertTrue(Sanitize::bool(true));
        $this->assertTrue(Sanitize::bool(2));
        $this->assertFalse(Sanitize::bool(0.0));
        $this->assertFalse(Sanitize::bool(null));
        $this->assertFalse(Sanitize::bool(['yes']));
        $this->assertFalse(Sanitize::bool(new stdClass()));

        $stringable = new class implements Stringable {
            public function __toString(): string
            {
                return 'on';
            }
        };

        $this->assertTrue(Sanitize::bool($stringable));
    }

    public function testInt(): void
    {
        $this->assertSame(1234, Sanitize::int('$1,234.56'));
        $this->assertSame(-5, Sanitize::int('-$5.99'));
        $this->assertSame(42, Sanitize::int(' 42 items'));
        $this->assertSame(0, Sanitize::int('.5'));
        $this->assertSame(0, Sanitize::int('abc'));
        $this->assertSame(0, Sanitize::int(''));
        $this->assertSame(PHP_INT_MAX, Sanitize::int('99999999999999999999'));
    }

    public function testFloat(): void
    {
        $this->assertSame(1234.56, Sanitize::float('$1,234.56'));
        $this->assertSame(-0.5, Sanitize::float('-0.5kg'));
        $this->assertSame(1.2, Sanitize::float('1.2.3'));
        $this->assertSame(0.0, Sanitize::float('abc'));
        $this->assertSame(0.0, Sanitize::float(''));
    }

    /*
     * email / url
     */

    public function testEmailRemovesInvalidCharacters(): void
    {
        $this->assertSame('email@example.com', Sanitize::email('em ail@exa(mple).com'));
    }

    public function testUrlRemovesInvalidCharacters(): void
    {
        $this->assertSame('https://www.example.com/path', Sanitize::url('https://www.example.com/pa th'));
    }

    /*
     * path
     */

    public function testPathCollapsesSlashes(): void
    {
        $this->assertSame('a/b/', Sanitize::path('a///b'));
        $this->assertSame('a/b/', Sanitize::path('\\a\\\\b/'));
        $this->assertSame('a/b/c', Sanitize::path('//a/\\/b\\c//', false));
    }

    public function testPathTrimsOnlyOuterWhitespace(): void
    {
        $this->assertSame('my docs/x/', Sanitize::path("  my docs/x \n"));
        $this->assertSame('some/ bad/path/', Sanitize::path('/some/ bad//path'));
    }

    public function testPathRemovesTraversalByDefault(): void
    {
        $this->assertSame('etc/passwd', Sanitize::path('../../etc/passwd', false));
        $this->assertSame('a/b/', Sanitize::path('a/./../b'));
        $this->assertSame('a/...b/', Sanitize::path('a/...b'));
    }

    public function testPathCanAllowTraversal(): void
    {
        $this->assertSame('../../etc/passwd', Sanitize::path('../../etc/passwd', false, true));
        $this->assertSame('a/../b/', Sanitize::path('a/./../b', true, true));
    }

    public function testPathRemovesNullBytes(): void
    {
        $this->assertSame('file.php', Sanitize::path("file\0.php", false));
    }

    public function testPathEmpty(): void
    {
        $this->assertSame('/', Sanitize::path(''));
        $this->assertSame('', Sanitize::path('', false));
    }

    /*
     * filename / header / chars
     */

    public function testFilenameRemovesInvalidCharacters(): void
    {
        $this->assertSame('myfile.txt', Sanitize::filename('my:file?.txt'));
        $this->assertSame('abc.pdf', Sanitize::filename("a\0b\nc.pdf"));
        $this->assertSame('etcpasswd', Sanitize::filename('/etc/passwd'));
        $this->assertSame('ab', Sanitize::filename('a\\b'));
        $this->assertSame('a b.txt', Sanitize::filename('a b.txt'));
        $this->assertSame('résumé.pdf', Sanitize::filename('résumé.pdf'));
    }

    public function testFilenameTrimsSpacesAndDots(): void
    {
        $this->assertSame('htaccess', Sanitize::filename('../.htaccess'));
        $this->assertSame('file.txt', Sanitize::filename(' . file.txt. '));
        $this->assertSame('', Sanitize::filename('..'));
        $this->assertSame('', Sanitize::filename(''));
    }

    public function testHeaderRemovesLineBreaksAndNullBytes(): void
    {
        $this->assertSame('xSet-Cookie: a=b', Sanitize::header("x\r\nSet-Cookie: a=b\0"));
        $this->assertSame('text/html; charset=UTF-8', Sanitize::header('text/html; charset=UTF-8'));
    }

    public function testCharsDefaultsToAlphanumeric(): void
    {
        $this->assertSame('abc123', Sanitize::chars('a b-c_1!2é3'));
    }

    public function testCharsPresets(): void
    {
        $this->assertSame('abc', Sanitize::chars('a1b2c3', Sanitize::CHARS_ALPHA));
        $this->assertSame('123', Sanitize::chars('a1b2c3', Sanitize::CHARS_DIGITS));
        $this->assertSame('deadBEEF', Sanitize::chars('dead BEEF zz', Sanitize::CHARS_HEX));
        $this->assertSame('ab-c_1', Sanitize::chars('ab-c_1é!', Sanitize::CHARS_ALPHANUMERIC . '-_'));
    }

    public function testCharsTreatsAllowedAsLiteralCharacters(): void
    {
        $this->assertSame(']^\\-/', Sanitize::chars('a]b^c\\d-e/f', ']^\\-/'));
        $this->assertSame('.', Sanitize::chars('a.b', '.'));
        $this->assertSame('', Sanitize::chars('abc', ''));
    }

    public function testCharsMultibyte(): void
    {
        $this->assertSame('café', Sanitize::chars('café!', 'acéf'));
        $this->assertSame("ca\xC3f", Sanitize::chars("ca\xC3fx", 'acéf'));
    }

    /*
     * escape
     */

    public function testEscapeString(): void
    {
        $this->assertSame('&lt;a href=&quot;#&quot;&gt;It&#039;s&lt;/a&gt;', Sanitize::escape('<a href="#">It\'s</a>'));
    }

    public function testEscapeInvalidUtf8IsNotEmptied(): void
    {
        $this->assertSame("ok \u{FFFD}( bad", Sanitize::escape("ok \xC3\x28 bad"));
    }

    public function testEscapeArrayRecursively(): void
    {
        $this->assertSame(
            ['a' => '&lt;b&gt;', 'n' => 1, 'nested' => ['&amp;', null]],
            Sanitize::escape(['a' => '<b>', 'n' => 1, 'nested' => ['&', null]])
        );
    }

    public function testEscapeUsesEncodingForNestedValues(): void
    {
        $this->assertSame(["caf\xE9 &amp;"], Sanitize::escape(["caf\xE9 &"], 'ISO-8859-1'));
    }

    public function testEscapeReturnsOtherTypesUnchanged(): void
    {
        $object = new stdClass();

        $this->assertSame(5, Sanitize::escape(5));
        $this->assertNull(Sanitize::escape(null));
        $this->assertSame($object, Sanitize::escape($object));
    }

}
