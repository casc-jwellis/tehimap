<?php

declare(strict_types=1);

use Tehimap\Imap\Message\MessageParser;
use Tehimap\Imap\Protocol\ResponseParser;

/**
 * Confirms Content-Disposition / legacy-NAME attachment detection on MessagePart, built from
 * BODYSTRUCTURE tokens produced by the project's own ResponseParser::tokenizeLine() against
 * realistic IMAP response text (rather than hand-guessed nested arrays), covering:
 *   - a multipart/mixed message with a text/plain body and a binary attachment part carrying a
 *     proper Content-Disposition of "attachment" with a FILENAME parameter;
 *   - a binary leaf part with no Content-Disposition field at all, relying on a legacy Content-
 *     Type NAME parameter instead; and
 *   - a text/plain leaf part that carries a stray NAME parameter but no disposition, which must
 *     NOT be classified as an attachment.
 */
final class MessagePartDispositionTest
{
    public function testMultipartMixedFindsExactlyOneAttachmentWithFilename(): void
    {
        // A realistic untagged FETCH response line for a two-part multipart/mixed message: a
        // text/plain body part, and an application/pdf part with a proper Content-Disposition
        // (attachment; filename="doc.pdf").
        $line = '* 1 FETCH (BODYSTRUCTURE (' .
            '("TEXT" "PLAIN" ("CHARSET" "UTF-8") NIL NIL "7BIT" 51 2 NIL NIL NIL NIL)' .
            '("APPLICATION" "PDF" ("NAME" "doc.pdf") NIL NIL "BASE64" 5678 NIL ' .
            '("attachment" ("FILENAME" "doc.pdf")) NIL NIL) ' .
            '"MIXED" ("BOUNDARY" "----=_Part_0") NIL NIL NIL))';

        $tokens = (new ResponseParser())->tokenizeLine($line)['tokens'];

        // tokens = ['*', '1', 'FETCH', ['BODYSTRUCTURE', [<the multipart structure>]]]
        $fetchDataItems = $tokens[3];
        assertSame('BODYSTRUCTURE', $fetchDataItems[0]);
        $bodyStructureTokens = $fetchDataItems[1];

        $top = MessageParser::parseBodyStructure($bodyStructureTokens);

        assertTrue($top->isMultipart());
        assertCount(2, $top->children);

        $textPart = $top->children[0];
        $pdfPart = $top->children[1];

        assertSame('TEXT', $textPart->type);
        assertSame('PLAIN', $textPart->subtype);
        assertSame(null, $textPart->dispositionType);
        assertFalse($textPart->isAttachment());

        assertSame('APPLICATION', $pdfPart->type);
        assertSame('PDF', $pdfPart->subtype);
        assertSame('attachment', $pdfPart->dispositionType);
        assertSame(['FILENAME' => 'doc.pdf'], $pdfPart->dispositionParameters);
        assertSame('doc.pdf', $pdfPart->getFilename());
        assertTrue($pdfPart->isAttachment());

        $attachments = $top->collectAttachments();
        assertCount(1, $attachments);
        assertSame($pdfPart, $attachments[0]);
        assertSame('doc.pdf', $attachments[0]->getFilename());
    }

    public function testBinaryPartWithNoDispositionFallsBackToLegacyNameParameter(): void
    {
        // A binary (image/jpeg) leaf part with no Content-Disposition field at all (NIL) but an
        // old-style Content-Type NAME parameter, the way some senders still produce.
        $line = '* 2 FETCH (BODYSTRUCTURE ' .
            '("IMAGE" "JPEG" ("NAME" "photo.jpg") NIL NIL "BASE64" 34567 NIL NIL NIL NIL))';

        $tokens = (new ResponseParser())->tokenizeLine($line)['tokens'];
        $fetchDataItems = $tokens[3];
        assertSame('BODYSTRUCTURE', $fetchDataItems[0]);
        $bodyStructureTokens = $fetchDataItems[1];

        $part = MessageParser::parseBodyStructure($bodyStructureTokens);

        assertFalse($part->isMultipart());
        assertSame('IMAGE', $part->type);
        assertSame('JPEG', $part->subtype);
        assertSame(null, $part->dispositionType);
        assertSame([], $part->dispositionParameters);
        assertSame('photo.jpg', $part->getFilename());
        assertTrue($part->isAttachment());
    }

    public function testTextPlainWithStrayNameParameterIsNotAnAttachment(): void
    {
        // A text/plain leaf part carrying a stray Content-Type NAME parameter but no disposition
        // at all - the readable message body itself must not be misclassified as an attachment
        // just because of an old-style NAME parameter.
        $line = '* 3 FETCH (BODYSTRUCTURE ' .
            '("TEXT" "PLAIN" ("CHARSET" "UTF-8" "NAME" "readme.txt") NIL NIL "7BIT" 100 5 NIL NIL NIL NIL))';

        $tokens = (new ResponseParser())->tokenizeLine($line)['tokens'];
        $fetchDataItems = $tokens[3];
        assertSame('BODYSTRUCTURE', $fetchDataItems[0]);
        $bodyStructureTokens = $fetchDataItems[1];

        $part = MessageParser::parseBodyStructure($bodyStructureTokens);

        assertFalse($part->isMultipart());
        assertSame('TEXT', $part->type);
        assertSame('PLAIN', $part->subtype);
        assertSame(null, $part->dispositionType);
        assertSame('readme.txt', $part->getFilename(), 'NAME parameter should still surface as a filename');
        assertFalse($part->isAttachment(), 'a plain text body must not be treated as an attachment');
    }
}
