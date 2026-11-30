<?php

namespace Tests\Feature;

use App\Models\FotoGeotag;
use App\Models\JenisPohon;
use App\Models\KelompokTani;
use App\Models\LaporanLapangan;
use App\Models\LokasiHutan;
use App\Models\PesananAdopsi;
use App\Models\Pohon;
use App\Models\Proyek;
use App\Models\User;
use Database\Seeders\DemoDataSeeder;
use Database\Seeders\KarhutlaFundraisingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class MitraAndAdminFeaturesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DemoDataSeeder::class);
    }

    private function user(string $email): User
    {
        return User::query()->where('email', $email)->firstOrFail();
    }

    private function png(): UploadedFile
    {
        $binary = base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+ip1sAAAAASUVORK5CYII='
        );

        return UploadedFile::fake()->createWithContent('foto.png', $binary);
    }

    public function test_karhutla_fundraising_programs_appear_on_public_pages(): void
    {
        $this->seed(KarhutlaFundraisingSeeder::class);

        $this->assertSame(
            4,
            Proyek::query()->where('judul', 'like', 'Pulihkan Hutan Terbakar%')->count()
        );

        $this->get('/')
            ->assertOk()
            ->assertSee('Penggalangan dana karhutla')
            ->assertSee('Pulihkan Hutan Terbakar Kalimantan')
            ->assertSee('Pulihkan Hutan Terbakar Papua');

        $this->get('/program')
            ->assertOk()
            ->assertSee('Pulihkan Hutan Terbakar Sumatra')
            ->assertSee('Pulihkan Hutan Terbakar Sulawesi');
    }

    public function test_mitra_can_submit_a_new_project_as_draft(): void
    {
        $mitra = $this->user('mitra@alamku.test');
        $kelompok = $mitra->kelompokTani;
        $location = LokasiHutan::query()->where('kelompok_tani_id', $kelompok->id)->firstOrFail();
        $species = JenisPohon::query()->firstOrFail();

        $this->actingAs($mitra)
            ->get(route('mitra.projects.create'))
            ->assertOk()
            ->assertSee('Ajukan proyek baru')
            ->assertSee('Proyek baru berstatus');

        $response = $this->actingAs($mitra)->post(route('mitra.projects.store'), [
            'lokasi_hutan_id' => $location->id,
            'jenis_pohon_id' => $species->id,
            'judul' => 'Proyek Uji Mitra',
            'deskripsi' => 'Deskripsi proyek uji.',
            'target_ekologi' => 'Target ekologi proyek uji.',
            'biaya_per_bibit' => 25000,
            'kuota_bibit' => 100,
            'tanggal_mulai_tanam' => '2026-12-01',
            'tanggal_selesai_tanam' => '2027-06-01',
        ]);

        $project = Proyek::query()->where('judul', 'Proyek Uji Mitra')->firstOrFail();

        $response->assertRedirect(route('mitra.projects.show', $project));
        $this->assertSame('draf', $project->status);
        $this->assertSame($kelompok->id, $project->kelompok_tani_id);
        $this->assertSame(0, (int) $project->bibit_dipesan);
    }

    public function test_mitra_cannot_activate_their_own_draft_project(): void
    {
        $mitra = $this->user('mitra@alamku.test');
        $kelompok = $mitra->kelompokTani;
        $location = LokasiHutan::query()->where('kelompok_tani_id', $kelompok->id)->firstOrFail();
        $species = JenisPohon::query()->firstOrFail();

        $project = Proyek::create([
            'lokasi_hutan_id' => $location->id,
            'kelompok_tani_id' => $kelompok->id,
            'jenis_pohon_id' => $species->id,
            'judul' => 'Draf Tidak Boleh Aktif',
            'deskripsi' => 'Draf.',
            'target_ekologi' => 'Target.',
            'biaya_per_bibit' => 25000,
            'kuota_bibit' => 10,
            'bibit_dipesan' => 0,
            'tanggal_mulai_tanam' => '2026-12-01',
            'tanggal_selesai_tanam' => '2027-06-01',
            'status' => 'draf',
        ]);

        $this->actingAs($mitra)
            ->put(route('mitra.projects.status', $project), ['status' => 'aktif'])
            ->assertSessionHas('error');

        $this->assertSame('draf', $project->fresh()->status);
    }

    public function test_mitra_can_open_project_detail_and_update_process_status(): void
    {
        $mitra = $this->user('mitra@alamku.test');
        $project = Proyek::query()->firstOrFail();

        $this->actingAs($mitra)
            ->get(route('mitra.projects.show', $project))
            ->assertOk()
            ->assertSee('Rincian dana')
            ->assertSee('Notifikasi donasi');

        $this->actingAs($mitra)
            ->put(route('mitra.projects.status', $project), ['status' => 'selesai'])
            ->assertRedirect();

        $this->assertSame('selesai', $project->fresh()->status);
    }

    public function test_mitra_can_update_tree_health_status(): void
    {
        $mitra = $this->user('mitra@alamku.test');
        $tree = Pohon::query()->firstOrFail();

        $this->actingAs($mitra)
            ->put(route('mitra.trees.status', $tree), ['status_kesehatan' => 'perlu_penyulaman'])
            ->assertRedirect();

        $this->assertSame('perlu_penyulaman', $tree->fresh()->status_kesehatan);
    }

    public function test_mitra_can_edit_condition_on_a_draft_report(): void
    {
        $mitra = $this->user('mitra@alamku.test');
        $report = LaporanLapangan::query()->where('status', 'draft')->firstOrFail();

        $this->actingAs($mitra)
            ->get(route('mitra.reports.edit', $report))
            ->assertOk()
            ->assertSee('Perbarui kabar lapangan');

        $this->actingAs($mitra)
            ->put(route('mitra.reports.update', $report), [
                'proyek_id' => $report->proyek_id,
                'pohon_id' => $report->pohon_id,
                'judul' => $report->judul,
                'deskripsi' => $report->deskripsi,
                'kondisi' => 'kritis',
                'tinggi_cm' => $report->tinggi_cm,
                'diameter_cm' => $report->diameter_cm,
                'tanggal_laporan' => $report->tanggal_laporan->format('Y-m-d'),
            ])
            ->assertRedirect(route('mitra.reports'));

        $this->assertSame('kritis', $report->fresh()->kondisi);
    }

    public function test_mitra_cannot_edit_a_verified_report(): void
    {
        $mitra = $this->user('mitra@alamku.test');
        $report = LaporanLapangan::query()->where('status', 'terverifikasi')->firstOrFail();

        $this->actingAs($mitra)
            ->get(route('mitra.reports.edit', $report))
            ->assertForbidden();
    }

    public function test_mitra_dashboard_shows_donation_notifications_and_fund_details(): void
    {
        $mitra = $this->user('mitra@alamku.test');

        $this->actingAs($mitra)
            ->get(route('mitra.dashboard'))
            ->assertOk()
            ->assertSee('Donasi yang sudah dibayar')
            ->assertSee('Rincian dana proyek')
            ->assertSee('Dana diterima');
    }

    public function test_donatur_sees_qris_code_location_and_weather_disclaimer(): void
    {
        $donatur = $this->user('donatur@alamku.test');
        $project = Proyek::query()->firstOrFail();

        $this->actingAs($donatur)
            ->get(route('program.show', $project))
            ->assertOk()
            ->assertSee('Pindai kode QRIS')
            ->assertSee('QRIS Simulasi')
            ->assertSee('Catatan risiko cuaca')
            ->assertSee('tidak dapat direfund')
            ->assertSee('Alamat');
    }

    public function test_admin_can_upload_a_kelompok_tani_profile_photo(): void
    {
        $admin = $this->user('admin@alamku.test');
        $kelompok = KelompokTani::query()->firstOrFail();

        $response = $this->actingAs($admin)->put(route('kelompok-tani.update', $kelompok), [
            'pengguna_id' => $kelompok->pengguna_id,
            'nama_kelompok' => $kelompok->nama_kelompok,
            'provinsi' => $kelompok->provinsi,
            'kabupaten' => $kelompok->kabupaten,
            'desa' => $kelompok->desa,
            'nomor_legalitas' => $kelompok->nomor_legalitas,
            'terverifikasi' => $kelompok->terverifikasi ? 1 : 0,
            'deskripsi' => $kelompok->deskripsi,
            'foto_profil' => $this->png(),
        ]);

        $response->assertRedirect();

        $path = $kelompok->fresh()->foto_profil;

        $this->assertStringStartsWith('uploads/kelompok-tani/', $path);
        $this->assertFileExists(public_path($path));
    }

    public function test_admin_can_upload_a_geotag_photo_instead_of_a_url(): void
    {
        $admin = $this->user('admin@alamku.test');
        $foto = FotoGeotag::query()->firstOrFail();

        $response = $this->actingAs($admin)->put(route('foto-geotag.update', $foto), [
            'laporan_lapangan_id' => $foto->laporan_lapangan_id,
            'pohon_id' => $foto->pohon_id,
            'latitude' => $foto->latitude,
            'longitude' => $foto->longitude,
            'altitude' => $foto->altitude,
            'captured_at' => $foto->captured_at?->format('Y-m-d\TH:i'),
            'keterangan' => $foto->keterangan,
            'path' => $this->png(),
        ]);

        $response->assertRedirect();

        $path = $foto->fresh()->path;

        $this->assertStringStartsWith('uploads/foto-geotag/', $path);
        $this->assertFileExists(public_path($path));
    }

    public function test_mitra_can_update_profile_and_upload_a_photo(): void
    {
        $mitra = $this->user('mitra@alamku.test');
        $kelompok = $mitra->kelompokTani;

        $response = $this->actingAs($mitra)->put(route('mitra.profile.update'), [
            'name' => 'Mitra Diperbarui',
            'email' => $mitra->email,
            'phone' => '081234567890',
            'nama_kelompok' => $kelompok->nama_kelompok,
            'provinsi' => $kelompok->provinsi,
            'kabupaten' => $kelompok->kabupaten,
            'desa' => $kelompok->desa,
            'nomor_legalitas' => $kelompok->nomor_legalitas,
            'deskripsi' => 'Profil mitra setelah pembaruan.',
            'foto_profil' => $this->png(),
        ]);

        $response->assertRedirect()->assertSessionHasNoErrors();

        $path = $kelompok->fresh()->foto_profil;

        $this->assertNotNull($path);
        $this->assertStringStartsWith('uploads/mitra/', $path);
        $this->assertFileExists(public_path($path));
        $this->assertSame('Mitra Diperbarui', $mitra->fresh()->name);
    }

    public function test_draft_project_is_not_reachable_from_the_public_program_page(): void
    {
        $project = Proyek::query()->firstOrFail();
        $project->forceFill(['status' => 'draf'])->save();

        $this->get(route('program.show', $project))->assertNotFound();
    }

    public function test_admin_cannot_save_a_duplicate_project_prefix(): void
    {
        $admin = $this->user('admin@alamku.test');
        $project = Proyek::query()->firstOrFail();
        $otherPrefix = Proyek::query()
            ->whereKeyNot($project->id)
            ->whereNotNull('kode_prefix')
            ->value('kode_prefix');

        $this->actingAs($admin)
            ->put(route('proyek.update', $project), [
                'lokasi_hutan_id' => $project->lokasi_hutan_id,
                'kelompok_tani_id' => $project->kelompok_tani_id,
                'jenis_pohon_id' => $project->jenis_pohon_id,
                'judul' => $project->judul,
                'kode_prefix' => $otherPrefix,
                'deskripsi' => $project->deskripsi,
                'target_ekologi' => $project->target_ekologi,
                'biaya_per_bibit' => $project->biaya_per_bibit,
                'kuota_bibit' => $project->kuota_bibit,
                'bibit_dipesan' => $project->bibit_dipesan,
                'tanggal_mulai_tanam' => $project->tanggal_mulai_tanam?->format('Y-m-d'),
                'tanggal_selesai_tanam' => $project->tanggal_selesai_tanam?->format('Y-m-d'),
                'status' => $project->status,
            ])
            ->assertSessionHasErrors([
                'kode_prefix' => 'Kode Prefix Pohon sudah digunakan oleh data lain.',
            ]);

        $this->assertSame($project->kode_prefix, $project->fresh()->kode_prefix);
    }

    public function test_mitra_cannot_report_a_tree_from_another_project(): void
    {
        $mitra = $this->user('mitra@alamku.test');
        $kelompok = $mitra->kelompokTani;
        $projects = Proyek::query()->where('kelompok_tani_id', $kelompok->id)->get();

        $this->assertGreaterThanOrEqual(2, $projects->count());

        $projectA = $projects[0];
        $projectB = $projects[1];

        if ($projectA->id === $projectB->id) {
            $this->fail('Butuh dua proyek berbeda untuk menguji konsistensi pohon.');
        }

        $treeFromB = Pohon::query()->where('proyek_id', $projectB->id)->firstOrFail();

        $response = $this->actingAs($mitra)->post(route('mitra.reports.store'), [
            'proyek_id' => $projectA->id,
            'pohon_id' => $treeFromB->id,
            'judul' => 'Laporan Salah Proyek',
            'deskripsi' => 'Pohon berasal dari proyek lain.',
            'kondisi' => 'sehat',
            'tanggal_laporan' => now()->toDateString(),
        ]);

        $response->assertSessionHasErrors('pohon_id');
        $this->assertSame(
            0,
            LaporanLapangan::query()->where('judul', 'Laporan Salah Proyek')->count()
        );
    }

    public function test_admin_cannot_report_a_tree_from_another_project(): void
    {
        $admin = $this->user('admin@alamku.test');
        $report = LaporanLapangan::query()->firstOrFail();
        $originalTreeId = $report->pohon_id;

        $otherTree = Pohon::query()
            ->where('proyek_id', '!=', $report->proyek_id)
            ->firstOrFail();

        $this->actingAs($admin)
            ->put(route('laporan-lapangan.update', $report), [
                'pohon_id' => $otherTree->id,
                'proyek_id' => $report->proyek_id,
                'pengguna_id' => $report->pengguna_id,
                'judul' => $report->judul,
                'deskripsi' => $report->deskripsi,
                'kondisi' => $report->kondisi,
                'tinggi_cm' => $report->tinggi_cm,
                'diameter_cm' => $report->diameter_cm,
                'tanggal_laporan' => $report->tanggal_laporan?->format('Y-m-d'),
                'status' => $report->status,
                'catatan_verifikasi' => $report->catatan_verifikasi,
            ])
            ->assertSessionHasErrors('pohon_id');

        $this->assertSame($originalTreeId, $report->fresh()->pohon_id);
    }

    public function test_mitra_reverting_tree_to_unplanted_clears_date_and_coords(): void
    {
        $mitra = $this->user('mitra@alamku.test');
        $kelompok = $mitra->kelompokTani;
        $projectIds = Proyek::query()->where('kelompok_tani_id', $kelompok->id)->pluck('id')->all();
        $tree = Pohon::query()->whereIn('proyek_id', $projectIds)->firstOrFail();

        $this->actingAs($mitra)->put(route('mitra.trees.status', $tree), [
            'status_kesehatan' => 'tumbuh_baik',
            'tanggal_tanam' => '2026-11-01',
            'latitude' => '-6.8123',
            'longitude' => '107.6178',
        ])->assertRedirect();

        $tree->refresh();
        $this->assertSame('tumbuh_baik', $tree->status_kesehatan);
        $this->assertSame('2026-11-01', $tree->tanggal_tanam?->format('Y-m-d'));
        $this->assertNotNull($tree->latitude);

        $this->actingAs($mitra)->put(route('mitra.trees.status', $tree), [
            'status_kesehatan' => 'belum_ditanam',
            'tanggal_tanam' => '2026-11-01',
        ])->assertRedirect();

        $tree->refresh();
        $this->assertSame('belum_ditanam', $tree->status_kesehatan);
        $this->assertNull($tree->tanggal_tanam);
        $this->assertNull($tree->latitude);
        $this->assertNull($tree->longitude);
    }

    public function test_public_impact_page_renders(): void
    {
        $this->get(route('impact'))
            ->assertOk()
            ->assertSee('Dampak yang bisa')
            ->assertSeeText('Transparansi distribusi dana')
            ->assertSee('Laporan yang sudah');
    }

    public function test_admin_cannot_create_a_tree_with_mismatched_order_project(): void
    {
        $admin = $this->user('admin@alamku.test');
        $order = PesananAdopsi::query()->firstOrFail();
        $otherOrder = PesananAdopsi::query()
            ->where('proyek_id', '!=', $order->proyek_id)
            ->firstOrFail();

        $response = $this->actingAs($admin)->post(route('pohon.store'), [
            'kode_pohon' => 'UJI-MISMATCH',
            'pesanan_id' => $otherOrder->id,
            'donatur_id' => $order->donatur_id,
            'proyek_id' => $order->proyek_id,
            'status_kesehatan' => 'tumbuh_baik',
        ]);

        $response->assertSessionHasErrors('proyek_id');
        $this->assertDatabaseMissing('pohon', ['kode_pohon' => 'UJI-MISMATCH']);
    }
}
