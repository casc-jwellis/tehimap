<?php

declare(strict_types=1);

/**
 * Example: a cron-style incremental unread-mail scan.
 *
 * Meant to be run periodically (cron, a scheduled task, ...). The first time it runs against a
 * given mailbox - or any time afterwards that the mailbox's UIDVALIDITY has changed, meaning the
 * server rebuilt it - it does a full scan for unseen messages. Every other run, it only asks the
 * server for UIDs past the highest one it already processed, which keeps each run cheap no matter
 * how large the mailbox has grown.
 *
 * Usage: php examples/fetch-unread.php
 */

require __DIR__ . '/../autoload.php';

use Tehimap\Imap\Auth\PlainAuthenticator;
use Tehimap\Imap\Client;
use Tehimap\Imap\Search\SearchQuery;
use Tehimap\Imap\Sync\FileSyncState;
use Tehimap\Imap\Sync\SyncCursor;

// --- Fill these in with real values before running this against an actual account -------------
$host = 'imap.example.com';
$port = 993;
$useTls = true;
$username = 'user@example.com';
$password = 'change-me';
// -------------------------------------------------------------------------------------------------

$mailboxName = 'INBOX';

$authenticator = new PlainAuthenticator($username, $password);
$syncState = new FileSyncState(__DIR__ . '/var/sync-state');

$client = new Client($host, $port, $useTls, $authenticator, $syncState);

$client->connect();
$client->login();

$mailboxInfo = $client->selectMailbox($mailboxName);

$cursor = $syncState->load($username, $mailboxName);

if ($cursor === null || $cursor->uidValidity !== $mailboxInfo->uidValidity) {
    // No cursor yet, or the mailbox was rebuilt server-side (UIDVALIDITY no longer matches):
    // fall back to a full scan for whatever is currently unseen.
    $query = (new SearchQuery())->unseen();
} else {
    // Resume just past the last UID we already processed.
    $query = (new SearchQuery())->uid(($cursor->lastUid + 1) . ':*');
}

$uids = $client->search($query);

if ($uids !== []) {
    $messages = $client->fetchHeaders($uids);

    foreach ($messages as $message) {
        $headers = $message->getHeaders();

        $from = $headers?->get('From') ?? '(unknown sender)';
        $subject = $headers?->get('Subject') ?? '(no subject)';
        $date = $headers?->get('Date') ?? '(no date)';

        echo "From:    {$from}\n";
        echo "Subject: {$subject}\n";
        echo "Date:    {$date}\n";
        echo str_repeat('-', 60) . "\n";
    }
} else {
    echo "No new messages.\n";
}

$highestUidSeen = $uids !== [] ? max($uids) : ($cursor?->lastUid ?? 0);

$syncState->save($username, $mailboxName, new SyncCursor($mailboxInfo->uidValidity, $highestUidSeen));

$client->logout();
