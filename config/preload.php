<?php

// Each kernel context has its own cache directory: var/cache/<context>/prod.
$context = $_SERVER['APP_CONTEXT'] ?? '*';

foreach (glob(dirname(__DIR__).'/var/cache/'.(is_string($context) ? $context : '*').'/prod/*.preload.php') ?: [] as $file) {
    require $file;
}
