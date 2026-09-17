<?php

declare(strict_types=1);

use Tehimap\Imap\Search\SearchQuery;

/**
 * Confirms SearchQuery::build() produces the expected IMAP SEARCH criteria string for a handful
 * of fluent chains.
 */
final class SearchQueryTest
{
    public function testUnseenAlone(): void
    {
        $query = (new SearchQuery())->unseen();

        assertSame('UNSEEN', $query->build());
    }

    public function testUnseenCombinedWithSinceDate(): void
    {
        $date = new DateTimeImmutable('2024-01-01');
        $query = (new SearchQuery())->unseen()->since($date);

        assertSame('UNSEEN SINCE 1-Jan-2024', $query->build());
    }

    public function testFromAndSubjectCombinationWithSpaceQuoted(): void
    {
        $query = (new SearchQuery())
            ->from('boss@example.com')
            ->subject('Quarterly Report');

        assertSame(
            'FROM "boss@example.com" SUBJECT "Quarterly Report"',
            $query->build(),
        );
    }

    public function testOrCombination(): void
    {
        $query = (new SearchQuery())->unseen()->orWhere((new SearchQuery())->flagged());

        assertSame('OR UNSEEN FLAGGED', $query->build());
    }

    public function testOrCombinationParenthesizesMultiCriteriaSide(): void
    {
        $left = (new SearchQuery())->unseen()->from('boss@example.com');
        $right = (new SearchQuery())->seen();

        $query = $left->orWhere($right);

        assertSame('OR (UNSEEN FROM "boss@example.com") SEEN', $query->build());
    }

    public function testEmptyQueryDefaultsToAll(): void
    {
        $query = new SearchQuery();

        assertSame('ALL', $query->build());
    }
}
