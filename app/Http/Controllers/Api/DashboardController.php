<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\TransactionResource;
use App\Models\Transaction;
use App\Models\TransactionItem;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function summary(Request $request): JsonResponse
    {
        $locationId = $request->input('current_location_id');
        $now = Carbon::now();
        $startOfDay = $now->copy()->startOfDay();

        $todayTransactionsQuery = Transaction::query()
            ->where('location_id', $locationId)
            ->where('created_at', '>=', $startOfDay);
        $todayTransactionsCount = (clone $todayTransactionsQuery)->count();
        $todayRevenue = (clone $todayTransactionsQuery)->sum('total');

        $topProduct = TransactionItem::query()
            ->join('transactions', 'transaction_items.transaction_id', '=', 'transactions.id')
            ->where('transactions.location_id', $locationId)
            ->select('product_name', 'product_id', DB::raw('SUM(transaction_items.qty) as qty_sum'))
            ->groupBy('product_id', 'product_name')
            ->orderByDesc('qty_sum')
            ->first();

        $weeklyTrend = $this->buildWeeklyTrend($now, $locationId);
        $latestTransactions = Transaction::query()
            ->where('location_id', $locationId)
            ->with('items')
            ->withCount('items')
            ->latest()
            ->limit(5)
            ->get();

        $totalRevenue = Transaction::query()
            ->where('location_id', $locationId)
            ->sum('total');
        $totalTransactions = Transaction::query()
            ->where('location_id', $locationId)
            ->count();
        $averageOrder = $totalTransactions > 0 ? round($totalRevenue / $totalTransactions) : 0;

        return response()->json([
            'todayTransactionsCount' => $todayTransactionsCount,
            'todayRevenue' => (int) $todayRevenue,
            'topProduct' => $topProduct?->product_name,
            'weeklyTrend' => $weeklyTrend,
            'maxWeeklyTotal' => collect($weeklyTrend)->max('total') ?? 0,
            'latestTransactions' => TransactionResource::collection($latestTransactions)->resolve(),
            'totalRevenue' => (int) $totalRevenue,
            'averageOrder' => (int) $averageOrder,
            'totalTransactions' => $totalTransactions,
        ]);
    }

    /**
     * @return array<int, array{label: string, total: int}>
     */
    private function buildWeeklyTrend(Carbon $now, int $locationId): array
    {
        $start = $now->copy()->subDays(6)->startOfDay();

        $raw = Transaction::query()
            ->selectRaw('DATE(created_at) as trx_date, SUM(total) as total')
            ->where('location_id', $locationId)
            ->whereBetween('created_at', [$start, $now])
            ->groupBy('trx_date')
            ->pluck('total', 'trx_date');

        $trend = [];
        for ($i = 6; $i >= 0; $i -= 1) {
            $date = $now->copy()->subDays($i)->toDateString();
            $label = Carbon::parse($date)->locale('id')->translatedFormat('D');
            $trend[] = [
                'label' => $label,
                'total' => (int) ($raw[$date] ?? 0),
            ];
        }

        return $trend;
    }
}
