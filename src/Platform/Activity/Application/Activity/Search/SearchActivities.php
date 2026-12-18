<?php

namespace App\Platform\Activity\Application\Activity\Search;

use App\Platform\Activity\Domain\Model\Activity;
use App\Shared\Core\Domain\Model\Pagination;
use OpenSolid\Core\Application\Query\Message\Query;
use OpenSolid\Core\Domain\Repository\Paginator;

/**
 * Gives the activities of the log. The default order has the newest activity first.
 *
 * An activity does not change, so the query gives the activities and not a copy of their values.
 *
 * @extends Query<Paginator<Activity>>
 */
final readonly class SearchActivities extends Query
{
    /**
     * @param string|null    $event     the name of the event of the activities, or null for all events
     * @param ActivitySort   $sort      the value that gives the order of the activities
     * @param \SortDirection $direction the direction of the order
     */
    public function __construct(
        public Pagination $pagination = new Pagination(),
        public ?string $event = null,
        public ActivitySort $sort = ActivitySort::Time,
        public \SortDirection $direction = \SortDirection::Descending,
    ) {
    }
}
