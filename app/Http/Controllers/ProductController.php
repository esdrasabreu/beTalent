<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreProductRequest;
use App\Http\Requests\UpdateProductRequest;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use App\Repositories\Contracts\ProductRepositoryInterface;
use Illuminate\Http\JsonResponse;

class ProductController extends Controller
{
    public function __construct(private ProductRepositoryInterface $productRepository) {}

    public function index(): JsonResponse
    {
        return response()->json(ProductResource::collection($this->productRepository->all()));
    }

    public function show(Product $product): JsonResponse
    {
        return response()->json(ProductResource::make($product));
    }

    public function store(StoreProductRequest $request): JsonResponse
    {
        $product = $this->productRepository->create($request->validated());
        return response()->json(ProductResource::make($product), 201);
    }

    public function update(UpdateProductRequest $request, Product $product): JsonResponse
    {
        $updated = $this->productRepository->update($product, $request->validated());
        return response()->json(ProductResource::make($updated));
    }

    public function destroy(Product $product): JsonResponse
    {
        $this->productRepository->delete($product);
        return response()->json(['message' => 'Product deleted successfully.']);
    }
}
