<?php

namespace Admin\Tests\Presentation\Dashboard;

use Phem\Test\InteractsWithPhem;
use Admin\Tests\AdminKernelTestCase;

/**
 * Run "make phem" first: the test uses the compiled .phem files.
 */
final class DashboardPageTest extends AdminKernelTestCase
{
    use InteractsWithPhem;

    public function testShowsTheDashboardWithTheMenu(): void
    {
        $this->visit('/')
            ->assertSelectorTextContains('h1', 'Dashboard')
            ->assertSelectorExists('nav a[aria-current="page"][href="/"]')
            ->assertSelectorExists('nav a[href="/products"]:not([aria-current])');
    }
}
