<?php

namespace Admin\Activity\Presentation\Services;

use App\Platform\Activity\Application\Activity\Find\FindActivity;
use App\Platform\Activity\Domain\Error\ActivityNotFound;
use App\Platform\Activity\Domain\Model\Activity;
use OpenSolid\Core\Application\Query\Bus\QueryBus;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Finds the activity of a URL. The id comes from the user, so an activity that the log does not
 * have gives a 404 page.
 */
final readonly class ActivityLookup
{
    public function __construct(
        private QueryBus $queryBus,
    ) {
    }

    /**
     * @throws NotFoundHttpException
     */
    public function find(string $id): Activity
    {
        try {
            return $this->queryBus->ask(new FindActivity($id));
        } catch (ActivityNotFound $e) {
            throw new NotFoundHttpException($e->getMessage(), $e);
        }
    }
}
