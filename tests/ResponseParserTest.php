<?php

declare(strict_types=1);

use Tehimap\Imap\Connection\ConnectionInterface;
use Tehimap\Imap\Protocol\ResponseParser;

/**
 * An in-memory fake ConnectionInterface backed by two canned queues: physical lines (served by
 * readLine()) and raw byte-chunks (served by readBytes()), each consumed strictly in the order
 * given. This lets ResponseParser::readResponse() be exercised without a real socket.
 */
final class FakeReadOnlyConnection implements ConnectionInterface
{
    /** @param string[] $lines @param string[] $byteChunks */
    public function __construct(
        private array $lines,
        private array $byteChunks = [],
    ) {
    }

    public function connect(): void
    {
    }

    public function isConnected(): bool
    {
        return true;
    }

    public function enableCrypto(): void
    {
    }

    public function write(string $bytes): void
    {
    }

    public function readLine(): string
    {
        if (count($this->lines) === 0) {
            throw new \RuntimeException('FakeReadOnlyConnection: no more canned lines');
        }

        return array_shift($this->lines);
    }

    public function readBytes(int $length): string
    {
        if (count($this->byteChunks) === 0) {
            throw new \RuntimeException('FakeReadOnlyConnection: no more canned byte-chunks');
        }

        $chunk = array_shift($this->byteChunks);

        assertSame($length, strlen($chunk), 'readBytes() length requested must match the canned chunk size');

        return $chunk;
    }

    public function disconnect(): void
    {
    }
}

/**
 * Confirms ResponseParser::readResponse() parses full IMAP responses (tag, status, tokens)
 * correctly, including a FETCH response whose section content is a literal spanning into a
 * following line.
 */
final class ResponseParserTest
{
    public function testTaggedOkCompletion(): void
    {
        $connection = new FakeReadOnlyConnection(['A0001 OK LOGIN completed']);
        $response = (new ResponseParser())->readResponse($connection);

        assertSame('A0001', $response->tag);
        assertSame('OK', $response->status);
        assertSame(['LOGIN', 'completed'], $response->tokens);
        assertTrue($response->isTagged());
        assertTrue($response->isOk());
    }

    public function testTaggedNoCompletion(): void
    {
        $connection = new FakeReadOnlyConnection(['A0002 NO Mailbox already exists']);
        $response = (new ResponseParser())->readResponse($connection);

        assertSame('A0002', $response->tag);
        assertSame('NO', $response->status);
        assertSame(['Mailbox', 'already', 'exists'], $response->tokens);
        assertTrue($response->isTagged());
        assertFalse($response->isOk());
    }

    public function testUntaggedNumberedResponse(): void
    {
        $connection = new FakeReadOnlyConnection(['* 172 EXISTS']);
        $response = (new ResponseParser())->readResponse($connection);

        assertSame('*', $response->tag);
        assertSame(null, $response->status);
        assertSame(['172', 'EXISTS'], $response->tokens);
        assertTrue($response->isUntagged());
    }

    public function testUntaggedSearchWithMultipleNumbers(): void
    {
        $connection = new FakeReadOnlyConnection(['* SEARCH 2 84 882']);
        $response = (new ResponseParser())->readResponse($connection);

        assertSame('*', $response->tag);
        assertSame(null, $response->status);
        assertSame(['SEARCH', '2', '84', '882'], $response->tokens);
    }

    public function testUntaggedListResponse(): void
    {
        $connection = new FakeReadOnlyConnection(['* LIST (\\HasNoChildren) "/" "INBOX"']);
        $response = (new ResponseParser())->readResponse($connection);

        assertSame('*', $response->tag);
        assertSame(null, $response->status);
        assertSame(['LIST', ['\\HasNoChildren'], '/', 'INBOX'], $response->tokens);
    }

    public function testFetchResponseWithLiteralSpanningLine(): void
    {
        // "* 3 FETCH (UID 100 BODY[TEXT] {5}\r\nhello)\r\n" split into the physical lines and
        // byte-chunks a real connection would hand back one at a time: the first line ends in an
        // open literal marker, then the connection yields the literal's exact 5 raw bytes (a
        // literal carries no extra line ending of its own - RFC 3501 section 4.3), then a final
        // line - read normally, right after the literal - that closes the still-open FETCH
        // parenthesis.
        $connection = new FakeReadOnlyConnection(
            lines: ['* 3 FETCH (UID 100 BODY[TEXT] {5}', ')'],
            byteChunks: ['hello'],
        );

        $response = (new ResponseParser())->readResponse($connection);

        assertSame('*', $response->tag);
        assertSame(null, $response->status);
        assertSame(['3', 'FETCH', ['UID', '100', 'BODY[TEXT]', 'hello']], $response->tokens);
    }
}
