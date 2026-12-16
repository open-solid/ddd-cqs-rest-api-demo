<?php

namespace Admin\Tests\Activity\Presentation\Services;

use Admin\Activity\Presentation\Services\ActivityLookup;
use App\Platform\Activity\Application\Activity\Find\FindActivity;
use App\Platform\Activity\Application\Activity\Find\FindActivityHandler;
use App\Platform\Activity\Domain\Error\ActivityNotFound;
use App\Tests\Platform\Activity\Domain\Model\ActivityMother;
use App\Tests\Platform\Activity\Domain\Repository\InMemoryActivityRepository;
use OpenSolid\Bus\Handler\HandlersLocator;
use OpenSolid\Bus\Middleware\HandlingMiddleware;
use OpenSolid\Bus\NativeMessageBus;
use OpenSolid\Core\Infrastructure\Bus\Query\NativeQueryBus;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

final class ActivityLookupTest extends TestCase
{
    private InMemoryActivityRepository $activities;
    private ActivityLookup $lookup;

    protected function setUp(): void
    {
        $this->activities = new InMemoryActivityRepository();
        $handler = new FindActivityHandler($this->activities);
        // The query bus of the application, with one handler in place of the handlers of the container.
        $this->lookup = new ActivityLookup(new NativeQueryBus(new NativeMessageBus([
            new HandlingMiddleware(new HandlersLocator([FindActivity::class => [$handler]])),
        ])));
    }

    public function testFindsTheActivityOfAnId(): void
    {
        $activity = ActivityMother::record();
        $this->activities->add($activity);

        self::assertSame($activity, $this->lookup->find($activity->id));
    }

    public function testAnActivityThatTheLogDoesNotHaveIsNotFound(): void
    {
        $id = ActivityMother::id();

        try {
            $this->lookup->find($id);
            self::fail('The lookup found an activity that the log does not have.');
        } catch (NotFoundHttpException $e) {
            self::assertEquals(ActivityNotFound::withId($id), $e->getPrevious());
            self::assertSame(ActivityNotFound::withId($id)->getMessage(), $e->getMessage());
        }
    }
}
