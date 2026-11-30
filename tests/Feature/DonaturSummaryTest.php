<?php

namespace Tests\Feature;

use App\Models\PesananAdopsi;
use App\Models\Pohon;
use App\Models\Proyek;
use App\Models\User;
use Database\Seeders\DemoDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DonaturSummaryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DemoDataSeeder::class);
    }

    public function test_finished_project_page_is_public_but_closed_for_adoption(): void
    {
        $project = Proyek::query()->where('judul', 'Restorasi Hutan Cikole')->firstOrFail();
        $project->forceFill(['status' => 'selesai'])->save();

        // Halaman Dampak menautkan proyek selesai, jadi halamannya wajib ada.
        $this->get(route('program.show', $project))
            ->assertOk()
            ->assertSee('Program sudah selesai.')
            ->assertViewHas('canAdopt', false);
    }

    public function test_draft_project_page_still_returns_not_found(): void
    {
        $project = Proyek::query()->firstOrFail();
        $project->forceFill(['status' => 'draf'])->save();

        $this->get(route('program.show', $project))->assertNotFound();
    }

    public function test_admin_cannot_keep_planting_data_on_unplanted_tree(): void
    {
        $admin = User::query()->where('email', 'admin@alamku.test')->firstOrFail();
        $tree = Pohon::query()->firstOrFail();

        $this->actingAs($admin)->put(route('pohon.update', $tree), [
            'kode_pohon' => $tree->kode_pohon,
            'pesanan_id' => $tree->pesanan_id,
            'donatur_id' => $tree->donatur_id,
            'proyek_id' => $tree->proyek_id,
            'status_kesehatan' => 'belum_ditanam',
            'tanggal_tanam' => '2026-11-01',
            'latitude' => '-6.8',
            'longitude' => '107.6',
        ])->assertRedirect();

        $tree->refresh();

        $this->assertSame('belum_ditanam', $tree->status_kesehatan);
        $this->assertNull($tree->tanggal_tanam);
        $this->assertNull($tree->latitude);
        $this->assertNull($tree->longitude);
    }

    public function test_cancelled_order_does_not_count_as_contribution(): void
    {
        $donatur = User::query()->where('email', 'donatur@alamku.test')->firstOrFail();
        $project = Proyek::query()->firstOrFail();

        $confirmed = (int) PesananAdopsi::query()
            ->where('donatur_id', $donatur->id)
            ->where('status', 'terkonfirmasi')
            ->sum('total_bayar');

        PesananAdopsi::query()->create([
            'kode_pesanan' => 'ADP-TEST-BATAL',
            'donatur_id' => $donatur->id,
            'proyek_id' => $project->id,
            'jumlah_bibit' => 10,
            'harga_per_bibit' => 25000,
            'total_bayar' => 250000,
            'status' => 'dibatalkan',
            'batas_bayar' => now()->subDay(),
        ]);

        $this->actingAs($donatur)
            ->get(route('akun.dashboard'))
            ->assertOk()
            ->assertViewHas('stats', fn (array $stats): bool => $stats['contribution'] === $confirmed);
    }
}
