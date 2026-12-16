<?php

use OpenSolid\ArchonBundle\Config\Architecture;

/*
 * The modules of the application and the boundaries between them.
 *
 * A module is internal by default. Add an export only when another module
 * needs it. Each export is relative to the module namespace.
 */
return static function (Architecture $architecture): void {
    $architecture
        ->module('Shared.Core')
            ->namespace('App\Shared\Core')
            ->exports('Domain')
        ->module('Store.Product')
            ->namespace('App\Store\Product')
            ->imports('Shared.Core')
            ->exports('Application', 'Domain')
        // The activity log records the domain events of all modules. It uses no module of them.
        ->module('Platform.Activity')
            ->namespace('App\Platform\Activity')
            ->imports(['Shared.Core'])
            ->exports('Application', 'Domain')
        // The kernel contexts: the presentation code of each application.
        ->module('Admin')
            ->namespace('Admin')
            ->imports(['Shared.Core', 'Store.Product', 'Platform.Activity'])
        ->module('Api')
            ->namespace('Api')
            ->imports(['Shared.Core', 'Store.Product'])
        ->preventCircularDependencies()
        ->preventUncoveredServices('App', 'Admin', 'Api')
    ;
};
