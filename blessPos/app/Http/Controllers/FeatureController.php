<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Models\Supplier;
use App\Models\Tenant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FeatureController extends Controller
{
    private function tenantIds(): array
    {
        $user = auth()->user();
        if ($user->tenant_id) return [$user->tenant_id];
        if ($user->foodcourt_id) {
            return Tenant::where('foodcourt_id', $user->foodcourt_id)->pluck('id')->all();
        }
        return Tenant::pluck('id')->all();
    }

    public function master(): View
    {
        $categories = Category::whereIn('tenant_id', $this->tenantIds())->withCount('products')->latest()->paginate(12);
        return view('features.master', compact('categories'));
    }

    public function inventory(): View
    {
        $products = Product::whereIn('tenant_id', $this->tenantIds())->with('category')->latest()->paginate(15);
        return view('features.inventory', compact('products'));
    }

    public function purchases(): View
    {
        $suppliers = Supplier::whereIn('tenant_id', $this->tenantIds())->latest()->paginate(12);
        return view('features.purchases', compact('suppliers'));
    }

    public function crm(): View
    {
        return view('features.placeholder', [
            'title' => 'CRM Pelanggan',
            'description' => 'Kelola data pelanggan, kelompok pelanggan, dan riwayat kunjungan.',
            'stats' => [['Pelanggan', '0'], ['Aktif Bulan Ini', '0'], ['Poin Loyalitas', '0']],
        ]);
    }

    public function reservations(): View
    {
        return view('features.placeholder', [
            'title' => 'Reservasi',
            'description' => 'Kelola meja, jadwal reservasi, tamu, dan status kedatangan.',
            'stats' => [['Reservasi Hari Ini', '0'], ['Dikonfirmasi', '0'], ['Menunggu', '0']],
        ]);
    }

    public function loyalty(): View
    {
        return view('features.placeholder', [
            'title' => 'Program Loyalitas',
            'description' => 'Atur tingkat member, poin, promo, dan reward pelanggan.',
            'stats' => [['Member Aktif', '0'], ['Poin Terbit', '0'], ['Reward Ditukar', '0']],
        ]);
    }

    public function giftCards(): View
    {
        return view('features.placeholder', [
            'title' => 'Gift Card',
            'description' => 'Terbitkan voucher, pantau saldo, dan validasi penggunaan gift card.',
            'stats' => [['Gift Card Aktif', '0'], ['Saldo Aktif', 'Rp 0'], ['Terjual', '0']],
        ]);
    }

    public function subscription(): View
    {
        return view('features.subscription', ['plan' => $this->availablePlan()]);
    }

    public function subscriptionCheckout(): View
    {
        return view('features.subscription-checkout', [
            'plan' => $this->availablePlan(),
            'demoPaymentsEnabled' => $this->demoPaymentsEnabled(),
        ]);
    }

    public function simulateSubscriptionPayment(Request $request): RedirectResponse
    {
        abort_unless($this->demoPaymentsEnabled(), 404);

        $validated = $request->validate([
            'outcome' => ['required', 'in:success,failed'],
        ]);

        return redirect()
            ->route('subscription.checkout')
            ->with('demoPaymentResult', $validated['outcome']);
    }

    private function demoPaymentsEnabled(): bool
    {
        return config('services.blesspos_subscription_payment_mode') === 'demo'
            && app()->environment(['local', 'testing']);
    }

    private function availablePlan(): array
    {
        return [
            'name' => 'Bless POS All in One',
            'description' => 'Paket lengkap untuk mengelola penjualan dan operasional bisnis.',
            'price' => 2500000,
            'billing' => 'per tahun',
            'features' => [
                'Kasir dan transaksi POS',
                'Produk, inventory, dan pembelian',
                'Karyawan, absensi, dan laporan',
                'Dukungan untuk operasional multi-outlet',
            ],
        ];
    }
}
