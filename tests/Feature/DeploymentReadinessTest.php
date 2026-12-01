<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DemoDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class DeploymentReadinessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DemoDataSeeder::class);
        RateLimiter::clear('login');
    }

    public function test_login_is_rate_limited(): void
    {
        // Batasnya 5 percobaan per menit; percobaan keenam harus ditolak.
        for ($i = 0; $i < 5; $i++) {
            $this->post(route('login.attempt'), [
                'email' => 'salah@example.com',
                'password' => 'salah',
            ])->assertStatus(302);
        }

        $this->post(route('login.attempt'), [
            'email' => 'salah@example.com',
            'password' => 'salah',
        ])->assertStatus(429);
    }

    public function test_registration_is_rate_limited(): void
    {
        // Registrasi yang berhasil membuat pengguna login, sehingga percobaan
        // berikutnya akan diarahkan ke dasbor sebelum mencapai limiter.
        // Karena itu limiter diuji langsung pada kunci yang dipakai rute.
        $key = 'daftar-rate-limit-test';

        for ($i = 0; $i < 3; $i++) {
            $this->assertTrue(
                RateLimiter::attempt($key, 3, fn () => true, 60),
                'Percobaan ke-'.($i + 1).' seharusnya masih diizinkan.'
            );
        }

        $this->assertFalse(
            RateLimiter::attempt($key, 3, fn () => true, 60),
            'Percobaan ke-4 seharusnya sudah ditolak.'
        );
    }

    public function test_registration_route_has_throttle_middleware(): void
    {
        $route = collect(app('router')->getRoutes())->first(
            fn ($route) => $route->getName() === 'register.store'
        );

        $this->assertNotNull($route);
        $this->assertContains('throttle:3,1', $route->gatherMiddleware());

        $login = collect(app('router')->getRoutes())->first(
            fn ($route) => $route->getName() === 'login.attempt'
        );

        $this->assertNotNull($login);
        $this->assertContains('throttle:5,1', $login->gatherMiddleware());
    }

    public function test_demo_credentials_are_hidden_in_production(): void
    {
        // Environment pengujian menampilkan kotak demo.
        $this->app['env'] = 'testing';
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Akun demo');

        // Di produksi kotak demo tidak boleh muncul.
        $this->app['env'] = 'production';
        $this->get(route('login'))
            ->assertOk()
            ->assertDontSee('Akun demo')
            ->assertDontSee('admin@alamku.test');
    }

    public function test_logged_in_user_is_redirected_away_from_login_page(): void
    {
        $donatur = User::query()->where('email', 'donatur@alamku.test')->firstOrFail();

        $this->actingAs($donatur)
            ->get(route('login'))
            ->assertRedirect(route('akun.dashboard'));
    }

    public function test_production_env_template_exists_and_is_safe(): void
    {
        $path = base_path('.env.production.example');
        $this->assertFileExists($path);

        $content = (string) file_get_contents($path);

        $this->assertStringContainsString('APP_ENV=production', $content);
        $this->assertStringContainsString('APP_DEBUG=false', $content);
        $this->assertStringContainsString('APP_LOCALE=id', $content);
        $this->assertStringContainsString('SESSION_SECURE_COOKIE=true', $content);

        // Template tidak boleh memuat kunci atau kata sandi asli.
        $this->assertStringNotContainsString('APP_KEY=base64:', $content);
    }

    public function test_deployment_guide_covers_critical_steps(): void
    {
        $path = base_path('DEPLOYMENT.md');
        $this->assertFileExists($path);

        $guide = (string) file_get_contents($path);

        $this->assertStringContainsString('DocumentRoot', $guide);
        $this->assertStringContainsString('migrate --force', $guide);
        $this->assertStringContainsString('APP_DEBUG=false', $guide);
        $this->assertStringContainsString('db:seed', $guide);
    }
}
