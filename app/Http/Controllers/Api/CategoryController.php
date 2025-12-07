<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCategoryRequest;
use App\Http\Requests\UpdateCategoryRequest;
use App\Http\Resources\CategoryResource;
use App\Models\Category;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class CategoryController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(): AnonymousResourceCollection
    {
        $locationId = request()->input('current_location_id');
        
        $categories = Category::query()
            ->forLocation($locationId)
            ->orderBy('name')
            ->get();

        if ($categories->isEmpty()) {
            Category::query()->firstOrCreate([
                'name' => 'Umum',
                'location_id' => $locationId,
            ]);
            $categories = Category::query()
                ->forLocation($locationId)
                ->orderBy('name')
                ->get();
        }

        return CategoryResource::collection($categories);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreCategoryRequest $request): CategoryResource
    {
        $data = $request->validated();
        $data['location_id'] = $request->input('current_location_id');
        
        $category = Category::create($data);

        return new CategoryResource($category);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateCategoryRequest $request, Category $category): CategoryResource
    {
        $category->update($request->validated());

        return new CategoryResource($category->fresh());
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Category $category): JsonResponse
    {
        if ($category->products()->exists()) {
            return response()->json([
                'message' => 'Kategori masih digunakan oleh produk aktif.',
            ], 422);
        }

        if (Category::query()->count() <= 1) {
            return response()->json([
                'message' => 'Setidaknya harus ada satu kategori aktif.',
            ], 422);
        }

        $category->delete();

        return response()->json([
            'message' => 'Kategori dihapus.',
        ]);
    }
}
