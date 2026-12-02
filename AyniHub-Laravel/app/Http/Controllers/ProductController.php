<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProductRequest;
use App\Models\Product;
use App\Models\ProductImage;
use App\Services\ProductImageService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;


class ProductController extends Controller
{
    public function __construct(private ProductImageService $images)
    {
    }

    
    public function index(Request $request): JsonResponse
    {
        $query = Product::query()
            ->with('user:id,verified_at')
            ->select([
                'id', 'user_id', 'category', 'name', 'producer_name', 'price', 'unit',
                'location', 'latitude', 'longitude', 'description', 'image', 'created_at',
            ]);

        if ($request->filled('category') && $request->category !== 'todos') {
            $query->where('category', $request->category); 
        }

        
        return response()->json($query->latest()->limit(500)->get());
    }

   
    public function show(Product $product): JsonResponse
    {
        return response()->json($product->load(['images', 'user:id,verified_at']));
    }

    
    public function store(ProductRequest $request): JsonResponse
    {
        $this->authorize('create', Product::class);

        $user = $request->user();
        $data = $request->safe()->except('images');
        $data['user_id'] = $user->id;
        $data['producer_name'] = $user->name;
        $data['category'] = 'agricola';

        $product = DB::transaction(function () use ($data, $request) {
            $product = Product::create($data);
            $this->images->attach($product, $request->file('images', []));

            return $product;
        });

        return response()->json($product->load('images'), 201);
    }

    
    public function update(ProductRequest $request, Product $product): JsonResponse
    {
        $this->authorize('update', $product);

        $files = $request->file('images', []);
        if ($product->images()->count() + count($files) > (int) config('aynihub.max_images', 4)) {
            return response()->json(['message' => __('Máximo :max fotos por producto.', ['max' => config('aynihub.max_images', 4)])], 422);
        }

        $product->update($request->safe()->except('images'));
        if ($files) {
            $this->images->attach($product, $files);
        }

        return response()->json($product->fresh()->load('images'));
    }

    
    public function destroyImage(Product $product, ProductImage $image): JsonResponse
    {
        $this->authorize('update', $product);
        abort_unless($image->product_id === $product->id, 404);

        if ($product->images()->count() <= 1) {
            return response()->json(['message' => __('El producto debe tener al menos una foto.')], 422);
        }

        $this->images->remove($product, $image);

        return response()->json($product->fresh()->load('images'));
    }

    
    public function destroy(Product $product): JsonResponse
    {
        $this->authorize('delete', $product);

        $this->images->removeAll($product);
        $product->delete(); 

        return response()->json(['message' => __('Producto eliminado.')]);
    }
}
