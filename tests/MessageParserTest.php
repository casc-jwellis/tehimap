<?php

declare(strict_types=1);

use Tehimap\Imap\Message\MessageParser;

/**
 * Confirms MessageParser extracts uid/flags/headers/body parts from a fetch-data token array
 * shaped exactly like what ResponseParser produces (flat list, parenthesized lists as nested
 * arrays), and that a simple text/plain BODYSTRUCTURE token array parses into the right
 * MessagePart.
 */
final class MessageParserTest
{
    public function testFromFetchTokensExtractsUidFlagsHeadersAndBodyParts(): void
    {
        // Shaped as ResponseParser::tokenizeLine() would hand back the data items that followed
        // "FETCH" in "* 12 FETCH (UID 555 FLAGS (\Seen \Flagged) BODY[HEADER] {...} BODY[TEXT] {...})":
        // a flat key/value list, FLAGS' value as a nested array, and each literal's decoded bytes
        // already resolved to a plain string by the time it reaches the token list.
        $fetchDataItems = [
            'UID', '555',
            'FLAGS', ['\\Seen', '\\Flagged'],
            'BODY[HEADER]', "Subject: Quarterly Report\r\nFrom: sender@example.com\r\n\r\n",
            'BODY[TEXT]', "Hello, this is the body.\r\n",
        ];

        $message = MessageParser::fromFetchTokens($fetchDataItems);

        assertSame(555, $message->getUid());
        assertSame(['\\Seen', '\\Flagged'], $message->getFlags());
        assertTrue($message->hasFlag('\\Seen'));
        assertTrue($message->hasFlag('\\seen'), 'hasFlag() must be case-insensitive');
        assertFalse($message->hasFlag('\\Deleted'));

        $headers = $message->getHeaders();
        assertInstanceOf(\Tehimap\Imap\Message\MessageHeaders::class, $headers);
        assertSame('Quarterly Report', $headers->get('Subject'));
        assertSame('sender@example.com', $headers->get('From'));

        assertSame(
            "Subject: Quarterly Report\r\nFrom: sender@example.com\r\n\r\n",
            $message->getBodyPart('HEADER'),
        );
        assertSame("Hello, this is the body.\r\n", $message->getBodyPart('TEXT'));
        assertSame(null, $message->getBodyPart('1.2'));
        assertSame(null, $message->getStructure());
    }

    public function testSimpleTextPlainBodyStructureParsesIntoMessagePart(): void
    {
        // Shaped like the parenthesized contents of a BODYSTRUCTURE response for a plain leaf
        // part, e.g. ("TEXT" "PLAIN" ("CHARSET" "UTF-8") NIL NIL "7BIT" 1152 23):
        // type, subtype, parameter list, id, description, encoding, size, then an unmodeled
        // trailing extension (the text part's line count) that parseLeaf() ignores.
        $tokens = ['TEXT', 'PLAIN', ['CHARSET', 'UTF-8'], 'NIL', 'NIL', '7BIT', '1152', '23'];

        $part = MessageParser::parseBodyStructure($tokens);

        assertSame('', $part->partNumber);
        assertSame('TEXT', $part->type);
        assertSame('PLAIN', $part->subtype);
        assertSame(['CHARSET' => 'UTF-8'], $part->parameters);
        assertSame(null, $part->id);
        assertSame(null, $part->description);
        assertSame('7BIT', $part->encoding);
        assertSame(1152, $part->size);
        assertCount(0, $part->children);
        assertFalse($part->isMultipart());
    }
}
