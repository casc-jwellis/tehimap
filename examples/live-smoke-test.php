<?php

declare(strict_types=1);

/**
 * Read-only smoke test against a real IMAP account. Reads connection details from
 * config.local.php (gitignored) at the project root. Does not flag, move, expunge, or append
 * anything - just connects, lists mailboxes, and fetches a few unread headers.
 *
 * Usage: php examples/live-smoke-test.php
 */

require __DIR__ . '/../autoload.php';

use Tehimap\Imap\Auth\PlainAuthenticator;
use Tehimap\Imap\Client;
use Tehimap\Imap\Search\SearchQuery;

$config = require __DIR__ . '/../config.local.php';

$authenticator = new PlainAuthenticator($config['username'], $config['password']);
$client = new Client($config['host'], $config['port'], $config['useTls'], $authenticator);

echo "Connecting to {$config['host']}:{$config['port']}...\n";
$client->connect();
echo "Connected. Logging in...\n";
$client->login();
echo "Logged in as {$config['username']}.\n\n";

echo "Capabilities:\n  " . implode(', ', $client->capabilities()) . "\n\n";

$mailboxes = $client->listMailboxes();
echo 'Mailboxes (' . count($mailboxes) . "):\n";
foreach ($mailboxes as $mailbox) {
    echo "  - {$mailbox}\n";
}
echo "\n";

$info = $client->selectMailbox('INBOX');
echo "INBOX selected: {$info->messageCount} messages, {$info->recentCount} recent, "
    . "UIDVALIDITY={$info->uidValidity}, UIDNEXT={$info->uidNext}\n";
echo '  Permanent flags: ' . implode(', ', $info->permanentFlags) . "\n\n";

$status = $client->status('INBOX', ['MESSAGES', 'UNSEEN']);
echo 'STATUS: ' . json_encode($status) . "\n\n";

$uids = $client->search((new SearchQuery())->unseen());
echo 'Unseen UIDs (' . count($uids) . '): ' . implode(', ', $uids) . "\n\n";

if ($uids !== []) {
    $sample = array_slice($uids, 0, 5);
    $messages = $client->fetchHeaders($sample);

    foreach ($messages as $message) {
        $headers = $message->getHeaders();
        echo "----------------------------------------\n";
        echo "UID:     {$message->getUid()}\n";
        echo '  From:    ' . ($headers?->get('From') ?? '(unknown)') . "\n";
        echo '  Subject: ' . ($headers?->get('Subject') ?? '(none)') . "\n";
        echo '  Date:    ' . ($headers?->get('Date') ?? '(none)') . "\n";
        echo '  Flags:   ' . implode(', ', $message->getFlags()) . "\n";
    }
    echo "----------------------------------------\n\n";
} else {
    echo "No unseen messages to sample.\n\n";
}

$client->logout();
echo "Logged out. Smoke test complete.\n";
