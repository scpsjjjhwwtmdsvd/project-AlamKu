<?php

namespace App\Http\Controllers;

use App\Models\PesananAdopsi;
use App\Models\Pohon;
use App\Models\Proyek;
use App\Support\AdoptionPackage;
use App\Support\PaymentMethod;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class DonaturController extends Controller
{
    public function dashboard(Request $request): View
    {
        $user = $request->user();
        $orders = PesananAdopsi::query()->where('donatur_id', $user->id);

        $stats = [
            'adoptions' => (clone $orders)->count(),
            'trees' => Pohon::query()->where('donatur_id', $user->id)->count(),
            // Hanya pesanan terkonfirmasi yang dihitung sebagai kontribusi;
            // pesanan batal/kedaluwarsa tidak boleh menambah total.
            'contribution' => (int) (clone $orders)->where('status', 'terkonfirmasi')->sum('total_bayar'),
            'active' => (clone $orders)->whereIn('status', ['menunggu_pembayaran', 'terkonfirmasi'])->count(),
        ];

        $latestOrders = (clone $orders)
            ->with('proyek')
            ->latest('id')
            ->take(4)
            ->get();

        $trees = Pohon::query()
            ->with(['proyek.lokasiHutan', 'jenisPohon'])
            ->where('donatur_id', $user->id)
            ->latest('id')
            ->take(4)
            ->get();

        $recommended = Proyek::query()
            ->with(['lokasiHutan', 'jenisPohon'])
            ->where('status', 'aktif')
            ->whereColumn('bibit_dipesan', '<', 'kuota_bibit')
            ->latest('id')
            ->take(3)
            ->get();

        return view('portal.donatur.dashboard', compact('user', 'stats', 'latestOrders', 'trees', 'recommended'));
    }

    public function adoptions(Request $request): View
    {
        $user = $request->user();

        $orders = PesananAdopsi::query()
            ->with(['proyek.lokasiHutan'])
            ->where('donatur_id', $user->id)
            ->latest('id')
            ->paginate(10);

        $summary = [
            'total' => PesananAdopsi::query()->where('donatur_id', $user->id)->count(),
            'trees' => (int) PesananAdopsi::query()->where('donatur_id', $user->id)->where('status', 'terkonfirmasi')->sum('jumlah_bibit'),
            'paid' => (int) PesananAdopsi::query()->where('donatur_id', $user->id)->where('status', 'terkonfirmasi')->sum('total_bayar'),
        ];

        return view('portal.donatur.adoptions', compact('user', 'orders', 'summary'));
    }

    public function showAdoption(Request $request, int $id): View
    {
        $user = $request->user();

        $order = PesananAdopsi::query()
            ->with([
                'proyek.lokasiHutan',
                'proyek.kelompokTani',
                'proyek.jenisPohon',
                'pembayaran',
            ])
            ->where('donatur_id', $user->id)
            ->findOrFail($id);

        $trees = Pohon::query()
            ->with(['proyek.lokasiHutan', 'jenisPohon'])
            ->where('pesanan_id', $order->id)
            ->orderBy('kode_pohon')
            ->get();

        return view('portal.donatur.adoption-show', compact('user', 'order', 'trees'));
    }

    public function storeAdoption(Request $request, Proyek $proyek): RedirectResponse
    {
        $data = $request->validate([
            'mode' => ['nullable', Rule::in(['paket', 'nominal'])],
            'paket' => ['nullable', 'string', 'required_if:mode,paket', Rule::in(array_keys(AdoptionPackage::allForProject($proyek)))],
            'kuantitas' => ['nullable', 'integer', 'min:1', 'max:10', 'required_if:mode,paket'],
            'nominal' => ['nullable', 'integer', 'min:50000', 'max:100000000', 'required_if:mode,nominal'],
            'operasional_semua' => ['nullable', 'boolean'],
            'metode' => ['required', 'string', Rule::in(array_keys(PaymentMethod::channels()))],
            'bank' => ['nullable', 'string', 'required_if:metode,virtual_account', Rule::in(PaymentMethod::banks())],
            'nomor_rekening' => ['nullable', 'string', 'required_if:metode,virtual_account', 'min:6', 'max:24', 'regex:/^[0-9]+$/'],
            'dompet' => ['nullable', 'string', 'required_if:metode,dompet_digital', Rule::in(PaymentMethod::wallets())],
            'nomor_hp' => ['nullable', 'string', 'required_if:metode,dompet_digital', 'min:9', 'max:15', 'regex:/^0[0-9]+$/'],
        ], [
            'metode.required' => 'Pilih metode pembayaran.',
            'metode.in' => 'Metode pembayaran tidak dikenali.',
            'bank.required_if' => 'Pilih bank untuk pembayaran m-banking.',
            'bank.in' => 'Bank yang dipilih belum didukung.',
            'nomor_rekening.required_if' => 'Masukkan nomor rekening.',
            'nomor_rekening.min' => 'Nomor rekening terlalu pendek.',
            'nomor_rekening.max' => 'Nomor rekening terlalu panjang.',
            'nomor_rekening.regex' => 'Nomor rekening hanya boleh berisi angka.',
            'dompet.required_if' => 'Pilih e-wallet untuk pembayaran.',
            'dompet.in' => 'E-wallet yang dipilih belum didukung.',
            'nomor_hp.required_if' => 'Masukkan nomor HP e-wallet.',
            'nomor_hp.min' => 'Nomor HP terlalu pendek.',
            'nomor_hp.max' => 'Nomor HP terlalu panjang.',
            'nomor_hp.regex' => 'Nomor HP harus diawali 0 dan berisi angka.',
            'kuantitas.min' => 'Jumlah paket minimal 1.',
            'kuantitas.max' => 'Jumlah paket maksimal 10.',
            'mode.in' => 'Jenis adopsi tidak dikenali.',
            'paket.required_if' => 'Pilih paket adopsi.',
            'nominal.required_if' => 'Masukkan nominal donasi.',
            'nominal.min' => 'Nominal minimal Rp 50.000.',
            'nominal.max' => 'Nominal terlalu besar.',
        ], [
            'mode' => 'jenis adopsi',
            'paket' => 'paket adopsi',
            'kuantitas' => 'jumlah paket',
            'nominal' => 'nominal donasi',
            'metode' => 'metode pembayaran',
            'bank' => 'bank',
            'nomor_rekening' => 'nomor rekening',
            'dompet' => 'e-wallet',
            'nomor_hp' => 'nomor HP',
        ]);

        $isKarhutla = $proyek->tipe_program === 'karhutla';
        $mode = $data['mode'] ?? ($isKarhutla ? 'nominal' : 'paket');

        if ($isKarhutla && ($mode !== 'nominal' || ! empty($data['paket']))) {
            throw ValidationException::withMessages([
                'mode' => 'Kampanye karhutla hanya menerima donasi nominal.',
            ]);
        }

        $operasionalSemua = $isKarhutla && (bool) ($data['operasional_semua'] ?? false);
        $quantity = 1;
        $remainder = 0;

        if ($mode === 'nominal') {
            $custom = AdoptionPackage::custom((int) $data['nominal'], $proyek);

            if ($operasionalSemua) {
                // Seluruh nominal untuk kegiatan relawan, tanpa bibit.
                $package = [
                    'key' => 'relawan',
                    'name' => 'Donasi relawan',
                    'trees' => 0,
                    'price' => (int) $data['nominal'],
                    'price_per_tree' => $custom['price_per_tree'],
                    'remainder' => 0,
                ];
                $treeCount = 0;
                $totalPrice = $package['price'];
                $hargaPerBibit = 0;
            } else {
                if ($custom['trees'] < 1) {
                    throw ValidationException::withMessages([
                        'nominal' => 'Nominal belum cukup untuk satu bibit pada proyek ini.',
                    ]);
                }

                $package = $custom;
                $treeCount = $custom['trees'];
                $totalPrice = $custom['price'];
                $remainder = $custom['remainder'];
                $hargaPerBibit = $custom['price_per_tree'];
            }
        } else {
            $package = AdoptionPackage::findForProject($data['paket'], $proyek);

            if ($package === null) {
                throw ValidationException::withMessages([
                    'paket' => 'Paket adopsi tidak dikenali.',
                ]);
            }

            $quantity = (int) ($data['kuantitas'] ?? 1);
            $treeCount = $package['trees'] * $quantity;
            $totalPrice = $package['price'] * $quantity;
            $hargaPerBibit = intdiv($totalPrice, $treeCount);
        }

        $method = $data['metode'];
        $methodLabel = PaymentMethod::label($method);
        $provider = match ($method) {
            'virtual_account' => $data['bank'],
            'dompet_digital' => $data['dompet'],
            default => 'QRIS Simulasi AlamKu',
        };
        $source = match ($method) {
            'virtual_account' => $data['bank'].' • '.$this->maskDigits($data['nomor_rekening']),
            'dompet_digital' => $data['dompet'].' • '.$this->maskDigits($data['nomor_hp'], 4),
            default => 'QRIS Simulasi AlamKu',
        };

        // Galat kuota harus menempel pada kolom yang benar-benar tampil.
        // Pada mode nominal panel paket disembunyikan, sehingga pesan yang
        // ditempel ke 'paket' tidak akan pernah terlihat donatur.
        $errorKey = $mode === 'nominal' ? 'nominal' : 'paket';

        $order = DB::transaction(function () use ($request, $proyek, $package, $mode, $quantity, $treeCount, $totalPrice, $remainder, $hargaPerBibit, $isKarhutla, $operasionalSemua, $errorKey, $method, $methodLabel, $provider, $source): PesananAdopsi {
            // Kunci baris proyek agar dua donatur yang membayar bersamaan tidak
            // dapat melampaui kuota bibit.
            $lockedProyek = Proyek::query()->lockForUpdate()->find($proyek->id);

            if ($lockedProyek === null) {
                throw ValidationException::withMessages([
                    'paket' => 'Program ini tidak lagi tersedia.',
                ]);
            }

            $remaining = max(0, (int) $lockedProyek->kuota_bibit - (int) $lockedProyek->bibit_dipesan);

            $statusOk = $lockedProyek->status === 'aktif'
                || ($operasionalSemua && $lockedProyek->status === 'penuh');

            if (! $statusOk) {
                throw ValidationException::withMessages([
                    $errorKey => $remaining < 1
                        ? 'Program ini sedang tidak menerima adopsi baru.'
                        : 'Sisa kuota program ini hanya '.number_format($remaining, 0, ',', '.').' bibit. Kurangi nominal atau jumlah paket.',
                ]);
            }

            if ($treeCount > $remaining) {
                throw ValidationException::withMessages([
                    $errorKey => 'Sisa kuota program ini hanya '.number_format($remaining, 0, ',', '.').' bibit. Kurangi nominal atau jumlah paket.',
                ]);
            }

            do {
                $kodePesanan = 'ADP-'.now()->format('Ymd').'-'.Str::upper(Str::random(6));
            } while (PesananAdopsi::query()->where('kode_pesanan', $kodePesanan)->exists());

            $order = PesananAdopsi::create([
                'kode_pesanan' => $kodePesanan,
                'donatur_id' => $request->user()->id,
                'proyek_id' => $proyek->id,
                'jumlah_bibit' => $treeCount,
                'harga_per_bibit' => $hargaPerBibit,
                'total_bayar' => $totalPrice,
                'status' => 'terkonfirmasi',
                'batas_bayar' => now()->addDay(),
                'dikonfirmasi_pada' => now(),
            ]);

            $order->pembayaran()->create([
                'metode' => $method,
                'penyedia' => $provider,
                'referensi_penyedia' => 'SIM-'.$order->kode_pesanan,
                'jumlah' => $totalPrice,
                'status' => 'berhasil',
                'dibayar_pada' => now(),
                'data_respons_gateway' => [
                    'mode' => 'demo',
                    'channel' => $method,
                    'channel_label' => $methodLabel,
                    'sumber' => $source,
                    'mode' => $mode,
                    'paket' => $package['key'],
                    'kuantitas' => $quantity,
                    'nominal' => $totalPrice,
                    'sisa' => $remainder,
                    'tipe' => $isKarhutla ? 'karhutla' : 'konservasi',
                    'operasional' => $operasionalSemua,
                    'jumlah_bibit' => $treeCount,
                    'alokasi' => AdoptionPackage::allocation($totalPrice, $isKarhutla ? 'karhutla' : null),
                ],
            ]);

            $lockedProyek->increment('bibit_dipesan', $treeCount);
            $lockedProyek->refresh();

            if ((int) $lockedProyek->bibit_dipesan >= (int) $lockedProyek->kuota_bibit) {
                $lockedProyek->status = 'penuh';
                $lockedProyek->save();
            }

            Pohon::issueForOrder($order);

            return $order;
        });

        return redirect()
            ->route('akun.adoptions.show', $order->id)
            ->with('payment_success', [
                'kode_pesanan' => $order->kode_pesanan,
                'package' => $package['name'],
                'mode' => $mode,
                'quantity' => $quantity,
                'remainder' => $remainder,
                'trees' => $treeCount,
                'total' => $totalPrice,
                'karhutla' => $isKarhutla,
                'operasional' => $operasionalSemua,
                'allocation' => AdoptionPackage::allocation($totalPrice, $isKarhutla ? 'karhutla' : null),
                'payment_method' => $methodLabel,
                'payment_source' => $source,
                'demo' => true,
            ]);
    }

    /**
     * Sembunyikan sebagian digit agar nomor rekening/HP tidak tampil utuh.
     */
    private function maskDigits(string $value, int $prefix = 0): string
    {
        $digits = preg_replace('/\D+/', '', $value) ?? '';
        $length = strlen($digits);

        if ($length === 0) {
            return '';
        }

        $suffix = min(4, $length);
        $prefix = min($prefix, max(0, $length - $suffix));
        $hidden = max(0, $length - $prefix - $suffix);

        return substr($digits, 0, $prefix)
            .str_repeat('•', $hidden)
            .substr($digits, $length - $suffix);
    }

    public function profile(Request $request): View
    {
        return view('portal.donatur.profile', [
            'user' => $request->user(),
        ]);
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('pengguna', 'email')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'max:20', 'regex:/^0[0-9]+$/'],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
        ], [
            'email.unique' => 'Email ini sudah dipakai akun lain.',
            'phone.regex' => 'Nomor telepon harus diawali angka 0 dan hanya boleh berisi angka.',
            'phone.max' => 'Nomor telepon maksimal 20 digit.',
        ], [
            'name' => 'nama lengkap',
            'email' => 'alamat email',
            'phone' => 'nomor telepon',
            'password' => 'kata sandi',
        ]);

        $user->name = $data['name'];
        $user->email = $data['email'];
        $user->phone = $data['phone'] ?? null;

        if (! empty($data['password'])) {
            $user->password = $data['password'];
        }

        $user->save();

        return back()->with('success', 'Profil donatur berhasil diperbarui.');
    }
}
