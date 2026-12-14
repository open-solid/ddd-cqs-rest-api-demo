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
        ->preventCircularDependencies()
        ->preventUncoveredServices('App')
    ;
};
