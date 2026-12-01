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

        // Ambang masuk harus kecil (8-20px) supaya pill muncul hampir langsung.
        $this->assertMatchesRegularExpression('/ENTER\s*=\s*(\d+)/', $script);
        $this->assertMatchesRegularExpression('/EXIT\s*=\s*(\d+)/', $script);

        preg_match('/ENTER\s*=\s*(\d+)/', $script, $enter);
        preg_match('/EXIT\s*=\s*(\d+)/', $script, $exit);

        $this->assertGreaterThanOrEqual(8, (int) $enter[1]);
        $this->assertLessThanOrEqual(20, (int) $enter[1]);

        // Histeresis: ambang keluar harus lebih kecil dari ambang masuk agar
        // navbar tidak berkedip saat berhenti tepat di batas.
        $this->assertLessThan((int) $enter[1], (int) $exit[1]);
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

        // Lebar diatur lewat max-width dengan nilai px dari JS supaya bisa
        // dianimasikan (width: fit-content tidak bisa diinterpolasi).
        $this->assertMatchesRegularExpression(
            '/\.site-header-float \.header-inner\s*\{[^}]*width:\s*100%[^}]*max-width:\s*var\(--nav-wide/s',
            $css
        );

        // Setelah digulir menyusut jadi pill.
        $this->assertMatchesRegularExpression(
            '/\.site-header-float\.is-scrolled \.header-inner\s*\{[^}]*max-width:\s*var\(--nav-pill/s',
            $css
        );

        // Portal tetap pill ringkas karena tidak punya hero.
        $this->assertMatchesRegularExpression(
            '/\.site-header-float\.is-portal \.header-inner\s*\{[^}]*max-width:\s*min\(/s',
            $css
        );

        // Transisi max-width harus ada agar perubahan terasa halus.
        $this->assertMatchesRegularExpression(
            '/transition:[^;]*max-width\s+[\d.]+s/s',
            $css
        );
    }

    public function test_navbar_script_measures_pill_width_for_animation(): void
    {
        $script = (string) file_get_contents(public_path('js/navbar.js'));

        // JS wajib mengukur lebar pill dan menuliskannya sebagai CSS variable,
        // karena nilai px-lah yang bisa dianimasikan.
        $this->assertStringContainsString('--nav-pill', $script);
        $this->assertStringContainsString('--nav-wide', $script);
    }

    public function test_public_navbar_shows_profile_avatar_instead_of_action_buttons(): void
    {
        $donatur = User::query()->where('email', 'donatur@alamku.test')->firstOrFail();

        $response = $this->actingAs($donatur)->get(route('home'))->assertOk();

        // Avatar profil menggantikan tombol dasbor dan "Keluar".
        $response->assertSee('class="user-chip"', false);
        $response->assertSee('aria-label="Menu akun', false);
        $response->assertSee('js/user-menu.js');

        $this->assertStringNotContainsString(
            '<button class="btn btn-dark" type="submit">Keluar</button>',
            $response->getContent()
        );
    }

    public function test_navbar_has_no_tentang_link(): void
    {
        // "Tentang" dihapus dari navbar karena tidak berguna; bagiannya tetap
        // bisa diakses lewat tautan di footer.
        foreach ([route('home'), route('program.index'), route('impact')] as $url) {
            $response = $this->get($url)->assertOk();

            $nav = $this->navBarHtml((string) $response->getContent());

            $this->assertStringNotContainsString('Tentang', $nav, 'Navbar masih memuat tautan Tentang: '.$url);
        }
    }

    public function test_footer_still_links_to_tentang_section(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('#tentang', false);
    }

    public function test_navbar_menu_is_centered_on_every_page(): void
    {
        $css = (string) file_get_contents(public_path('css/pages/navbar-float.css'));

        // Grid 1fr auto 1fr membuat kolom kiri-kanan sama lebar sehingga menu
        // benar-benar di tengah. Sebelumnya space-between membuat menu bergeser
        // karena logo lebih sempit dari tombol kanan.
        $this->assertMatchesRegularExpression(
            '/\.site-header-float \.header-inner\s*\{[^}]*display:\s*grid[^}]*grid-template-columns:\s*[^;]*auto[^;]*1fr/s',
            $css
        );

        // Padding kiri dan kanan harus sama supaya titik tengahnya tepat.
        $this->assertStringNotContainsString('padding: 6px 7px 6px 14px', $css);
        $this->assertStringNotContainsString('padding: 6px 7px 6px 12px', $css);

        $this->assertMatchesRegularExpression(
            '/\.site-header-float \.nav-links\s*\{[^}]*justify-self:\s*center/s',
            $css
        );
    }

    public function test_mobile_navbar_stays_on_one_row(): void
    {
        $css = (string) file_get_contents(public_path('css/pages/navbar-float.css'));

        // Di layar sempit navbar wajib satu baris: kolom samping memakai
        // max-content (bukan auto yang bisa menyusut jadi 0) dan menu tidak
        // boleh melipat ke baris kedua.
        $this->assertMatchesRegularExpression(
            '/@media \(max-width: 980px\)[\s\S]*?grid-template-columns:\s*max-content\s+minmax\(0,\s*1fr\)\s+max-content/s',
            $css
        );

        $this->assertMatchesRegularExpression(
            '/\.site-header-float \.nav-links\s*\{[^}]*flex-wrap:\s*nowrap/s',
            $css
        );

        $this->assertMatchesRegularExpression(
            '/\.site-header-float \.nav-links > a\s*\{[^}]*flex:\s*0 0 auto/s',
            $css
        );
    }

    public function test_no_ruang_wording_in_the_interface(): void
    {
        $admin = User::query()->where('email', 'admin@alamku.test')->firstOrFail();
        $mitra = User::query()->where('email', 'mitra@alamku.test')->firstOrFail();
        $donatur = User::query()->where('email', 'donatur@alamku.test')->firstOrFail();

        $pages = [
            [null, route('home')],
            [null, route('program.index')],
            [null, route('impact')],
            [null, route('login')],
            [null, route('register')],
            [$donatur, route('akun.dashboard')],
            [$mitra, route('mitra.dashboard')],
            [$admin, route('admin.dashboard')],
        ];

        foreach ($pages as [$user, $url]) {
            $request = $user ? $this->actingAs($user) : $this;

            $response = $request->get($url)->assertOk();

            $this->assertStringNotContainsString(
                'Ruang',
                $response->getContent(),
                'Kata "Ruang" masih muncul di antarmuka: '.$url
            );
        }
    }

    /**
     * Ambil hanya potongan HTML di dalam <nav class="nav-links">.
     */
    private function navBarHtml(string $html): string
    {
        preg_match('/<nav class="nav-links".*?<\/nav>/s', $html, $matches);

        return $matches[0] ?? '';
    }

    public function test_guest_navbar_keeps_login_and_register_buttons(): void
    {
        $response = $this->get(route('home'))->assertOk();

        $response->assertSee('Masuk')
            ->assertSee('Daftar')
            ->assertDontSee('user-chip', false)
            ->assertDontSee('Jadi Donatur');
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
