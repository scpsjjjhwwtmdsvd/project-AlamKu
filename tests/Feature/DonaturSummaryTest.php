<?php

namespace Tests\Feature;

use App\Models\PesananAdopsi;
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
