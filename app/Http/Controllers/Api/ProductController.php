<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreProductRequest;
use App\Http\Requests\UpdateProductRequest;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ProductController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $locationId = $request->input('current_location_id');
        
        $query = Product::query()
            ->with('category')
            ->forLocation($locationId)
            ->orderBy('name');

        // Ambil dari payload JSON
        $categoryId = $request->input('category_id');
        $search     = $request->input('search');
        $limit      = $request->input('limit');

        if (!empty($categoryId)) {
            $query->where('category_id', $categoryId);
        }

        if (!empty($search)) {
            $query->where('name', 'like', "%{$search}%");
        }

        if (!empty($limit) && intval($limit) > 0) {
            $products = $query->limit($limit)->get();
        } else {
            $products = $query->get();
        }

        return ProductResource::collection($products);
    }
    public function search(Request $request)
    {
        $locationId = $request->input('current_location_id');
        
        $query = Product::query()
            ->with('category')
            ->forLocation($locationId)
            ->orderBy('name');

        if ($categoryId = $request->input('category_id')) {
            $query->where('category_id', $categoryId);
        }

        if ($search = $request->input('search')) {
            $query->where('name', 'like', "%{$search}%");
        }

        $limit = $request->input('limit');
        if (!empty($limit) && intval($limit) > 0) {
            $products = $query->limit($limit)->get();
        } else {
            $products = $query->get();
        }

        return ProductResource::collection($products);
    }


    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreProductRequest $request): ProductResource
    {
        $data = $request->validated();
        $data['location_id'] = $request->input('current_location_id');

        $product = Product::create([
            'name' => $data['name'],
            'price' => $data['price'],
            'stock' => $data['stock'] ?? 0,
            'photo_url' => $data['photo'] ?? null,
            'category_id' => $data['category_id'],
            'location_id' => $data['location_id'],
        ]);

        return new ProductResource($product->load('category'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateProductRequest $request, Product $product): ProductResource
    {
        $data = $request->validated();

        $product->update([
            'name' => $data['name'],
            'price' => $data['price'],
            'stock' => $data['stock'] ?? 0,
            'photo_url' => $data['photo'] ?? null,
            'category_id' => $data['category_id'],
        ]);

        return new ProductResource($product->fresh()->load('category'));
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Product $product): JsonResponse
    {
        if ($product->transactionItems()->exists()) {
            return response()->json([
                'message' => 'Produk tidak dapat dihapus karena sudah pernah dijual.',
            ], 422);
        }

        $product->delete();

        return response()->json([
            'message' => 'Produk dihapus.',
        ]);
    }
}
