<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Transaction;
use App\Models\TransactionItem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PosController extends Controller
{
    private function tenantIds(): array
    {
        $user = auth()->user();
        if ($user->tenant_id) return [$user->tenant_id];
        if ($user->foodcourt_id) {
            return \App\Models\Tenant::where('foodcourt_id', $user->foodcourt_id)->pluck('id')->all();
        }
        return \App\Models\Tenant::pluck('id')->all();
    }

    public function index(): View
    {
        $products = Product::whereIn('tenant_id', $this->tenantIds())
            ->where('is_active', true)
            ->where('stock', '>', 0)
            ->with('category')
            ->latest()
            ->get();
        return view('pos.index', compact('products'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer', 'exists:products,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
            'payment_method' => ['required', 'in:cash,qris,card,mixed'],
            'paid_amount' => ['required', 'numeric', 'min:0'],
            'discount' => ['nullable', 'numeric', 'min:0'],
        ]);

        $tenantIds = $this->tenantIds();

        DB::transaction(function () use ($validated, $tenantIds, &$transaction) {
            $subtotal = 0;
            $items = [];

            foreach ($validated['items'] as $row) {
                $product = Product::whereIn('tenant_id', $tenantIds)->lockForUpdate()->findOrFail($row['product_id']);
                if ($product->stock < $row['quantity']) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'items' => "Stok {$product->name} tidak mencukupi.",
                    ]);
                }

                $lineSubtotal = $product->selling_price * $row['quantity'];
                $subtotal += $lineSubtotal;
                $items[] = [$product, $row['quantity'], $lineSubtotal];
            }

            $discount = (float) ($validated['discount'] ?? 0);
            $total = max(0, $subtotal - $discount);
            $paid = (float) $validated['paid_amount'];
            if ($paid < $total) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'paid_amount' => 'Jumlah pembayaran kurang dari total transaksi.',
                ]);
            }

            $tenantId = auth()->user()->tenant_id ?: $items[0][0]->tenant_id;
            $transaction = Transaction::create([
                'tenant_id' => $tenantId,
                'cashier_id' => auth()->id(),
                'invoice_number' => 'INV-'.now()->format('YmdHis').'-'.str_pad((string) random_int(1, 999), 3, '0', STR_PAD_LEFT),
                'subtotal' => $subtotal,
                'discount' => $discount,
                'tax' => 0,
                'service_fee' => 0,
                'total' => $total,
                'paid_amount' => $paid,
                'change_amount' => $paid - $total,
                'payment_method' => $validated['payment_method'],
                'status' => 'completed',
            ]);

            foreach ($items as [$product, $quantity, $lineSubtotal]) {
                TransactionItem::create([
                    'transaction_id' => $transaction->id,
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'quantity' => $quantity,
                    'unit_price' => $product->selling_price,
                    'subtotal' => $lineSubtotal,
                ]);
                $product->decrement('stock', $quantity);
            }
        });

        return redirect()->route('transactions.index')->with('success', 'Transaksi berhasil disimpan.');
    }

    public function history(): View
    {
        $transactions = Transaction::whereIn('tenant_id', $this->tenantIds())
            ->with(['items', 'cashier'])
            ->latest()
            ->paginate(15);
        return view('pos.history', compact('transactions'));
    }
}
