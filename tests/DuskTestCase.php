<?php

namespace Tests;

use App\Models\User;
use Facebook\WebDriver\Chrome\ChromeOptions;
use Facebook\WebDriver\Remote\DesiredCapabilities;
use Facebook\WebDriver\Remote\RemoteWebDriver;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Laravel\Dusk\Browser;
use Laravel\Dusk\TestCase as BaseTestCase;
use PHPUnit\Framework\Attributes\BeforeClass;
use RuntimeException;

abstract class DuskTestCase extends BaseTestCase
{
    #[BeforeClass]
    public static function prepare(): void
    {
        if (! getenv('ECOFAB_DUSK_DATABASE') || ! getenv('ECOFAB_DUSK_DRIVER_PORT')) {
            throw new RuntimeException('Run these tests with php tests/Browser/run.php.');
        }

        static::startChromeDriver(['--port='.getenv('ECOFAB_DUSK_DRIVER_PORT')]);
    }

    protected function setUp(): void
    {
        parent::setUp();

        if (! app()->environment('testing') || config('database.default') !== 'sqlite'
            || config('database.connections.sqlite.database') !== getenv('ECOFAB_DUSK_DATABASE')
            || config('database.connections.sqlite.url')) {
            throw new RuntimeException('Dusk requires the isolated SQLite database from tests/Browser/run.php.');
        }

        foreach ([Browser::$storeScreenshotsAt, Browser::$storeConsoleLogAt, Browser::$storeSourceAt] as $directory) {
            File::ensureDirectoryExists($directory);
        }
    }

    protected function driver(): RemoteWebDriver
    {
        $options = (new ChromeOptions())->addArguments(['--headless=new', '--window-size=1440,1000']);

        return RemoteWebDriver::create(
            'http://127.0.0.1:'.getenv('ECOFAB_DUSK_DRIVER_PORT'),
            DesiredCapabilities::chrome()->setCapability(ChromeOptions::CAPABILITY, $options),
        );
    }

    protected function signIn(Browser $browser, string $role): void
    {
        $password = Str::random(32);
        $user = User::factory()->create(['password' => $password])->assignRole($role);

        $browser->visitRoute('login')
            ->type('email', $user->email)
            ->type('password', $password)
            ->press('button[type="submit"]')
            ->waitForRoute('dashboard');
    }
}
