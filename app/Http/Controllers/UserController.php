<?php

namespace App\Http\Controllers;

use App\Models\Cart;
use App\Models\Categorie;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class UserController extends Controller
{
    public function home()
    {
        $categories = Categorie::where('status', true)->latest()->get();
        $products = Product::where('status', true)->latest()->take(8)->get();

        return view('dashboard', compact('categories', 'products'));
    }

    public function allCollection(Request $req)
    {
        $categories = Categorie::where('status', true)->latest()->get();
        $selectedCategories = array_filter((array) $req->input('category_id', []));
        $minPrice = $req->input('min_price');
        $maxPrice = $req->input('max_price');

        $query = Product::where('status', true)
            ->when($req->filled('search'), fn ($q) => $q->whereRaw('LOWER(name) LIKE ?', ['%'.strtolower($req->search).'%']))
            ->when($selectedCategories, fn ($q) => $q->whereIn('category_id', $selectedCategories))
            ->when($minPrice !== null && $minPrice !== '', fn ($q) => $q->whereRaw('CAST(price AS DECIMAL(10,2)) >= ?', [(float) $minPrice]))
            ->when($maxPrice !== null && $maxPrice !== '', fn ($q) => $q->whereRaw('CAST(price AS DECIMAL(10,2)) <= ?', [(float) $maxPrice]));

        match ($req->sort) {
            'low_high' => $query->orderByRaw('CAST(price AS DECIMAL(10,2)) ASC'),
            'high_low' => $query->orderByRaw('CAST(price AS DECIMAL(10,2)) DESC'),
            default => $query->latest(),
        };

        $products = $query->paginate(12)->appends($req->query());

        return view('collection', [
            'products' => $products,
            'categories' => $categories,
            'search' => $req->search,
            'category_id' => $selectedCategories,
            'min_price' => $minPrice,
            'max_price' => $maxPrice,
            'sort' => $req->sort,
        ]);
    }

    public function productDetail($id)
    {
        $product = Product::where('status', true)->findOrFail($id);

        $relatedProducts = Product::where('status', true)
            ->where('category_id', $product->category_id)
            ->where('id', '!=', $product->id)
            ->latest()
            ->take(8)
            ->get();

        return view('product-detail', compact('product', 'relatedProducts'));
    }

    public function addToCart(Request $req, $id)
    {
        $req->validate(['quantity' => 'required|integer|min:1']);

        $product = Product::where('status', true)->findOrFail($id);
        $quantity = (int) $req->quantity;

        if ($product->stock < $quantity) {
            return back()->with('error', "Only {$product->stock} items available in stock.");
        }

        $cart = Cart::firstOrNew([
            'user_id' => Auth::id(),
            'product_id' => $product->id,
        ]);

        $newQuantity = ($cart->exists ? $cart->quantity : 0) + $quantity;
        if ($newQuantity > $product->stock) {
            return back()->with('error', 'You cannot add more than available stock.');
        }

        $cart->quantity = $newQuantity;
        $cart->save();

        return redirect('cart');
    }

    public function cart()
    {
        $cartItems = Cart::with('product')
            ->where('user_id', Auth::id())
            ->latest()
            ->get();

        $grandTotal = $cartItems->sum(
            fn ($item) => $item->product ? $item->product->getRawOriginal('price') * $item->quantity : 0
        );

        return view('cart', compact('cartItems', 'grandTotal'));
    }

    public function updateQuantity(Request $req, $id)
    {
        $req->validate(['quantity' => 'required|integer|min:1']);

        $cart = Cart::with('product')
            ->where('user_id', Auth::id())
            ->findOrFail($id);

        if (! $cart->product || ! $cart->product->status) {
            return back()->with('error', 'This product is no longer available.');
        }

        if ($req->quantity > $cart->product->stock) {
            return back()->with('error', "Only {$cart->product->stock} items available in stock.");
        }

        $cart->update(['quantity' => $req->quantity]);

        return back()->with('success', 'Cart quantity updated.');
    }

    public function removeItem($id)
    {
        Cart::where('user_id', Auth::id())->findOrFail($id)->delete();

        return back()->with('success', 'Product removed from cart.');
    }

    public function submitContact(Request $req)
    {
        $req->validate([
            'name' => 'required|string|min:2|max:100',
            'email' => 'required|email|max:150',
            'phone' => 'nullable|string|max:20',
            'topic' => 'nullable|string|max:100',
            'message' => 'required|string|min:5|max:2000',
        ]);

        return back()->with('success', 'Thank you for your message! Our team will get back to you soon.');
    }
}