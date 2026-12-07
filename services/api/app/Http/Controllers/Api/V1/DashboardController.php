<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class DashboardController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $tenantId = $request->user()->tenant_id;

        if (!Schema::hasTable('sales')) {
            $transactions = DB::table('transactions')
                ->where('tenant_id', $tenantId)
                ->whereDate('created_at', now()->toDateString())
                ->where('status', 'completed');
            $salesToday = (clone $transactions)->sum('total');
            $transactionsToday = (clone $transactions)->count();

            $recentSales = DB::table('transactions')
                ->where('tenant_id', $tenantId)
                ->where('status', 'completed')
                ->orderByDesc('created_at')
                ->limit(10)
                ->get(['invoice_number', 'total', 'status', 'created_at'])
                ->map(function ($sale) {
                    $sale->grand_total = $sale->total;
                    $sale->payment_status = $sale->status === 'completed' ? 'paid' : 'unpaid';
                    $sale->sold_at = $sale->created_at;

                    return $sale;
                });

            return response()->json([
                'success' => true,
                'data' => [
                    'sales_today' => (float) $salesToday,
                    'transactions_today' => $transactionsToday,
                    'outlet_count' => 1,
                    'employee_count' => DB::table('employees')
                        ->where('tenant_id', $tenantId)
                        ->where('is_active', true)
                        ->count(),
                    'product_count' => DB::table('products')
                        ->where('tenant_id', $tenantId)
                        ->where('is_active', true)
                        ->count(),
                    'recent_sales' => $recentSales,
                ],
            ]);
        }

        $salesToday = DB::table('sales')
            ->where('tenant_id', $tenantId)
            ->whereDate('sold_at', now()->toDateString())
            ->where('status', 'completed')
            ->where('payment_status', 'paid')
            ->sum('grand_total');

        $transactionsToday = DB::table('sales')
            ->where('tenant_id', $tenantId)
            ->whereDate('sold_at', now()->toDateString())
            ->where('status', 'completed')
            ->where('payment_status', 'paid')
            ->count();

        $outletCount = DB::table('outlets')->where('tenant_id', $tenantId)->where('status', 'active')->count();
        $employeeCount = DB::table('employees')->where('tenant_id', $tenantId)->where('status', 'active')->count();
        $productCount = DB::table('products')->where('tenant_id', $tenantId)->whereNull('deleted_at')->count();

        $recentSales = DB::table('sales')
            ->where('tenant_id', $tenantId)
            ->where('status', 'completed')
            ->orderByDesc('sold_at')
            ->limit(10)
            ->get(['invoice_number', 'grand_total', 'payment_status', 'sold_at']);

        return response()->json([
            'success' => true,
            'data' => [
                'sales_today' => (float) $salesToday,
                'transactions_today' => $transactionsToday,
                'outlet_count' => $outletCount,
                'employee_count' => $employeeCount,
                'product_count' => $productCount,
                'recent_sales' => $recentSales,
            ],
        ]);
    }
}
