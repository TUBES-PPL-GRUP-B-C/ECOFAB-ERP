<?php

namespace Tests\Browser;

use Illuminate\Foundation\Testing\DatabaseTruncation;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class ExampleTest extends DuskTestCase
{
    use DatabaseTruncation;

    /**
     * Verifikasi halaman login utama EcoFab ERP dapat diakses melalui browser.
     */
    public function test_login_page_renders_properly(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->visit('/login')
                ->waitForText('Masuk ke Portal Internal')
                ->assertSee('EcoFab ERP')
                ->assertSee('Masuk ke Portal Internal');
        });
    }
}
