<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\Foodcourt;
use App\Models\Product;
use App\Models\Supplier;
use App\Models\Tenant;
use App\Models\Transaction;
use App\Models\TransactionItem;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $user = auth()->user();
        $tenantId = $user->tenant_id;
        $foodcourtId = $user->foodcourt_id;
        $subscriptionEndsAt = $tenantId
            ? Tenant::query()->whereKey($tenantId)->value('subscription_ends_at')
            : null;
        $subscriptionEndsAt = $subscriptionEndsAt
            ? Carbon::parse($subscriptionEndsAt)
            : null;
        $subscriptionActive = $subscriptionEndsAt?->isFuture() ?? false;
        $activePlanName = $subscriptionActive
            ? DB::table('subscription_payment_requests')
                ->where('tenant_id', $tenantId)
                ->where('status', 'approved')
                ->orderByDesc('reviewed_at')
                ->value('plan_name')
            : null;

        $filters = request()->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
            'period' => ['nullable', 'integer', 'in:7,30,90,365'],
        ]);
        $dateFrom = isset($filters['from'])
            ? Carbon::parse($filters['from'])->startOfDay()
            : now()->startOfDay();
        $dateTo = isset($filters['to'])
            ? Carbon::parse($filters['to'])->endOfDay()
            : (isset($filters['from']) ? $dateFrom->copy()->endOfDay() : now()->endOfDay());
        $query = Transaction::query();
        if ($tenantId) {
            $query->where('tenant_id', $tenantId);
        } elseif ($foodcourtId) {
            $query->whereHas('tenant', fn ($q) => $q->where('foodcourt_id', $foodcourtId));
        }

        $rangeTransactions = (clone $query)->whereBetween('created_at', [$dateFrom, $dateTo]);
        $salesToday = (clone $rangeTransactions)->sum('total');
        $transactionCount = (clone $rangeTransactions)->count();
        $productSoldToday = (clone $rangeTransactions)->with('items')->get()
            ->flatMap(fn ($transaction) => $transaction->items)
            ->sum('quantity');
        $rangeDays = (int) $dateFrom->copy()->startOfDay()->diffInDays($dateTo->copy()->startOfDay()) + 1;
        $previousFrom = $dateFrom->copy()->startOfDay()->subDays($rangeDays);
        $previousTo = $dateFrom->copy()->subDay()->endOfDay();
        $previousTransactions = (clone $query)->whereBetween('created_at', [$previousFrom, $previousTo]);
        $previousSales = (clone $previousTransactions)->sum('total');
        $previousTransactionCount = (clone $previousTransactions)->count();
        $salesChange = $previousSales > 0
            ? (($salesToday - $previousSales) / $previousSales) * 100
            : null;
        $transactionChange = $previousTransactionCount > 0
            ? (($transactionCount - $previousTransactionCount) / $previousTransactionCount) * 100
            : null;

        $products = Product::query()->active();
        if ($tenantId) {
            $products->where('tenant_id', $tenantId);
        } elseif ($foodcourtId) {
            $products->whereHas('tenant', fn ($builder) => $builder->where('foodcourt_id', $foodcourtId));
        }

        $lowStockProducts = (clone $products)
            ->lowStock()
            ->with('category')
            ->orderBy('stock')
            ->orderBy('name')
            ->limit(5)
            ->get();
        $lowStockCount = (clone $products)->lowStock()->count();
        $outOfStockCount = (clone $products)->outOfStock()->count();

        $tenantScope = $foodcourtId
            ? Tenant::where('foodcourt_id', $foodcourtId)
            : Tenant::query();

        $topProducts = collect();
        if ($tenantId) {
            $topProducts = TransactionItem::query()
                ->join('transactions', 'transactions.id', '=', 'transaction_items.transaction_id')
                ->where('transactions.tenant_id', $tenantId)
                ->whereBetween('transactions.created_at', [$dateFrom, $dateTo])
                ->selectRaw('transaction_items.product_name, SUM(transaction_items.quantity) as sold_quantity')
                ->groupBy('transaction_items.product_name')
                ->orderByDesc('sold_quantity')
                ->limit(5)
                ->get();
        }

        $period = (int) ($filters['period'] ?? 7);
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
            'lowStockCount' => $lowStockCount,
            'outOfStockCount' => $outOfStockCount,
            'lowStockProducts' => $lowStockProducts,
            'tenantCount' => $tenantScope->count(),
            'foodcourtCount' => $user->role?->slug === 'bless-pos-super-admin' ? Foodcourt::count() : ($foodcourtId ? 1 : 0),
            'employeeCount' => $tenantId ? Employee::where('tenant_id', $tenantId)->count() : 0,
            'supplierCount' => $tenantId ? Supplier::where('tenant_id', $tenantId)->count() : 0,
            'topProducts' => $topProducts,
            'recentTransactions' => $rangeTransactions->latest()->limit(8)->get(),
            'period' => $period,
            'dateFrom' => $dateFrom->toDateString(),
            'dateTo' => $dateTo->toDateString(),
            'salesChange' => $salesChange,
            'transactionChange' => $transactionChange,
            'chartLabels' => $chartLabels,
            'chartValues' => $chartValues,
            'subscriptionEndsAt' => $subscriptionEndsAt,
            'subscriptionActive' => $subscriptionActive,
            'activePlanName' => $activePlanName,
        ]);
    }
}
