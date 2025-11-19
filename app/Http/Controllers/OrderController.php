<?php

namespace App\Http\Controllers;

use App\Models\Cart;
use App\Models\Order;
use App\Models\OrderItem;
use App\Http\Requests\CreateOrderRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class OrderController extends Controller
{
    public function index(): JsonResponse
    {
        $orders = Order::with(['items.product', 'user'])
            ->where('user_id', Auth::id())
            ->latest()
            ->get();

        return response()->json($orders);
    }

    public function show(Order $order): JsonResponse
    {
        $this->authorizeOrder($order);

        return response()->json($order->load(['items.product', 'user']));
    }

    public function store(CreateOrderRequest $request): JsonResponse
    {
        $cart = Cart::with('items.product')->firstOrCreate(['user_id' => Auth::id()]);

        if ($cart->items->isEmpty()) {
            return response()->json(['message' => 'Your cart is empty'], 400);
        }

        $order = DB::transaction(function () use ($cart, $request) {
            foreach ($cart->items as $item) {
                if ($item->quantity > $item->product->stock) {
                    return response()->json(['message' => "Only {$item->product->stock} units available for {$item->product->name}"], 400);
                }
            }

            $total = $cart->items->sum(fn($item) => $item->quantity * $item->unit_price);

            /** @var Order $order */
            $order = Order::create([
                'user_id' => Auth::id(),
                'order_number' => $this->generateOrderNumber(),
                'address' => $request->validated('address'),
                'phone' => $request->validated('phone'),
                'total' => $total,
                'status' => 'pending',
            ]);

            $cart->items->each(function ($item) use ($order) {
                OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $item->product_id,
                    'quantity' => $item->quantity,
                    'unit_price' => $item->unit_price,
                    'subtotal' => $item->quantity * $item->unit_price,
                ]);

                $item->product->decrement('stock', $item->quantity);
            });

            $cart->items()->delete();

            return $order->load('items.product');
        });

        return response()->json([
            'message' => 'Order placed successfully',
            'order_number' => $order->order_number,
            'total' => $order->total,
            'items' => $order->items,
        ], 201);
    }

    protected function authorizeOrder(Order $order): void
    {
        if ($order->user_id !== Auth::id()) {
            abort(403, 'Unauthorized');
        }
    }

    protected function generateOrderNumber(): string
    {
        $number = 'ORD-' . strtoupper(Str::random(8)) . '-' . time() . '-' . Auth::id();
        return $number;
    }
}
