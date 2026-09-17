<?php

declare(strict_types=1);

use Tehimap\Imap\Protocol\CommandBuilder;

/**
 * Confirms CommandBuilder::literal() counts bytes (not characters) and that
 * CommandBuilder::quoted() escapes correctly and rejects CR/LF.
 */
final class CommandBuilderTest
{
    public function testLiteralCountsBytesForPlainAscii(): void
    {
        assertSame("{5}\r\n", CommandBuilder::literal('hello'));
        assertSame("{0}\r\n", CommandBuilder::literal(''));
    }

    public function testLiteralCountsBytesNotCharactersForMultibyteUtf8(): void
    {
        // "café" is 4 characters but 5 bytes: "é" is a 2-byte UTF-8 sequence.
        $value = "caf\u{00E9}";
        assertSame(5, strlen($value));
        assertSame('{5}' . "\r\n", CommandBuilder::literal($value));

        // "日本語" is 3 characters but 9 bytes (3 bytes each in UTF-8).
        $value = "\u{65E5}\u{672C}\u{8A9E}";
        assertSame(9, strlen($value));
        assertSame('{9}' . "\r\n", CommandBuilder::literal($value));
    }

    public function testQuotedEscapesBackslashesAndDoubleQuotes(): void
    {
        assertSame('"plain"', CommandBuilder::quoted('plain'));
        assertSame('"a \\"quoted\\" word"', CommandBuilder::quoted('a "quoted" word'));
        assertSame('"back\\\\slash"', CommandBuilder::quoted('back\\slash'));
        assertSame(
            '"\\\\\\""',
            CommandBuilder::quoted('\\"'),
            'a backslash must be escaped before the quote-escaping backslash is added, or the two would collide',
        );
    }

    public function testQuotedThrowsOnCarriageReturn(): void
    {
        $threw = false;

        try {
            CommandBuilder::quoted("line1\rline2");
        } catch (\InvalidArgumentException) {
            $threw = true;
        }

        assertTrue($threw, 'expected quoted() to throw InvalidArgumentException on a CR');
    }

    public function testQuotedThrowsOnLineFeed(): void
    {
        $threw = false;

        try {
            CommandBuilder::quoted("line1\nline2");
        } catch (\InvalidArgumentException) {
            $threw = true;
        }

        assertTrue($threw, 'expected quoted() to throw InvalidArgumentException on an LF');
    }
}
