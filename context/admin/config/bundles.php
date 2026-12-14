<?php

// The bundles of the admin context only. config/bundles.php has the bundles of all contexts.
return [
    Symfony\Bundle\TwigBundle\TwigBundle::class => ['all' => true],
    Symfony\UX\StimulusBundle\StimulusBundle::class => ['all' => true],
    Symfonycasts\TailwindBundle\SymfonycastsTailwindBundle::class => ['all' => true],
    Phem\PhemBundle::class => ['all' => true],
];
