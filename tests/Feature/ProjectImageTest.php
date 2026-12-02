<?php

namespace Tests\Feature;

use App\Models\Proyek;
use App\Support\ProjectImage;
use Database\Seeders\DemoDataSeeder;
use Database\Seeders\KarhutlaFundraisingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProjectImageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DemoDataSeeder::class);
        $this->seed(KarhutlaFundraisingSeeder::class);
    }

    public function test_karhutla_project_uses_fire_photo(): void
    {
        $project = Proyek::query()->where('judul', 'Pulihkan Hutan Terbakar Kalimantan')->firstOrFail();

        $image = ProjectImage::for($project);

        $this->assertStringContainsString('images/karhutla/karhutla-', $image);
    }

    public function test_conservation_project_uses_forest_photo(): void
    {
        $project = Proyek::query()->where('judul', 'Restorasi Hutan Cikole')->firstOrFail();

        $image = ProjectImage::for($project);

        $this->assertStringStartsWith('https://images.unsplash.com/', $image);
    }

    public function test_all_four_karhutla_photos_are_used_in_rotation(): void
    {
        $project = Proyek::query()->where('judul', 'Pulihkan Hutan Terbakar Kalimantan')->firstOrFail();

        $used = [];

        for ($i = 0; $i < 4; $i++) {
            $used[] = basename(parse_url(ProjectImage::for($project, $i), PHP_URL_PATH));
        }

        $this->assertCount(4, array_unique($used));
        $this->assertSame(
            ['karhutla-1.jpg', 'karhutla-2.jpg', 'karhutla-3.jpg', 'karhutla-4.jpg'],
            $used
        );
    }

    public function test_karhutla_photos_exist_in_public_folder(): void
    {
        foreach (range(1, 4) as $i) {
            $path = public_path('images/karhutla/karhutla-'.$i.'.jpg');

            $this->assertFileExists($path, 'Foto karhutla-'.$i.'.jpg tidak ditemukan');
            $this->assertGreaterThan(0, filesize($path));
        }
    }

    public function test_program_page_shows_karhutla_photos(): void
    {
        $this->get(route('program.index'))
            ->assertOk()
            ->assertSee('images/karhutla/karhutla-1.jpg', false)
            ->assertSee('images/karhutla/karhutla-4.jpg', false);
    }

    public function test_karhutla_detail_page_uses_fire_hero(): void
    {
        $project = Proyek::query()->where('judul', 'Pulihkan Hutan Terbakar Sumatra')->firstOrFail();

        $this->get(route('program.show', $project))
            ->assertOk()
            ->assertSee('images/karhutla/', false);
    }

    public function test_hero_never_uses_the_two_small_karhutla_photos(): void
    {
        $project = Proyek::query()->where('judul', 'Pulihkan Hutan Terbakar Kalimantan')->firstOrFail();

        foreach (range(0, 5) as $i) {
            $file = basename(parse_url(ProjectImage::hero($project, $i), PHP_URL_PATH));

            $this->assertContains($file, ['karhutla-1.jpg', 'karhutla-2.jpg']);
        }
    }

    public function test_large_karhutla_photos_are_at_least_700px_wide(): void
    {
        foreach (['karhutla-1.jpg', 'karhutla-2.jpg'] as $file) {
            $path = public_path('images/karhutla/'.$file);
            [$width] = getimagesize($path);

            $this->assertGreaterThanOrEqual(700, $width, $file.' terlalu kecil untuk hero');
        }
    }
}
