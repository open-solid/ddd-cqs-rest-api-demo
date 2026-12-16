<?php

namespace App\Platform\Activity\Application\Activity\Record;

use App\Platform\Activity\Domain\Model\Activity;
use App\Platform\Activity\Domain\Repository\ActivityRepository;
use OpenSolid\Core\Application\Command\Handler\Attribute\AsCommandHandler;

#[AsCommandHandler]
final readonly class RecordActivityHandler
{
    public function __construct(
        private ActivityRepository $activities,
    ) {
    }

    public function __invoke(RecordActivity $command): void
    {
        // Messenger can give one event to its subscriber more than one time.
        if (null !== $this->activities->ofId($command->id)) {
            return;
        }

        $this->activities->add(new Activity(
            $command->id,
            $command->event,
            $command->payload,
            $command->occurredAt,
        ));
    }
}
