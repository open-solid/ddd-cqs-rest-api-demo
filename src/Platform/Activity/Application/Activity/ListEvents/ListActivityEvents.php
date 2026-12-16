<?php

namespace App\Platform\Activity\Application\Activity\ListEvents;

use OpenSolid\Core\Application\Query\Message\Query;

/**
 * Gives the names of the events of the log, one time each, in the order of the alphabet.
 *
 * @extends Query<list<string>>
 */
final readonly class ListActivityEvents extends Query
{
}
