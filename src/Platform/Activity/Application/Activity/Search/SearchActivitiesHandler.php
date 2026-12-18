<?php

namespace App\Platform\Activity\Application\Activity\Search;

use App\Platform\Activity\Domain\Model\Activity;
use App\Platform\Activity\Domain\Repository\ActivityRepository;
use Doctrine\Common\Collections\Criteria;
use OpenSolid\Core\Application\Query\Handler\Attribute\AsQueryHandler;
use OpenSolid\Core\Domain\Repository\Paginator;
use OpenSolid\Core\Domain\Repository\SelectablePaginator;

#[AsQueryHandler]
final readonly class SearchActivitiesHandler
{
    public function __construct(
        private ActivityRepository $activities,
    ) {
    }

    /**
     * @return Paginator<Activity>
     */
    public function __invoke(SearchActivities $query): Paginator
    {
        // The id of an activity is a UUID of version 7, so it gives the order of two activities of the same second.
        // The activities of one event have the newest activity first.
        $criteria = Criteria::create()->orderBy(match ($query->sort) {
            ActivitySort::Time => ['occurredAt' => $query->direction, 'id' => $query->direction],
            ActivitySort::Event => ['event' => $query->direction, 'occurredAt' => \SortDirection::Descending, 'id' => \SortDirection::Descending],
        });

        if (null !== $query->event) {
            $criteria->andWhere(Criteria::expr()->eq('event', $query->event));
        }

        // Without a mapper, the paginator does not know the type of its items.
        /** @var SelectablePaginator<Activity> $activities */
        $activities = new SelectablePaginator(
            $this->activities->search($criteria),
            $query->pagination->page,
            $query->pagination->size,
        );

        return $activities;
    }
}
