<?php

namespace App\Http\Controllers;

use App\Http\Requests\CreateCartItemRequest;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CartController extends Controller
{
    public function show(): JsonResponse
    {
        $cart = Cart::with('items.product')->where('user_id', Auth::id())->first();
        if (!$cart) {
            return response()->json(['message' => 'Cart not found'], 404);
        }
        return response()->json($cart);
    }

    public function store(CreateCartItemRequest $request): JsonResponse
    {
        $cart = $this->getCart();
        $product = Product::findOrFail($request->validated('product_id'));
        $cartItem = $cart->items()->where('product_id', $product->id)->first();
        $desiredQuantity = ($cartItem?->quantity ?? 0) + $request->validated('quantity');

        if ($this->ensureStockAvailable($product, $desiredQuantity)) {
            return response()->json(['message' => "Only {$product->stock} units available for {$product->name}"], 400);
        }

        $cart->items()->updateOrCreate(
            ['product_id' => $product->id],
            [
                'quantity' => $desiredQuantity,
                'unit_price' => $product->price,
            ],
        );

        return response()->json(
            $cart->refresh()->with('items.product')->get(),
            201,
        );
    }

    public function update(Request $request, CartItem $cartItem): JsonResponse
    {
        $this->authorizeCartItem($cartItem);

        $data = $request->validate([
            'product_id' => ['required', 'exists:products,id'],
            'quantity' => ['required', 'integer', 'min:1'],
        ]);

        if (! $this->ensureStockAvailable($cartItem->product, $data['quantity'])) {
            return response()->json(['message' => "Only {$cartItem->product->stock} units available for {$cartItem->product->name}"], 400);
        }

        $cartItem->update(['quantity' => $data['quantity']]);

        return response()->json($this->getCart()->with('items.product')->get());
    }

    public function destroy(CartItem $cartItem): JsonResponse
    {
        $this->authorizeCartItem($cartItem);
        $cartItem->delete();

        return response()->json($this->getCart()->with('items.product')->get());
    }

    public function clear(): JsonResponse
    {
        $cart = $this->getCart();
        $cart->items()->delete();
        $cart->delete();
        return response()->json(null, 204);
    }

    protected function getCart()
    {
        return Cart::firstOrCreate(['user_id' => Auth::id()]);
    }

    protected function authorizeCartItem(CartItem $cartItem): void
    {
        if ($cartItem->cart->user_id !== Auth::id()) {
            abort(403, 'Unauthorized');
        }
    }

    protected function ensureStockAvailable(Product $product, int $desiredQuantity)
    {
        if ($desiredQuantity > $product->stock) {
            return true;
        }
    }
}
