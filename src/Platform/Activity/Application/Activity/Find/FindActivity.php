<?php

namespace App\Platform\Activity\Application\Activity\Find;

use App\Platform\Activity\Domain\Model\Activity;
use OpenSolid\Core\Application\Query\Message\Query;

/**
 * Gives one activity of the log.
 *
 * @extends Query<Activity>
 */
final readonly class FindActivity extends Query
{
    /**
     * @param string $id the id of the activity, which is the id of its domain event
     */
    public function __construct(
        public string $id,
    ) {
    }
}
