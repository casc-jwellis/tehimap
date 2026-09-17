<?php

declare(strict_types=1);

use Tehimap\Imap\Protocol\Tag;

/**
 * Confirms Tag::next() returns sequential tags starting at A0001 from a fresh instance.
 */
final class TagTest
{
    public function testSequentialTagsStartAtA0001(): void
    {
        $tag = new Tag();

        assertSame('A0001', $tag->next());
        assertSame('A0002', $tag->next());
        assertSame('A0003', $tag->next());
    }

    public function testFreshInstanceStartsOverAtA0001(): void
    {
        $tag = new Tag();

        assertSame('A0001', $tag->next(), 'a brand new Tag instance must start counting from 1 again');
    }
}
