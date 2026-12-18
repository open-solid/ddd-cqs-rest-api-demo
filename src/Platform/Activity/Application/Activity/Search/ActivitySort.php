<?php

namespace App\Platform\Activity\Application\Activity\Search;

/**
 * The value that gives the order of the activities of a search.
 */
enum ActivitySort: string
{
    case Time = 'time';
    case Event = 'event';
}
