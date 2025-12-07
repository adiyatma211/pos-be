<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreStockAdjustmentRequest;
use App\Http\Resources\StockLogResource;
use App\Models\Product;
use App\Models\StockLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StockLogController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $locationId = $request->input('current_location_id');
        
        $query = StockLog::query()
            ->join('products', 'stock_logs.product_id', '=', 'products.id')
            ->where('products.location_id', $locationId)
            ->with(['product', 'transaction'])
            ->when($request->filled('product_id'), fn ($q) => $q->where('product_id', $request->input('product_id')))
            ->orderBy('stock_logs.created_at', 'desc');

        $limit = max(1, (int) $request->integer('limit', 20));

        return StockLogResource::collection($query->limit($limit)->get());
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreStockAdjustmentRequest $request): JsonResponse
    {
        $payload = $request->validated();

        $log = DB::transaction(function () use ($payload, $request) {
            $product = Product::query()
                ->whereKey($payload['product_id'])
                ->where('location_id', $request->input('current_location_id'))
                ->lockForUpdate()
                ->firstOrFail();

            if ($payload['type'] === 'out' && $product->stock < $payload['amount']) {
                throw ValidationException::withMessages([
                    'amount' => ['Stok tidak cukup untuk pengurangan.'],
                ]);
            }

            $payload['type'] === 'in'
                ? $product->increment('stock', $payload['amount'])
                : $product->decrement('stock', $payload['amount']);

            return StockLog::create([
                'product_id' => $product->id,
                'type' => $payload['type'],
                'amount' => $payload['amount'],
                'note' => $payload['note'] ?? 'Penyesuaian stok manual',
            ])->load(['product', 'transaction']);
        });

        return (new StockLogResource($log))
            ->additional(['message' => 'Perubahan stok tersimpan.'])
            ->response()
            ->setStatusCode(201);
    }
}
