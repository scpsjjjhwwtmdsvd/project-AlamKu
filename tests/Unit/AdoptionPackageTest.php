<?php

namespace Tests\Unit;

use App\Models\Proyek;
use App\Support\AdoptionPackage;
use PHPUnit\Framework\TestCase;

class AdoptionPackageTest extends TestCase
{
    public function test_package_prices_follow_the_planned_tiers(): void
    {
        $expected = [
            'starter' => [2, 50000],
            'growth' => [5, 100000],
            'forest' => [10, 200000],
            'guardian' => [25, 500000],
            'rimba' => [50, 1000000],
            'lanskap' => [100, 2000000],
        ];

        foreach ($expected as $key => [$trees, $price]) {
            $package = AdoptionPackage::find($key);

            $this->assertNotNull($package);
            $this->assertSame($trees, $package['trees']);
            $this->assertSame($price, $package['price']);
            $this->assertGreaterThanOrEqual(AdoptionPackage::MINIMUM_TRANSACTION, $package['price']);
        }
    }

    public function test_allocation_has_five_pos_and_totals_exactly(): void
    {
        $allocation = AdoptionPackage::allocation(50000);

        $this->assertSame(
            [25000, 10000, 7500, 5000, 2500],
            array_column($allocation, 'amount')
        );
        $this->assertSame(100, array_sum(array_column($allocation, 'percent')));

        foreach (AdoptionPackage::all() as $package) {
            $packageAllocation = AdoptionPackage::allocation($package['price']);

            $this->assertSame($package['price'], array_sum(array_column($packageAllocation, 'amount')));
        }
    }

    public function test_project_prices_follow_the_project_cost_per_tree(): void
    {
        $project = new Proyek(['biaya_per_bibit' => 30000]);
        $packages = AdoptionPackage::allForProject($project);

        $this->assertSame(150000, $packages['growth']['price']);
        $this->assertSame(30000, $packages['growth']['price_per_tree']);
        $this->assertSame(60000, $packages['starter']['price']);
        $this->assertSame(50, $packages['rimba']['trees']);
        $this->assertSame(100, $packages['lanskap']['trees']);
    }

    public function test_custom_nominal_calculates_trees_and_remainder(): void
    {
        $project = new Proyek(['biaya_per_bibit' => 25000]);
        $custom = AdoptionPackage::custom(77000, $project);

        $this->assertSame(3, $custom['trees']);
        $this->assertSame(77000, $custom['price']);
        $this->assertSame(25000, $custom['price_per_tree']);
        $this->assertSame(2000, $custom['remainder']);
    }

    public function test_relief_allocation_includes_operasional_relawan(): void
    {
        $allocation = AdoptionPackage::allocation(100000, 'karhutla');
        $labels = array_column($allocation, 'label');

        $this->assertContains('Operasional relawan', $labels);
        $this->assertSame(100000, array_sum(array_column($allocation, 'amount')));
        $this->assertSame(100, array_sum(array_column($allocation, 'percent')));
    }
}
