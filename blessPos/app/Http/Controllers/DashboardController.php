<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\Foodcourt;
use App\Models\Product;
use App\Models\Supplier;
use App\Models\Tenant;
use App\Models\Transaction;
use App\Models\TransactionItem;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $user = auth()->user();
        $tenantId = $user->tenant_id;
        $foodcourtId = $user->foodcourt_id;

        $today = now()->toDateString();
        $query = Transaction::query();
        if ($tenantId) {
            $query->where('tenant_id', $tenantId);
        } elseif ($foodcourtId) {
            $query->whereHas('tenant', fn ($q) => $q->where('foodcourt_id', $foodcourtId));
        }

        $todayTransactions = (clone $query)->whereDate('created_at', $today);
        $salesToday = (clone $todayTransactions)->sum('total');
        $transactionCount = (clone $todayTransactions)->count();
        $productSoldToday = (clone $todayTransactions)->with('items')->get()
            ->flatMap(fn ($transaction) => $transaction->items)
            ->sum('quantity');

        $products = $tenantId
            ? Product::where('tenant_id', $tenantId)
            : Product::query();

        $tenantScope = $foodcourtId
            ? Tenant::where('foodcourt_id', $foodcourtId)
            : Tenant::query();

        $topProducts = collect();
        if ($tenantId) {
            $topProducts = TransactionItem::query()
                ->join('transactions', 'transactions.id', '=', 'transaction_items.transaction_id')
                ->where('transactions.tenant_id', $tenantId)
                ->selectRaw('transaction_items.product_name, SUM(transaction_items.quantity) as sold_quantity')
                ->groupBy('transaction_items.product_name')
                ->orderByDesc('sold_quantity')
                ->limit(5)
                ->get();
        }

        $period = (int) request('period', 7);
        $period = in_array($period, [7, 30, 90, 365], true) ? $period : 7;
        $chartStart = now()->subDays($period - 1)->startOfDay();
        $chartRows = (clone $query)
            ->where('created_at', '>=', $chartStart)
            ->get(['total', 'created_at'])
            ->groupBy(fn ($transaction) => $transaction->created_at->toDateString());

        $chartLabels = [];
        $chartValues = [];
        $chartStep = $period <= 7 ? 1 : ($period <= 30 ? 5 : ($period <= 90 ? 15 : 30));
        $cursor = $chartStart->copy();
        $chartEnd = now()->endOfDay();
        while ($cursor->lte($chartEnd)) {
            $date = $cursor->toDateString();
            $chartLabels[] = $cursor->format('d M');
            $chartValues[] = (float) ($chartRows->get($date)?->sum('total') ?? 0);
            $cursor->addDays($chartStep);
        }
        if ($period > 7 && count($chartLabels) > 12) {
            $chartLabels = array_values(array_filter(
                $chartLabels,
                fn ($label, $index) => $index % (int) ceil(count($chartLabels) / 12) === 0,
                ARRAY_FILTER_USE_BOTH
            ));
            $chartValues = array_values(array_filter(
                $chartValues,
                fn ($value, $index) => $index % (int) ceil(count($chartValues) / 12) === 0,
                ARRAY_FILTER_USE_BOTH
            ));
        }

        return view('dashboard', [
            'salesToday' => $salesToday,
            'transactionCount' => $transactionCount,
            'productSoldToday' => $productSoldToday,
            'netRevenue' => $salesToday,
            'lowStockCount' => $tenantId ? (clone $products)->whereColumn('stock', '<=', 'minimum_stock')->count() : 0,
            'tenantCount' => $tenantScope->count(),
            'foodcourtCount' => $user->role?->slug === 'bless-pos-super-admin' ? Foodcourt::count() : ($foodcourtId ? 1 : 0),
            'employeeCount' => $tenantId ? Employee::where('tenant_id', $tenantId)->count() : 0,
            'supplierCount' => $tenantId ? Supplier::where('tenant_id', $tenantId)->count() : 0,
            'topProducts' => $topProducts,
            'recentTransactions' => $query->latest()->limit(8)->get(),
            'period' => $period,
            'chartLabels' => $chartLabels,
            'chartValues' => $chartValues,
        ]);
    }
}
