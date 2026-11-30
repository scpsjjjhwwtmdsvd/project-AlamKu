<?php

namespace App\Support;

use App\Models\Proyek;

final class AdoptionPackage
{
    /**
     * Minimum nilai transaksi adopsi, bukan harga satu bibit.
     */
    public const MINIMUM_TRANSACTION = 50000;

    /**
     * Harga per bibit bawaan bila proyek belum mengisi biaya_per_bibit.
     */
    public const DEFAULT_PRICE_PER_TREE = 20000;

    /**
     * Tingkatan paket adopsi. Harga dihitung dari biaya per bibit proyek.
     *
     * @var array<string, array{name: string, trees: int}>
     */
    private const TIERS = [
        'starter' => ['name' => 'Starter', 'trees' => 2],
        'growth' => ['name' => 'Growth', 'trees' => 5],
        'forest' => ['name' => 'Forest', 'trees' => 10],
        'guardian' => ['name' => 'Guardian', 'trees' => 25],
        'rimba' => ['name' => 'Rimba', 'trees' => 50],
        'lanskap' => ['name' => 'Lanskap', 'trees' => 100],
    ];

    /**
     * Pembagian dana konservasi (adopsi bibit).
     *
     * @var array<int, array{label: string, percent: int}>
     */
    private const ALLOCATIONS = [
        ['label' => 'Bibit dan penanaman', 'percent' => 50],
        ['label' => 'Pemeliharaan pohon', 'percent' => 20],
        ['label' => 'Operasional mitra', 'percent' => 15],
        ['label' => 'Pengembangan website', 'percent' => 10],
        ['label' => 'Dana cadangan', 'percent' => 5],
    ];

    /**
     * Pembagian dana kampanye karhutla — termasuk pos operasional relawan.
     *
     * @var array<int, array{label: string, percent: int}>
     */
    private const RELIEF_ALLOCATIONS = [
        ['label' => 'Bibit dan penanaman', 'percent' => 35],
        ['label' => 'Operasional relawan', 'percent' => 35],
        ['label' => 'Pemeliharaan pohon', 'percent' => 15],
        ['label' => 'Pengembangan website', 'percent' => 10],
        ['label' => 'Dana cadangan', 'percent' => 5],
    ];

    /**
     * @return array<string, array{key: string, name: string, trees: int, price: int, price_per_tree: int}>
     */
    public static function all(?int $pricePerTree = null): array
    {
        return self::build($pricePerTree ?? self::DEFAULT_PRICE_PER_TREE);
    }

    /**
     * Paket dengan harga mengikuti biaya per bibit proyek.
     *
     * @return array<string, array{key: string, name: string, trees: int, price: int, price_per_tree: int}>
     */
    public static function allForProject(Proyek $project): array
    {
        return self::build(self::priceForProject($project));
    }

    /**
     * @return array{key: string, name: string, trees: int, price: int, price_per_tree: int}|null
     */
    public static function find(?string $key): ?array
    {
        return self::build(self::DEFAULT_PRICE_PER_TREE)[$key] ?? null;
    }

    /**
     * @return array{key: string, name: string, trees: int, price: int, price_per_tree: int}|null
     */
    public static function findForProject(?string $key, Proyek $project): ?array
    {
        return self::build(self::priceForProject($project))[$key] ?? null;
    }

    /**
     * Harga per bibit yang dipakai sebuah proyek.
     */
    public static function priceForProject(Proyek $project): int
    {
        $price = (int) $project->biaya_per_bibit;

        return $price > 0 ? $price : self::DEFAULT_PRICE_PER_TREE;
    }

    /**
     * Hitung paket kustom dari nominal yang dimasukkan donatur.
     *
     * @return array{key: string, name: string, trees: int, price: int, price_per_tree: int, remainder: int}
     */
    public static function custom(int $amount, Proyek $project): array
    {
        $pricePerTree = self::priceForProject($project);
        $amount = max(0, $amount);
        $trees = intdiv($amount, $pricePerTree);

        return [
            'key' => 'nominal',
            'name' => 'Nominal sendiri',
            'trees' => $trees,
            'price' => $amount,
            'price_per_tree' => $pricePerTree,
            'remainder' => $amount - ($trees * $pricePerTree),
        ];
    }

    /**
     * Cocokkan jumlah bibit dan nominal untuk mengenali paket dari pesanan lama.
     *
     * @return array{key: string, name: string, trees: int, price: int, price_per_tree: int}|null
     */
    public static function match(int $trees, int $price): ?array
    {
        foreach (self::all() as $key => $package) {
            if ($package['trees'] === $trees && $package['price'] === $price) {
                return ['key' => $key] + $package;
            }
        }

        return null;
    }

    /**
     * @return array<int, array{label: string, percent: int}>
     */
    public static function allocationRules(?string $type = null): array
    {
        return $type === 'karhutla' ? self::RELIEF_ALLOCATIONS : self::ALLOCATIONS;
    }

    /**
     * Hitung nominal tiap pos. Sisa pembulatan masuk ke pos terakhir agar
     * jumlahnya selalu sama dengan nilai transaksi.
     *
     * @return array<int, array{label: string, percent: int, amount: int}>
     */
    public static function allocation(int $total, ?string $type = null): array
    {
        $items = self::allocationRules($type);
        $allocation = [];
        $allocated = 0;
        $lastIndex = count($items) - 1;

        foreach ($items as $index => $item) {
            $amount = $index === $lastIndex
                ? $total - $allocated
                : (int) round($total * $item['percent'] / 100);

            $allocated += $amount;
            $allocation[] = $item + ['amount' => $amount];
        }

        return $allocation;
    }

    /**
     * @return array<string, array{key: string, name: string, trees: int, price: int, price_per_tree: int}>
     */
    private static function build(int $pricePerTree): array
    {
        $pricePerTree = max(1, $pricePerTree);
        $packages = [];

        foreach (self::TIERS as $key => $tier) {
            $price = max(self::MINIMUM_TRANSACTION, $tier['trees'] * $pricePerTree);

            $packages[$key] = [
                'key' => $key,
                'name' => $tier['name'],
                'trees' => $tier['trees'],
                'price' => $price,
                'price_per_tree' => $pricePerTree,
            ];
        }

        return $packages;
    }
}
