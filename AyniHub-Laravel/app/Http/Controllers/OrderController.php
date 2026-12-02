<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreOrderRequest;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    private const WITH = ['user:id,name,contact', 'producer:id,name'];

  
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        
        $query = Order::with(self::WITH)
            ->select(['id', 'user_id', 'producer_id', 'product_name', 'unit', 'unit_price', 'quantity', 'total', 'status', 'delivery_method', 'delivery_address', 'delivery_date', 'payment_method', 'note', 'created_at'])
            ->latest('id');

        if ($user->role === 'comprador') {
            $query->where('user_id', $user->id);
        } elseif ($user->role === 'productor') {
            $query->where('producer_id', $user->id);
        } 

        if ($request->filled('status') && in_array($request->status, Order::STATUSES, true)) {
            $query->where('status', $request->status);
        }

        return response()->json($query->limit(200)->get());
    }

    public function store(StoreOrderRequest $request): JsonResponse
    {
        $data = $request->validated();
        $product = Product::findOrFail($data['product_id']);

        $order = Order::create([
            'user_id'          => $request->user()->id,
            'product_id'       => $product->id,
            'producer_id'      => $product->user_id,
            'product_name'     => $product->name,
            'unit'             => $product->unit,
            'unit_price'       => $product->price,
            'quantity'         => $data['quantity'],
            'total'            => round((float) $product->price * (int) $data['quantity'], 2),
            'delivery_method'  => $data['delivery_method'],
            // Si recoge en feria no se guarda dirección (dato innecesario).
            'delivery_address' => $data['delivery_method'] === 'envio' ? $data['delivery_address'] : null,
            'delivery_date'    => $data['delivery_date'] ?? null,
            'payment_method'   => $data['payment_method'],
            'note'             => $data['note'] ?? null,
        ]);

        return response()->json($order->load(self::WITH), 201);
    }

    public function updateStatus(Request $request, Order $order): JsonResponse
    {
        $data = $request->validate(['status' => ['required', 'in:'.implode(',', Order::STATUSES)]]);

        $this->authorize('changeStatus', [$order, $data['status']]);

        $order->update(['status' => $data['status']]);

        return response()->json($order->fresh()->load(self::WITH));
    }
}
