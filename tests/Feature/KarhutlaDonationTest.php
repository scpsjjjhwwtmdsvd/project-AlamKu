<?php

namespace Tests\Feature;

use App\Models\PesananAdopsi;
use App\Models\Pohon;
use App\Models\Proyek;
use App\Models\User;
use Database\Seeders\DemoDataSeeder;
use Database\Seeders\KarhutlaFundraisingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KarhutlaDonationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DemoDataSeeder::class);
        $this->seed(KarhutlaFundraisingSeeder::class);
    }

    private function user(string $email): User
    {
        return User::query()->where('email', $email)->firstOrFail();
    }

    private function karhutlaProject(): Proyek
    {
        return Proyek::query()->where('judul', 'Pulihkan Hutan Terbakar Kalimantan')->firstOrFail();
    }

    public function test_karhutla_program_renders_nominal_only(): void
    {
        $donatur = $this->user('donatur@alamku.test');

        $this->actingAs($donatur)
            ->get(route('program.show', $this->karhutlaProject()))
            ->assertOk()
            ->assertSee('data-adopt-operasional', false)
            ->assertSee('Operasional relawan')
            ->assertSee('name="mode" value="nominal"', false);
    }

    public function test_karhutla_cannot_use_a_package(): void
    {
        $donatur = $this->user('donatur@alamku.test');

        $response = $this->actingAs($donatur)->post(route('program.adopt', $this->karhutlaProject()), [
            'paket' => 'starter',
            'metode' => 'qris',
        ]);

        $response->assertSessionHasErrors('mode');
    }

    public function test_karhutla_operational_donation_has_no_trees(): void
    {
        $donatur = $this->user('donatur@alamku.test');
        $project = $this->karhutlaProject();

        $this->actingAs($donatur)->post(route('program.adopt', $project), [
            'mode' => 'nominal',
            'nominal' => 100000,
            'operasional_semua' => 1,
            'metode' => 'qris',
        ])->assertRedirect();

        $order = PesananAdopsi::query()
            ->where('donatur_id', $donatur->id)
            ->where('proyek_id', $project->id)
            ->latest('id')
            ->firstOrFail();

        $this->assertSame(0, $order->jumlah_bibit);
        $this->assertSame(100000, $order->total_bayar);

        $meta = $order->pembayaran()->firstOrFail()->data_respons_gateway;

        $this->assertTrue($meta['operasional']);
        $this->assertSame('karhutla', $meta['tipe']);
        $this->assertSame(0, Pohon::query()->where('pesanan_id', $order->id)->count());
        $this->assertSame(0, (int) $project->fresh()->bibit_dipesan);
    }

    public function test_karhutla_regular_nominal_has_trees_and_relief_allocation(): void
    {
        $donatur = $this->user('donatur@alamku.test');
        $project = $this->karhutlaProject();

        $this->actingAs($donatur)->post(route('program.adopt', $project), [
            'mode' => 'nominal',
            'nominal' => 100000,
            'metode' => 'qris',
        ])->assertRedirect();

        $order = PesananAdopsi::query()
            ->where('donatur_id', $donatur->id)
            ->where('proyek_id', $project->id)
            ->latest('id')
            ->firstOrFail();

        $this->assertSame(4, $order->jumlah_bibit);
        $this->assertSame(25000, $order->harga_per_bibit);
        $this->assertSame(100000, $order->total_bayar);

        $allocation = $order->pembayaran()->firstOrFail()->data_respons_gateway['alokasi'];
        $labels = array_column($allocation, 'label');

        $this->assertContains('Operasional relawan', $labels);
        $this->assertSame(4, Pohon::query()->where('pesanan_id', $order->id)->count());
        $this->assertSame(4, (int) $project->fresh()->bibit_dipesan);
    }
}
