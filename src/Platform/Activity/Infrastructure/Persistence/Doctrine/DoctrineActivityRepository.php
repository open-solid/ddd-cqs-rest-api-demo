<?php

namespace App\Platform\Activity\Infrastructure\Persistence\Doctrine;

use App\Platform\Activity\Domain\Model\Activity;
use App\Platform\Activity\Domain\Repository\ActivityRepository;
use Doctrine\Common\Collections\Criteria;
use Doctrine\ORM\EntityManagerInterface;
use OpenSolid\Core\Domain\Repository\Collection;
use OpenSolid\Core\Infrastructure\Persistence\Doctrine\ORM\LazyCriteriaCollection;

/**
 * The repository does not flush. The command bus of OpenSolid runs each
 * command handler in a Doctrine transaction, and that transaction flushes.
 */
final readonly class DoctrineActivityRepository implements ActivityRepository
{
    public function __construct(
        private EntityManagerInterface $em,
    ) {
    }

    public function add(Activity $activity): void
    {
        $this->em->persist($activity);
    }

    public function ofId(string $id): ?Activity
    {
        return $this->em->find(Activity::class, $id);
    }

    public function search(Criteria $criteria): Collection
    {
        return LazyCriteriaCollection::for($this->em, Activity::class, $criteria);
    }

    public function events(string $text, int $limit): array
    {
        // The text is not a pattern: the `!` removes the function of its `%`, its `_` and its `!`.
        $pattern = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], strtolower($text)).'%';

        /** @var list<string> $events */
        $events = $this->em->createQueryBuilder()
            ->select('a.event')
            ->distinct()
            ->from(Activity::class, 'a')
            ->where("LOWER(a.event) LIKE :pattern ESCAPE '!'")
            ->setParameter('pattern', $pattern)
            ->orderBy('a.event')
            ->setMaxResults($limit)
            ->getQuery()
            ->getSingleColumnResult();

        return $events;
    }
}
