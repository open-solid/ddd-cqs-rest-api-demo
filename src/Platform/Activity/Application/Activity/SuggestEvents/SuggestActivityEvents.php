<?php

namespace App\Platform\Activity\Application\Activity\SuggestEvents;

use OpenSolid\Core\Application\Query\Message\Query;

/**
 * Gives the names of the events of the log that have a text in their name, one time each, in the
 * order of the alphabet. The case of the letters makes no difference.
 *
 * The query gives some names only, so a filter can suggest the events of a long log.
 *
 * @extends Query<list<string>>
 */
final readonly class SuggestActivityEvents extends Query
{
    /** The default of the largest number of names. */
    public const int LIMIT = 10;

    /**
     * @param string $text  the text that each name has
     * @param int    $limit the largest number of names
     */
    public function __construct(
        public string $text,
        public int $limit = self::LIMIT,
    ) {
    }
}
