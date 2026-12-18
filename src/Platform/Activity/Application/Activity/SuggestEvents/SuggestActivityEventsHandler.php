<?php

namespace App\Platform\Activity\Application\Activity\SuggestEvents;

use App\Platform\Activity\Domain\Repository\ActivityRepository;
use OpenSolid\Core\Application\Query\Handler\Attribute\AsQueryHandler;

#[AsQueryHandler]
final readonly class SuggestActivityEventsHandler
{
    public function __construct(
        private ActivityRepository $activities,
    ) {
    }

    /**
     * @return list<string>
     */
    public function __invoke(SuggestActivityEvents $query): array
    {
        return $this->activities->events($query->text, $query->limit);
    }
}
