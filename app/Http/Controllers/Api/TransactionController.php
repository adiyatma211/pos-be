<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreTransactionRequest;
use App\Http\Resources\TransactionResource;
use App\Models\Product;
use App\Models\StockLog;
use App\Models\Transaction;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class TransactionController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        [$startDate, $endDate] = $this->resolveDateRange($request);

        $query = Transaction::query()
            ->with(['items'])
            ->withCount('items')
            ->when($startDate, fn ($q) => $q->where('created_at', '>=', $startDate))
            ->when($endDate, fn ($q) => $q->where('created_at', '<=', $endDate))
            ->latest();

        if (($perPage = (int) $request->integer('per_page')) > 0) {
            $perPage = max(1, $perPage);
            return TransactionResource::collection($query->paginate($perPage));
        }

        $limit = $request->integer('limit');
        if ($limit !== null && $limit > 0) {
            $transactions = $query->limit($limit)->get();
        } else {
            $transactions = $query->get();
        }

        return TransactionResource::collection($transactions);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreTransactionRequest $request): JsonResponse
    {
        $payload = $request->validated();

        /** @var Transaction $transaction */
        $transaction = DB::transaction(function () use ($payload) {
            $productIds = collect($payload['items'])->pluck('product_id')->all();

            $products = Product::query()
                ->whereIn('id', $productIds)
                ->lockForUpdate()
                ->get();

            $groupedItems = collect($payload['items'])
                ->groupBy('product_id')
                ->map(fn ($rows) => [
                    'product_id' => $rows->first()['product_id'],
                    'qty' => (int) $rows->sum('qty'),
                ])
                ->values();

            $items = $groupedItems->map(function (array $item) use ($products) {
                $product = $products->firstWhere('id', $item['product_id']);
                if (!$product) {
                    throw ValidationException::withMessages([
                        'items' => ['Produk tidak ditemukan.'],
                    ]);
                }

                if ($product->stock < $item['qty']) {
                    throw ValidationException::withMessages([
                        'items' => ["Stok {$product->name} tidak mencukupi."],
                    ]);
                }

                $subtotal = $product->price * $item['qty'];

                return [
                    'product' => $product,
                    'qty' => $item['qty'],
                    'price' => $product->price,
                    'subtotal' => $subtotal,
                ];
            });

            $subtotal = (int) $items->sum('subtotal');
            if ($payload['paid'] < $subtotal) {
                throw ValidationException::withMessages([
                    'paid' => ['Nominal tunai kurang dari total belanja.'],
                ]);
            }

            $transaction = Transaction::create([
                'code' => $this->generateCode(),
                'subtotal' => $subtotal,
                'total' => $subtotal,
                'paid' => $payload['paid'],
                'change' => $payload['paid'] - $subtotal,
            ]);

            foreach ($items as $item) {
                $transaction->items()->create([
                    'product_id' => $item['product']->id,
                    'product_name' => $item['product']->name,
                    'price' => $item['price'],
                    'qty' => $item['qty'],
                ]);

                $item['product']->decrement('stock', $item['qty']);

                StockLog::create([
                    'product_id' => $item['product']->id,
                    'transaction_id' => $transaction->id,
                    'type' => 'out',
                    'amount' => $item['qty'],
                    'note' => 'Penjualan ' . $transaction->code,
                ]);
            }

            return $transaction->load('items')->loadCount('items');
        });

        return (new TransactionResource($transaction))
            ->additional(['message' => 'Transaksi tersimpan.'])
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Display the specified resource.
     */
    public function show(Transaction $transaction): TransactionResource
    {
        return new TransactionResource($transaction->load('items')->loadCount('items'));
    }

    /**
     * @return array{0: ?Carbon, 1: ?Carbon}
     */
    private function resolveDateRange(Request $request): array
    {
        $now = now();
        $range = $request->string('range')->lower()->value();

        return match ($range) {
            'today' => [$now->copy()->startOfDay(), $now->copy()->endOfDay()],
            'week' => [$now->copy()->subDays(6)->startOfDay(), $now->copy()->endOfDay()],
            'month' => [$now->copy()->startOfMonth(), $now->copy()->endOfMonth()],
            default => [
                optional($this->tryParseDate($request->input('start_date')))->startOfDay(),
                optional($this->tryParseDate($request->input('end_date')))->endOfDay(),
            ],
        };
    }

    private function generateCode(): string
    {
        do {
            $code = 'TRX-' . now()->format('ymdHis') . Str::upper(Str::random(3));
        } while (Transaction::where('code', $code)->exists());

        return $code;
    }

    private function tryParseDate(?string $value): ?Carbon
    {
        if (!$value) {
            return null;
        }

        try {
            return Carbon::parse($value);
        } catch (\Exception) {
            return null;
        }
    }
}
