<?php

namespace App\Platform\Activity\Application\Activity\Find;

use App\Platform\Activity\Domain\Error\ActivityNotFound;
use App\Platform\Activity\Domain\Model\Activity;
use App\Platform\Activity\Domain\Repository\ActivityRepository;
use OpenSolid\Core\Application\Query\Handler\Attribute\AsQueryHandler;

#[AsQueryHandler]
final readonly class FindActivityHandler
{
    public function __construct(
        private ActivityRepository $activities,
    ) {
    }

    /**
     * @throws ActivityNotFound
     */
    public function __invoke(FindActivity $query): Activity
    {
        return $this->activities->ofId($query->id) ?? throw ActivityNotFound::withId($query->id);
    }
}
