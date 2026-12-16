<?php

namespace App\Platform\Activity\Application\Activity\ListEvents;

use App\Platform\Activity\Domain\Repository\ActivityRepository;
use OpenSolid\Core\Application\Query\Handler\Attribute\AsQueryHandler;

#[AsQueryHandler]
final readonly class ListActivityEventsHandler
{
    public function __construct(
        private ActivityRepository $activities,
    ) {
    }

    /**
     * @return list<string>
     */
    public function __invoke(ListActivityEvents $query): array
    {
        return $this->activities->events();
    }
}
