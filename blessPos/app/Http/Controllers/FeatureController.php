<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Models\Supplier;
use App\Models\Tenant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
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
        $reservations = DB::table('reservations')
            ->whereIn('tenant_id', $this->tenantIds())
            ->latest('reservation_at')
            ->paginate(15);

        return view('features.reservations', compact('reservations'));
    }

    public function storeReservation(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'customer_name' => ['required', 'string', 'max:180'],
            'customer_phone' => ['nullable', 'string', 'max:30'],
            'reservation_at' => ['required', 'date'],
            'guest_count' => ['required', 'integer', 'min:1', 'max:500'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);
        $tenantId = $this->currentTenantId();
        $validated['tenant_id'] = $tenantId;
        $validated['reservation_at'] = \Illuminate\Support\Carbon::parse($validated['reservation_at'])->format('Y-m-d H:i:s');
        $validated['status'] = 'pending';
        $validated['created_at'] = now();
        $validated['updated_at'] = now();
        DB::table('reservations')->insert($validated);

        return back()->with('success', 'Reservasi berhasil ditambahkan.');
    }

    public function loyalty(): View
    {
        $programs = DB::table('loyalty_programs')
            ->whereIn('tenant_id', $this->tenantIds())
            ->latest()
            ->paginate(15);

        return view('features.loyalty', compact('programs'));
    }

    public function storeLoyaltyProgram(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'spend_amount' => ['required', 'integer', 'min:1'],
            'points_earned' => ['required', 'integer', 'min:1'],
            'reward_points' => ['required', 'integer', 'min:1'],
            'reward_amount' => ['required', 'integer', 'min:1'],
        ]);
        $validated['tenant_id'] = $this->currentTenantId();
        $validated['is_active'] = true;
        $validated['created_at'] = now();
        $validated['updated_at'] = now();
        DB::table('loyalty_programs')->insert($validated);

        return back()->with('success', 'Program loyalitas berhasil ditambahkan.');
    }

    public function giftCards(): View
    {
        $giftCards = DB::table('gift_cards')
            ->whereIn('tenant_id', $this->tenantIds())
            ->latest()
            ->paginate(15);

        return view('features.gift-cards', compact('giftCards'));
    }

    public function storeGiftCard(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'recipient_name' => ['nullable', 'string', 'max:180'],
            'initial_balance' => ['required', 'integer', 'min:1'],
            'expires_at' => ['nullable', 'date', 'after_or_equal:today'],
        ]);
        $tenantId = $this->currentTenantId();
        do {
            $code = 'GC-' . Str::upper(Str::random(10));
        } while (DB::table('gift_cards')->where('tenant_id', $tenantId)->where('code', $code)->exists());

        DB::table('gift_cards')->insert([
            'tenant_id' => $tenantId,
            'code' => $code,
            'recipient_name' => $validated['recipient_name'] ?? null,
            'initial_balance' => $validated['initial_balance'],
            'balance' => $validated['initial_balance'],
            'expires_at' => $validated['expires_at'] ?? null,
            'status' => 'active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return back()->with('success', 'Gift card berhasil diterbitkan.');
    }

    public function subscription(): View
    {
        return view('features.subscription', ['plan' => $this->availablePlan()]);
    }

    public function subscriptionCheckout(): View
    {
        return view('features.subscription-checkout', [
            'plan' => $this->availablePlan(),
        ]);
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

    private function currentTenantId(): int
    {
        $tenantId = auth()->user()->tenant_id ?? ($this->tenantIds()[0] ?? null);
        abort_if(! $tenantId, 403, 'Tenant belum dipilih.');

        return (int) $tenantId;
    }
}
