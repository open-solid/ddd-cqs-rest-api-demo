<?php

namespace App\Platform\Activity\Domain\Repository;

use App\Platform\Activity\Domain\Model\Activity;
use Doctrine\Common\Collections\Criteria;
use OpenSolid\Core\Domain\Repository\Collection;

/**
 * The activity log. It has no remove(): an activity stays in the log.
 */
interface ActivityRepository
{
    public function add(Activity $activity): void;

    public function ofId(string $id): ?Activity;

    /**
     * @return Collection<int, Activity>
     */
    public function search(Criteria $criteria): Collection;

    /**
     * The names of the events of the log that have the text in their name, one time each, in the
     * order of the alphabet. The case of the letters makes no difference.
     *
     * @param int $limit the largest number of names
     *
     * @return list<string>
     */
    public function events(string $text, int $limit): array;
}
