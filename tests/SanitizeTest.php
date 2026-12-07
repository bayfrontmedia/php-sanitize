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
