<?php

namespace App\Http\Controllers;

use App\Models\Cart;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class CheckoutController extends Controller
{
    public function checkout()
    {
        $cartItems = Cart::with('product')->where('user_id', Auth::id())->get();
        $result = $this->validateCart($cartItems);

        if (isset($result['error'])) {
            return redirect('cart')->with('error', $result['error']);
        }

        return view('checkout', [
            'cartItems' => $cartItems,
            'grandTotal' => $result['total'],
        ]);
    }

    public function placeOrder(Request $req)
    {
        $req->validate([
            'full_name' => 'required|min:3',
            'email' => 'required|email',
            'phone' => 'required|min:10|max:15',
            'address' => 'required|min:5',
            'city' => 'required',
            'state' => 'required',
            'pincode' => 'required|min:4|max:10',
            'payment_method' => 'required|in:Cash on Delivery',
        ]);

        $cartItems = Cart::with('product')->where('user_id', Auth::id())->get();
        $result = $this->validateCart($cartItems);

        if (isset($result['error'])) {
            return redirect('cart')->with('error', $result['error']);
        }

        try {
            $order = DB::transaction(function () use ($req, $cartItems, $result) {
                $order = Order::create([
                    'user_id' => Auth::id(),
                    'order_number' => 'VESTRO-'.time().'-'.Auth::id(),
                    'full_name' => $req->full_name,
                    'email' => $req->email,
                    'phone' => $req->phone,
                    'address' => $req->address,
                    'city' => $req->city,
                    'state' => $req->state,
                    'pincode' => $req->pincode,
                    'total_amount' => $result['total'],
                    'payment_method' => $req->payment_method,
                    'payment_status' => 'pending',
                    'order_status' => 'pending',
                ]);

                foreach ($cartItems as $item) {
                    $product = Product::where('id', $item->product_id)->lockForUpdate()->firstOrFail();

                    if (! $product->status || $item->quantity > $product->stock) {
                        throw new \RuntimeException("{$product->name} does not have enough stock.");
                    }

                    $price = $product->getRawOriginal('price');

                    OrderItem::create([
                        'order_id' => $order->id,
                        'product_id' => $product->id,
                        'product_name' => $product->name,
                        'product_image' => $product->image,
                        'price' => $price,
                        'quantity' => $item->quantity,
                        'subtotal' => $price * $item->quantity,
                    ]);

                    $product->decrement('stock', $item->quantity);
                }

                Cart::where('user_id', Auth::id())->delete();

                return $order;
            });

            return redirect("order-success/{$order->id}")->with('success', 'Order placed successfully.');
        } catch (\RuntimeException $e) {
            return redirect('cart')->with('error', $e->getMessage());
        } catch (\Throwable $e) {
            return redirect('checkout')->with('error', 'Something went wrong. Please try again.');
        }
    }

    public function orderSuccess($id)
    {
        $order = Order::with('items')
            ->where('user_id', Auth::id())
            ->findOrFail($id);

        return view('order-success', compact('order'));
    }

    private function validateCart($cartItems): array
    {
        if ($cartItems->isEmpty()) {
            return ['error' => 'Your cart is empty.'];
        }

        $total = 0;

        foreach ($cartItems as $item) {
            if (! $item->product || ! $item->product->status) {
                return ['error' => 'Some products are no longer available.'];
            }

            if ($item->quantity > $item->product->stock) {
                return ['error' => "{$item->product->name} has only {$item->product->stock} items available."];
            }

            $total += $item->product->getRawOriginal('price') * $item->quantity;
        }

        return ['total' => $total];
    }
}