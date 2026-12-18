<?php

namespace App\Tests\Platform\Activity\Domain\Repository;

use App\Platform\Activity\Domain\Model\Activity;
use App\Platform\Activity\Domain\Repository\ActivityRepository;
use Doctrine\Common\Collections\Criteria;
use OpenSolid\Core\Domain\Repository\Collection;
use OpenSolid\Core\Domain\Repository\InMemoryCollection;

/**
 * Replaces the Doctrine repository in the unit tests.
 */
final class InMemoryActivityRepository implements ActivityRepository
{
    /**
     * @var array<string, Activity>
     */
    private array $activities = [];

    public function __construct(Activity ...$activities)
    {
        foreach ($activities as $activity) {
            $this->add($activity);
        }
    }

    public function add(Activity $activity): void
    {
        $this->activities[$activity->id] = $activity;
    }

    public function ofId(string $id): ?Activity
    {
        return $this->activities[$id] ?? null;
    }

    public function search(Criteria $criteria): Collection
    {
        $matches = new InMemoryCollection($this->activities)->matching($criteria);

        return new InMemoryCollection(array_values($matches->toArray()));
    }

    public function events(string $text, int $limit): array
    {
        $events = array_unique(array_map(static fn (Activity $activity): string => $activity->event, array_values($this->activities)));
        $events = array_filter($events, static fn (string $event): bool => str_contains(strtolower($event), strtolower($text)));
        sort($events);

        return \array_slice($events, 0, $limit);
    }

    /**
     * All the activities, for the assertions of a test.
     *
     * @return list<Activity>
     */
    public function all(): array
    {
        return array_values($this->activities);
    }
}
