<?php

declare(strict_types=1);

use Tehimap\Imap\Message\Attachment;

/**
 * Confirms Attachment::decode() correctly reverses each Content-Transfer-Encoding it claims to
 * handle (BASE64, including one wrapped across multiple lines the way real servers send it, and
 * QUOTED-PRINTABLE), and passes everything else (7BIT/8BIT/BINARY/empty/unrecognized) through
 * completely unchanged.
 */
final class AttachmentTest
{
    public function testDecodeReversesSingleLineBase64(): void
    {
        $plainText = 'Hello, this is a small attachment.';
        $encoded = base64_encode($plainText);

        assertSame($plainText, Attachment::decode($encoded, 'BASE64'));
    }

    public function testDecodeReversesBase64WrappedAcrossMultipleLines(): void
    {
        // Real servers wrap BASE64 body sections at a fixed column (commonly 76 chars) with CRLF
        // line breaks; decode() must strip that whitespace before base64_decode()-ing.
        $plainText = str_repeat('The quick brown fox jumps over the lazy dog. ', 10);
        $encoded = base64_encode($plainText);
        $wrapped = implode("\r\n", str_split($encoded, 76)) . "\r\n";

        assertSame($plainText, Attachment::decode($wrapped, 'BASE64'));
        assertSame($plainText, Attachment::decode($wrapped, 'base64'), 'encoding match must be case-insensitive');
    }

    public function testDecodeReversesQuotedPrintable(): void
    {
        $plainText = "This is a test.\r\nLine two has special chars: caf\xc3\xa9 & <tags>.\r\n";
        $encoded = quoted_printable_encode($plainText);

        assertSame($plainText, Attachment::decode($encoded, 'QUOTED-PRINTABLE'));
    }

    public function testDecodeLeaves7BitContentUnchanged(): void
    {
        $content = "Plain ASCII text, unchanged.\r\n";

        assertSame($content, Attachment::decode($content, '7BIT'));
    }

    public function testDecodeLeaves8BitContentUnchanged(): void
    {
        $content = "Some 8-bit bytes: \xc3\xa9\xc3\xa8\xc3\xaa\r\n";

        assertSame($content, Attachment::decode($content, '8BIT'));
    }

    public function testDecodeLeavesBinaryContentUnchanged(): void
    {
        $content = "\x00\x01\xff\xfe binary bytes";

        assertSame($content, Attachment::decode($content, 'BINARY'));
    }

    public function testDecodeLeavesEmptyEncodingContentUnchanged(): void
    {
        $content = 'Content with no declared encoding at all.';

        assertSame($content, Attachment::decode($content, ''));
    }
}
