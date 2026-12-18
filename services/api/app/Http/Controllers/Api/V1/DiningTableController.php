<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class DiningTableController extends Controller
{
    public function index(Request $request, int $outlet): JsonResponse
    {
        $tenantId = (int) $request->user()->tenant_id;
        if (Schema::hasTable('outlets')) {
            abort_unless(
                DB::table('outlets')->where('id', $outlet)->where('tenant_id', $tenantId)->exists(),
                404,
                'Outlet tidak ditemukan.'
            );
        } else {
            abort_unless($outlet === $tenantId, 404, 'Outlet tidak ditemukan.');
        }

        $tables = DB::table('dining_tables')
            ->where('tenant_id', $tenantId)
            ->where('is_active', true)
            ->where(function ($query) use ($outlet) {
                $query->whereNull('outlet_id')->orWhere('outlet_id', $outlet);
            })
            ->orderBy('floor')
            ->orderBy('table_number')
            ->get();
        $tableIds = $tables->pluck('id');
        $sessions = DB::table('table_sessions')
            ->whereIn('dining_table_id', $tableIds)
            ->where('tenant_id', $tenantId)
            ->where('status', 'open')
            ->orderByDesc('id')
            ->get()
            ->unique('dining_table_id')
            ->keyBy('dining_table_id');
        $qrOrders = DB::table('customer_qr_orders')
            ->whereIn('dining_table_id', $tableIds)
            ->where('tenant_id', $tenantId)
            ->whereIn('status', ['pending', 'accepted', 'preparing', 'ready'])
            ->select('dining_table_id')
            ->selectRaw('COUNT(*) as active_qr_orders, SUM(total_amount) as active_qr_total')
            ->groupBy('dining_table_id')
            ->get()
            ->keyBy('dining_table_id');

        $data = $tables->map(function ($table) use ($sessions, $qrOrders) {
            $session = $sessions->get($table->id);
            $orders = $qrOrders->get($table->id);

            return [
                'id' => $table->id,
                'tenant_id' => $table->tenant_id,
                'outlet_id' => $table->outlet_id,
                'floor' => $table->floor,
                'table_number' => $table->table_number,
                'capacity' => $table->capacity,
                'is_occupied' => $session !== null,
                'session' => $session ? [
                    'id' => $session->id,
                    'customer_count' => $session->customer_count,
                    'opened_at' => $session->opened_at,
                    'total_amount' => (float) $session->total_amount,
                ] : null,
                'active_qr_orders' => (int) ($orders->active_qr_orders ?? 0),
                'active_qr_total' => (float) ($orders->active_qr_total ?? 0),
            ];
        });

        return response()->json(['success' => true, 'data' => $data]);
    }

    public function openSession(Request $request, int $table): JsonResponse
    {
        $validated = $request->validate([
            'outlet_id' => ['required', 'integer'],
            'customer_count' => ['required', 'integer', 'min:1', 'max:500'],
        ]);
        $tenantId = (int) $request->user()->tenant_id;
        $outletId = (int) $validated['outlet_id'];
        $this->assertOutlet($outletId, $tenantId);

        $session = DB::transaction(function () use ($table, $tenantId, $outletId, $validated, $request) {
            $diningTable = DB::table('dining_tables')
                ->where('id', $table)
                ->where('tenant_id', $tenantId)
                ->where('is_active', true)
                ->where(function ($query) use ($outletId) {
                    $query->whereNull('outlet_id')->orWhere('outlet_id', $outletId);
                })
                ->lockForUpdate()
                ->first();
            abort_if(! $diningTable, 404, 'Meja tidak ditemukan di outlet ini.');
            if ((int) $validated['customer_count'] > (int) $diningTable->capacity) {
                throw ValidationException::withMessages([
                    'customer_count' => "Jumlah pelanggan melebihi kapasitas meja ({$diningTable->capacity} orang).",
                ]);
            }

            $existing = DB::table('table_sessions')
                ->where('dining_table_id', $diningTable->id)
                ->where('status', 'open')
                ->lockForUpdate()
                ->first();
            if ($existing) {
                abort(409, 'Meja sudah memiliki sesi aktif.');
            }

            $sessionId = DB::table('table_sessions')->insertGetId([
                'tenant_id' => $tenantId,
                'dining_table_id' => $diningTable->id,
                'customer_count' => $validated['customer_count'],
                'status' => 'open',
                'opened_at' => now(),
                'opened_by' => $request->user()->id,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return DB::table('table_sessions')->where('id', $sessionId)->first();
        });

        return response()->json(['success' => true, 'data' => $session], 201);
    }

    public function closeSession(Request $request, int $session): JsonResponse
    {
        $tenantId = (int) $request->user()->tenant_id;
        DB::transaction(function () use ($session, $tenantId) {
            $candidate = DB::table('table_sessions')
                ->where('id', $session)
                ->where('tenant_id', $tenantId)
                ->where('status', 'open')
                ->first();
            abort_if(! $candidate, 404, 'Sesi meja tidak ditemukan.');

            DB::table('dining_tables')
                ->where('id', $candidate->dining_table_id)
                ->lockForUpdate()
                ->first();
            $record = DB::table('table_sessions')
                ->where('id', $candidate->id)
                ->where('status', 'open')
                ->lockForUpdate()
                ->first();
            abort_if(! $record, 404, 'Sesi meja tidak ditemukan.');

            if (DB::table('customer_qr_orders')
                ->where('table_session_id', $record->id)
                ->whereIn('status', ['pending', 'accepted', 'preparing', 'ready'])
                ->exists()) {
                throw ValidationException::withMessages([
                    'session' => 'Selesaikan atau tolak semua pesanan QR sebelum mengosongkan meja.',
                ]);
            }

            DB::table('table_sessions')->where('id', $record->id)->update([
                'status' => 'closed',
                'closed_at' => now(),
                'updated_at' => now(),
            ]);
        });

        return response()->json(['success' => true, 'message' => 'Meja berhasil dikosongkan.']);
    }

    public function moveSession(Request $request, int $session): JsonResponse
    {
        $validated = $request->validate([
            'outlet_id' => ['required', 'integer'],
            'table_id' => ['required', 'integer'],
        ]);
        $tenantId = (int) $request->user()->tenant_id;
        $outletId = (int) $validated['outlet_id'];
        $this->assertOutlet($outletId, $tenantId);

        $updated = DB::transaction(function () use ($session, $validated, $tenantId, $outletId) {
            $currentSession = DB::table('table_sessions')
                ->where('id', $session)
                ->where('tenant_id', $tenantId)
                ->where('status', 'open')
                ->lockForUpdate()
                ->first();
            abort_if(! $currentSession, 404, 'Sesi meja tidak ditemukan.');

            $targetTable = DB::table('dining_tables')
                ->where('id', $validated['table_id'])
                ->where('tenant_id', $tenantId)
                ->where('is_active', true)
                ->where(function ($query) use ($outletId) {
                    $query->whereNull('outlet_id')->orWhere('outlet_id', $outletId);
                })
                ->lockForUpdate()
                ->first();
            abort_if(! $targetTable, 404, 'Meja tujuan tidak ditemukan.');

            if (DB::table('table_sessions')
                ->where('dining_table_id', $targetTable->id)
                ->where('status', 'open')
                ->where('id', '<>', $currentSession->id)
                ->exists()) {
                throw ValidationException::withMessages(['table_id' => 'Meja tujuan sedang terisi.']);
            }
            if ((int) $currentSession->customer_count > (int) $targetTable->capacity) {
                throw ValidationException::withMessages(['table_id' => 'Kapasitas meja tujuan tidak mencukupi.']);
            }

            DB::table('table_sessions')->where('id', $currentSession->id)->update([
                'dining_table_id' => $targetTable->id,
                'updated_at' => now(),
            ]);

            return DB::table('table_sessions')->where('id', $currentSession->id)->first();
        });

        return response()->json(['success' => true, 'data' => $updated]);
    }

    private function assertOutlet(int $outletId, int $tenantId): void
    {
        if (Schema::hasTable('outlets')) {
            abort_unless(
                DB::table('outlets')->where('id', $outletId)->where('tenant_id', $tenantId)->exists(),
                404,
                'Outlet tidak ditemukan.'
            );

            return;
        }

        abort_unless($outletId === $tenantId, 404, 'Outlet tidak ditemukan.');
    }
}
