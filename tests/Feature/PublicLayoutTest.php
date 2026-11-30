<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DemoDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicLayoutTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Test portal di bawah butuh akun demo untuk tiap peran.
        $this->seed(DemoDataSeeder::class);
    }

    public function test_public_pages_include_floating_navbar_assets(): void
    {
        foreach ([route('home'), route('program.index'), route('impact')] as $url) {
            $this->get($url)
                ->assertOk()
                ->assertSee('site-header-float')
                ->assertSee('data-nav-hero', false)
                ->assertSee('js/navbar.js');
        }
    }

    public function test_navbar_script_uses_a_small_scroll_threshold(): void
    {
        $script = (string) file_get_contents(public_path('js/navbar.js'));

        // Ambang harus kecil (5-20px) supaya pill muncul hampir langsung.
        $this->assertMatchesRegularExpression('/THRESHOLD\s*=\s*(\d+)/', $script);

        preg_match('/THRESHOLD\s*=\s*(\d+)/', $script, $matches);

        $this->assertGreaterThanOrEqual(5, (int) $matches[1]);
        $this->assertLessThanOrEqual(20, (int) $matches[1]);
    }

    public function test_public_hero_uses_the_same_geometry_as_home(): void
    {
        foreach (['pages/home.css', 'pages/program-index.css', 'pages/program-show.css', 'pages/impact.css'] as $file) {
            $css = (string) file_get_contents(public_path('css/'.$file));

            $this->assertStringContainsString('max(620px, calc(100svh - 96px))', $css, $file.' harus memakai tinggi hero yang sama');
        }
    }

    public function test_portal_and_admin_layouts_use_the_floating_navbar(): void
    {
        $donatur = User::query()->where('email', 'donatur@alamku.test')->firstOrFail();
        $mitra = User::query()->where('email', 'mitra@alamku.test')->firstOrFail();
        $admin = User::query()->where('email', 'admin@alamku.test')->firstOrFail();

        foreach ([[$donatur, route('akun.dashboard')], [$mitra, route('mitra.dashboard')], [$admin, route('admin.dashboard')]] as [$user, $url]) {
            $this->actingAs($user)
                ->get($url)
                ->assertOk()
                ->assertSee('site-header-float is-portal', false)
                ->assertSee('js/navbar.js');
        }
    }

    public function test_navbar_assets_are_cache_busted(): void
    {
        $this->get(route('home'))
            ->assertOk()
            // URL aset diberi versi dari waktu ubah berkas agar browser tidak
            // memakai salinan lama setelah CSS/JS diperbarui.
            ->assertSee('navbar-float.css?v=', false)
            ->assertSee('navbar.js?v=', false);
    }

    public function test_navbar_widens_at_top_then_shrinks_when_scrolled(): void
    {
        $css = (string) file_get_contents(public_path('css/pages/navbar-float.css'));

        // Navbar melebar mengikuti hero saat di atas...
        $this->assertMatchesRegularExpression(
            '/\.site-header-float \.header-inner\s*\{[^}]*width:\s*100%/s',
            $css
        );

        // ...lalu menyusut jadi pill setelah digulir.
        $this->assertMatchesRegularExpression(
            '/\.site-header-float\.is-scrolled \.header-inner\s*\{[^}]*width:\s*fit-content/s',
            $css
        );

        // Portal tetap pill ringkas karena tidak punya hero.
        $this->assertMatchesRegularExpression(
            '/\.site-header-float\.is-portal \.header-inner\s*\{[^}]*width:\s*fit-content/s',
            $css
        );
    }

    public function test_white_hero_navbar_rules_are_limited_to_public_pages(): void
    {
        $css = (string) file_get_contents(public_path('css/pages/navbar-float.css'));

        // Aturan teks putih hanya untuk navbar yang menyatu dengan hero.
        // Kalau ikut aktif di portal, nama "AlamKu" jadi putih di atas pill krem.
        preg_match_all('/\.site-header-float:not\(\.is-scrolled\)[^{]*\{/', $css, $matches);

        $this->assertNotEmpty($matches[0]);

        foreach ($matches[0] as $selector) {
            $this->assertStringContainsString(
                ':not(.is-portal)',
                $selector,
                'Aturan navbar transparan harus mengecualikan portal: '.trim($selector)
            );
        }
    }
}
