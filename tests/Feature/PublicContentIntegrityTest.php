<?php

namespace Tests\Feature;

use App\Models\LaporanLapangan;
use App\Models\PesananAdopsi;
use App\Models\Proyek;
use App\Models\User;
use Database\Seeders\DemoDataSeeder;
use Database\Seeders\KarhutlaFundraisingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicContentIntegrityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DemoDataSeeder::class);
        $this->seed(KarhutlaFundraisingSeeder::class);
    }

    public function test_program_search_matches_tree_type(): void
    {
        $this->get(route('program.index', ['search' => 'mahoni']))
            ->assertOk()
            ->assertSee('Restorasi Hutan Cikole');
    }

    public function test_program_search_matches_location_and_group(): void
    {
        $this->get(route('program.index', ['search' => 'Bandung']))
            ->assertOk()
            ->assertSee('Restorasi Hutan Cikole');

        $this->get(route('program.index', ['search' => 'Rimba Lestari']))
            ->assertOk()
            ->assertSee('Restorasi Hutan Cikole');
    }

    public function test_program_search_still_rejects_unknown_keyword(): void
    {
        $this->get(route('program.index', ['search' => 'zzz-tidak-ada']))
            ->assertOk()
            ->assertSee('Tidak ada program yang cocok');
    }

    public function test_public_program_page_counts_only_verified_reports(): void
    {
        $project = Proyek::query()->where('judul', 'Restorasi Hutan Cikole')->firstOrFail();

        $verified = $project->laporanLapangan()->where('status', 'terverifikasi')->count();
        $draft = $project->laporanLapangan()->where('status', '!=', 'terverifikasi')->count();

        $this->assertGreaterThan(0, $draft);

        $this->get(route('program.show', $project))
            ->assertOk()
            ->assertViewHas('reports', $verified);
    }

    public function test_impact_page_hides_reports_of_unpublished_projects(): void
    {
        $project = Proyek::query()->where('judul', 'Restorasi Hutan Cikole')->firstOrFail();
        $project->forceFill(['status' => 'nonaktif'])->save();

        $this->get(route('impact'))
            ->assertOk()
            ->assertDontSee('Pemantauan blok utara Cikole');
    }

    public function test_impact_page_allocation_includes_relief_line_for_karhutla(): void
    {
        $donatur = User::query()->where('email', 'donatur@alamku.test')->firstOrFail();
        $karhutla = Proyek::query()->where('judul', 'Pulihkan Hutan Terbakar Kalimantan')->firstOrFail();

        PesananAdopsi::query()->create([
            'kode_pesanan' => 'ADP-TEST-KARHUTLA',
            'donatur_id' => $donatur->id,
            'proyek_id' => $karhutla->id,
            'jumlah_bibit' => 0,
            'harga_per_bibit' => 0,
            'total_bayar' => 100000,
            'status' => 'terkonfirmasi',
            'batas_bayar' => now()->addDay(),
            'dikonfirmasi_pada' => now(),
        ]);

        $this->get(route('impact'))
            ->assertOk()
            ->assertSee('Operasional relawan');
    }

    public function test_home_page_ignores_unconfirmed_orders(): void
    {
        $donatur = User::query()->where('email', 'donatur@alamku.test')->firstOrFail();
        $project = Proyek::query()->where('judul', 'Restorasi Hutan Cikole')->firstOrFail();

        $before = PesananAdopsi::query()->where('status', 'terkonfirmasi')->count();

        PesananAdopsi::query()->create([
            'kode_pesanan' => 'ADP-TEST-MENUNGGU',
            'donatur_id' => $donatur->id,
            'proyek_id' => $project->id,
            'jumlah_bibit' => 2,
            'harga_per_bibit' => 25000,
            'total_bayar' => 50000,
            'status' => 'menunggu_pembayaran',
            'batas_bayar' => now()->addDay(),
        ]);

        $this->get(route('home'))
            ->assertOk()
            ->assertViewHas('stats', function (array $stats) use ($before): bool {
                return (int) $stats[2]['value'] === $before;
            });
    }

    public function test_reports_with_relative_photo_path_get_a_public_url(): void
    {
        $report = LaporanLapangan::query()->where('status', 'terverifikasi')->firstOrFail();
        $report->fotoGeotag()->update(['path' => 'uploads/foto-lapangan/contoh.jpg']);

        $this->get(route('impact'))
            ->assertOk()
            ->assertSee('uploads/foto-lapangan/contoh.jpg');
    }

    public function test_impact_allocation_percentages_add_up_to_one_hundred(): void
    {
        $donatur = User::query()->where('email', 'donatur@alamku.test')->firstOrFail();

        // Sisipkan donasi karhutla supaya ringkasan menggabungkan dua profil
        // alokasi (konservasi dan karhutla) sekaligus.
        $karhutla = Proyek::query()->where('judul', 'Pulihkan Hutan Terbakar Kalimantan')->firstOrFail();

        PesananAdopsi::query()->create([
            'kode_pesanan' => 'ADP-TEST-CAMPUR',
            'donatur_id' => $donatur->id,
            'proyek_id' => $karhutla->id,
            'jumlah_bibit' => 1,
            'harga_per_bibit' => 25000,
            'total_bayar' => 33333,
            'status' => 'terkonfirmasi',
            'batas_bayar' => now()->addDay(),
            'dikonfirmasi_pada' => now(),
        ]);

        $this->get(route('impact'))
            ->assertOk()
            ->assertViewHas('allocation', function (array $allocation): bool {
                $percent = array_sum(array_column($allocation, 'percent'));
                $amount = array_sum(array_column($allocation, 'amount'));

                return $percent === 100 && $amount === 33333 + (int) PesananAdopsi::query()
                    ->where('status', 'terkonfirmasi')
                    ->where('kode_pesanan', '!=', 'ADP-TEST-CAMPUR')
                    ->sum('total_bayar');
            });
    }
}
