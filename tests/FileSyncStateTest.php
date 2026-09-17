<?php

declare(strict_types=1);

use Tehimap\Imap\Sync\FileSyncState;
use Tehimap\Imap\Sync\SyncCursor;

/**
 * Confirms FileSyncState round-trips a saved cursor through a fresh temporary directory, and
 * that loading a never-saved account/folder pair returns null.
 */
final class FileSyncStateTest
{
    private ?string $tempDir = null;

    public function testSaveThenLoadRoundTripsCursor(): void
    {
        $state = new FileSyncState($this->makeTempDir());

        $cursor = new SyncCursor(1234, 999);
        $state->save('account@example.com', 'INBOX', $cursor);

        $loaded = $state->load('account@example.com', 'INBOX');

        assertInstanceOf(SyncCursor::class, $loaded);
        assertSame(1234, $loaded->uidValidity);
        assertSame(999, $loaded->lastUid);
    }

    public function testLoadingUnsavedAccountFolderPairReturnsNull(): void
    {
        $state = new FileSyncState($this->makeTempDir());

        assertSame(null, $state->load('nobody@example.com', 'Archive'));
    }

    public function testDifferentFoldersDoNotCollide(): void
    {
        $state = new FileSyncState($this->makeTempDir());

        $state->save('account@example.com', 'INBOX', new SyncCursor(1, 10));
        $state->save('account@example.com', 'Sent', new SyncCursor(2, 20));

        $inbox = $state->load('account@example.com', 'INBOX');
        $sent = $state->load('account@example.com', 'Sent');

        assertSame(1, $inbox->uidValidity);
        assertSame(10, $inbox->lastUid);
        assertSame(2, $sent->uidValidity);
        assertSame(20, $sent->lastUid);
    }

    public function __destruct()
    {
        if ($this->tempDir !== null) {
            $this->removeDirectory($this->tempDir);
        }
    }

    private function makeTempDir(): string
    {
        if ($this->tempDir !== null) {
            return $this->tempDir;
        }

        $dir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'tehimap-sync-test-' . uniqid();

        $this->tempDir = $dir;

        return $dir;
    }

    private function removeDirectory(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }

        foreach (scandir($dir) ?: [] as $entry) {
            if ($entry === '.' || $entry === '..') {
                continue;
            }

            $path = $dir . DIRECTORY_SEPARATOR . $entry;

            if (is_dir($path)) {
                $this->removeDirectory($path);
            } else {
                @unlink($path);
            }
        }

        @rmdir($dir);
    }
}
