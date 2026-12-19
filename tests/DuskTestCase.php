<?php

namespace Tests;

use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Facebook\WebDriver\Chrome\ChromeOptions;
use Facebook\WebDriver\Remote\DesiredCapabilities;
use Facebook\WebDriver\Remote\RemoteWebDriver;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Support\Facades\DB;
use Laravel\Dusk\Browser;
use Laravel\Dusk\TestCase as BaseTestCase;
use PHPUnit\Framework\Attributes\BeforeClass;
use RuntimeException;
use Symfony\Component\Process\Process;

/**
 * Dasar semua test browser. Server aplikasi dijalankan otomatis di port sendiri
 * dengan database SQLite sementara, sehingga .env dan database kerja developer
 * tidak pernah dipakai atau dikosongkan oleh test.
 */
abstract class DuskTestCase extends BaseTestCase
{
    use DatabaseTruncation;

    private const HOST = '127.0.0.1';

    private const PORT = 8089;

    private const DRIVER_PORT = 9515;

    /** @var array<int, Process> Proses pendukung per port, hidup sampai semua test selesai. */
    private static array $processes = [];

    /** Role dan permission diisi ulang sebelum setiap test. */
    protected $seeder = RolePermissionSeeder::class;

    #[BeforeClass]
    public static function prepare(): void
    {
        self::useIsolatedEnvironment();
        self::startAppServer();
        self::startOnce(self::DRIVER_PORT, 'ChromeDriver', fn () => static::buildChromeProcess(['--port='.self::DRIVER_PORT]));
    }

    protected function driver(): RemoteWebDriver
    {
        $arguments = [
            '--window-size=1440,1000',
            '--lang=id-ID',
            '--disable-search-engine-choice-screen',
            '--disable-smooth-scrolling',
            '--disable-features=PasswordLeakDetection',
            '--guest',
            // Font eksternal diblokir agar hasil test tidak bergantung internet.
            '--host-resolver-rules=MAP * ~NOTFOUND, EXCLUDE '.self::HOST,
        ];

        if (! $this->hasHeadlessDisabled()) {
            array_push($arguments, '--headless=new', '--disable-gpu');
        }

        $options = (new ChromeOptions())->addArguments($arguments);
        $options->setExperimentalOption('prefs', [
            'credentials_enable_service' => false,
            'profile.password_manager_enabled' => false,
            'profile.password_manager_leak_detection' => false,
        ]);

        return RemoteWebDriver::create(
            'http://'.self::HOST.':'.self::DRIVER_PORT,
            DesiredCapabilities::chrome()->setCapability(
                ChromeOptions::CAPABILITY,
                $options
            )
        );
    }

    protected function userWithRole(string $role): User
    {
        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }

    protected function loginViaForm(Browser $browser, string $email, string $password = 'password123'): void
    {
        $browser->logout()
            ->visit('/login')
            ->waitFor('input[name="email"]')
            ->type('email', $email)
            ->type('password', $password)
            ->click('button[type="submit"]')
            ->waitForLocation('/dashboard');
    }

    protected function setInputValue(Browser $browser, string $selector, string $value): void
    {
        $browser->script([
            sprintf(
                "const el = document.querySelector(%s); if (el) { el.value = %s; el.dispatchEvent(new Event('input', { bubbles: true })); el.dispatchEvent(new Event('change', { bubbles: true })); }",
                json_encode($selector),
                json_encode($value)
            ),
        ]);
    }

    protected function confirmDeleteModal(Browser $browser, string $triggerSelector = '[data-delete-trigger]'): void
    {
        $browser->waitFor($triggerSelector)
            ->click($triggerSelector)
            ->waitFor('#ecofab-delete-modal:not(.hidden)')
            ->click('#ecofab-delete-confirm-btn');
    }

    /** Pengaman: hentikan test sebelum menyentuh database selain milik Dusk. */
    protected function beforeTruncatingDatabase(): void
    {
        $connection = config('database.default');

        if ($connection !== 'sqlite' || config('database.connections.sqlite.database') !== self::databasePath()) {
            throw new RuntimeException(
                "Dusk dihentikan: koneksi database aktif ({$connection}) bukan database test. Jalankan php artisan config:clear."
            );
        }

        // Database sekali pakai: tidak perlu menunggu tulis fisik ke disk.
        DB::statement('PRAGMA synchronous = OFF');
    }

    private static function databasePath(): string
    {
        return sys_get_temp_dir().DIRECTORY_SEPARATOR.'ecofab-dusk.sqlite';
    }

    /** @return array<string, string> */
    private static function environment(): array
    {
        static $key = null;
        $key ??= 'base64:'.base64_encode(random_bytes(32));

        return [
            'APP_ENV' => 'testing',
            'APP_DEBUG' => 'true',
            'APP_KEY' => $key,
            'APP_LOCALE' => 'id',
            'APP_URL' => 'http://'.self::HOST.':'.self::PORT,
            'BCRYPT_ROUNDS' => '4',
            'CACHE_STORE' => 'array',
            'DB_CONNECTION' => 'sqlite',
            'DB_DATABASE' => self::databasePath(),
            'DB_URL' => '',
            'MAIL_MAILER' => 'array',
            'QUEUE_CONNECTION' => 'sync',
            'SESSION_DRIVER' => 'database',
        ];
    }

    private static function useIsolatedEnvironment(): void
    {
        touch(self::databasePath());

        foreach (self::environment() as $name => $value) {
            putenv("{$name}={$value}");
            $_ENV[$name] = $_SERVER[$name] = $value;
        }
    }

    private static function startAppServer(): void
    {
        $root = dirname(__DIR__);

        if (! file_exists($root.'/public/build/manifest.json')) {
            throw new RuntimeException('Aset belum dibangun. Jalankan npm run build sebelum php artisan dusk.');
        }

        // php -S dipakai langsung karena "artisan serve" membaca ulang .env developer.
        self::startOnce(self::PORT, 'Server aplikasi', fn () => new Process(
            [
                PHP_BINARY, ...self::opcacheOptions(), '-S', self::HOST.':'.self::PORT,
                $root.'/vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php',
            ],
            $root.'/public',
            self::environment(),
        ));
    }

    /**
     * Aktifkan OPcache untuk server test bila tersedia tetapi belum aktif di php.ini.
     *
     * @return list<string>
     */
    private static function opcacheOptions(): array
    {
        $library = ini_get('extension_dir').DIRECTORY_SEPARATOR.(PHP_OS_FAMILY === 'Windows' ? 'php_opcache.dll' : 'opcache.so');

        return extension_loaded('Zend OPcache') || ! file_exists($library) ? [] : ['-d', 'zend_extension=opcache'];
    }

    /** @param callable(): Process $make */
    private static function startOnce(int $port, string $label, callable $make): void
    {
        if (isset(self::$processes[$port]) && self::$processes[$port]->isRunning()) {
            return;
        }

        // Proses dari run sebelumnya bisa butuh beberapa detik untuk benar-benar tertutup.
        $deadline = microtime(true) + 10;

        while (self::portIsOpen($port) && microtime(true) < $deadline) {
            usleep(200_000);
        }

        if (self::portIsOpen($port)) {
            throw new RuntimeException("Port {$port} untuk {$label} sedang dipakai program lain. Tutup dulu sebelum menjalankan Dusk.");
        }

        $process = $make();
        $process->setTimeout(null);
        $process->disableOutput();
        $process->start();
        self::$processes[$port] = $process;
        register_shutdown_function(static fn () => $process->stop(3));

        $deadline = microtime(true) + 20;

        while (! self::portIsOpen($port)) {
            if (! $process->isRunning() || microtime(true) > $deadline) {
                throw new RuntimeException("{$label} untuk Dusk gagal dijalankan di port {$port}.");
            }

            usleep(100_000);
        }
    }

    private static function portIsOpen(int $port): bool
    {
        $socket = @fsockopen(self::HOST, $port, $code, $message, 0.5);

        if ($socket === false) {
            return false;
        }

        fclose($socket);

        return true;
    }
}
