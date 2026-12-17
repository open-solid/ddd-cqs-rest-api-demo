<?php

use OpenSolid\ArchonBundle\Config\Architecture;

/*
 * The layers of the application and the rules between them.
 *
 * Archon checks the services of the container. It checks the concrete service
 * behind an alias, such as the Doctrine repository behind a repository
 * interface.
 *
 * A module is the namespace before a layer, such as App\Store\Product. The
 * layers of the modules are isolated: a layer uses the layers of its own
 * module only. Give the full namespace of a layer of another module to use it.
 */
return static function (Architecture $architecture): void {
    $architecture
        ->layer('Domain')->isolated()
            ->canUse('App\Shared\Core\Domain')
        
        ->layer('Application')->isolated()
            ->canUse(['Domain', 'Infrastructure', 'App\Shared\Core\Domain'])
        
        ->layer('Infrastructure')->isolated()
            ->canUse(['Domain', 'App\Shared\Core\Domain', 'OpenSolid\Core'])
        
        ->layer('Presentation')
            ->canUse(['Application', 'Domain', 'OpenSolid'])
        
        ->layer('OpenSolid')
            ->namespace('OpenSolid\Core')
        
        ->preventCircularDependencies()
        ->preventUncoveredServices('App', 'Admin', 'Api')
    ;
};
