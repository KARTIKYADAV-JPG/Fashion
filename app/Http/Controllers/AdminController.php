<?php

namespace App\Http\Controllers;

use App\Models\Categorie;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class AdminController extends Controller
{
    public function dashboard()
    {
        $productsCount = Product::count();
        $categoriesCount = Categorie::count();
        $inStock = Product::where('stock', '>', 0)->count();
        $outStock = Product::where('stock', '<=', 0)->count();
        $ordersCount = Order::count();
        $pendingOrders = Order::where('order_status', 'pending')->count();
        $totalRevenue = Order::where('order_status', '!=', 'cancelled')->sum('total_amount');
        $recentOrders = Order::with('user')->latest()->take(5)->get();

        return view('admin', compact(
            'productsCount',
            'categoriesCount',
            'inStock',
            'outStock',
            'ordersCount',
            'pendingOrders',
            'totalRevenue',
            'recentOrders'
        ));
    }

    // Categories

    public function category()
    {
        $categories = Categorie::paginate(6);

        return view('category', compact('categories'));
    }

    public function addCategory(Request $req)
    {
        $this->saveCategory($req, new Categorie);

        return redirect('admin/category');
    }

    public function showEditCategory($id)
    {
        $category = Categorie::findOrFail($id);

        return view('edit-category', compact('category'));
    }

    public function editCategory(Request $req, $id)
    {
        $this->saveCategory($req, Categorie::findOrFail($id), (int) $id);

        return redirect('admin/category');
    }

    public function deleteCategory($id)
    {
        Categorie::destroy($id);

        return redirect('admin/category');
    }

    // Products

    public function product()
    {
        $products = Product::paginate(5);

        return view('product', compact('products'));
    }

    public function showAddProduct()
    {
        $categories = Categorie::where('status', true)->get();

        return view('add-product', compact('categories'));
    }

    public function addProduct(Request $req)
    {
        $this->saveProduct($req, new Product, imageRequired: true);

        return redirect('admin/product');
    }

    public function showEditProduct($id)
    {
        $product = Product::findOrFail($id);
        $categories = Categorie::where('status', true)->get();

        return view('edit-product', compact('product', 'categories'));
    }

    public function editProduct(Request $req, $id)
    {
        $this->saveProduct($req, Product::findOrFail($id), imageRequired: false);

        return redirect('admin/product');
    }

    public function deleteProduct($id)
    {
        Product::findOrFail($id)->delete();

        return redirect('admin/product');
    }

    // Orders

    public function orders()
    {
        $orders = Order::with('user')->latest()->paginate(6);

        return view('admin-orders', compact('orders'));
    }

    public function orderDetails($id)
    {
        $order = Order::with('items.product', 'user')->findOrFail($id);

        return view('admin-order-details', compact('order'));
    }

    public function updateOrderStatus(Request $req, $id)
    {
        $req->validate([
            'order_status' => 'required|in:pending,confirmed,shipped,delivered,cancelled',
        ]);

        $order = Order::findOrFail($id);
        $order->order_status = $req->order_status;
        $order->save();

        return back()->with('success', 'Order status updated successfully.');
    }

    // Shared save helpers to avoid duplicating add/edit logic.

    private function saveCategory(Request $req, Categorie $category, ?int $ignoreId = null): void
    {
        $uniqueRule = $ignoreId ? "unique:categories,name,{$ignoreId}" : 'unique:categories,name';

        $req->validate([
            'name' => "required|min:3|{$uniqueRule}",
            'description' => 'nullable',
            'status' => 'required',
        ]);

        $category->name = $req->name;
        $category->slug = Str::slug($req->name);
        $category->description = $req->description;
        $category->status = (bool) $req->status;
        $category->save();
    }

    private function saveProduct(Request $req, Product $product, bool $imageRequired): void
    {
        $req->validate([
            'name' => 'required|min:3',
            'short_description' => 'nullable|max:255',
            'description' => 'nullable',
            'price' => 'required|numeric|min:0',
            'stock' => 'required|integer|min:0',
            'category_id' => 'required|exists:categories,id',
            'status' => 'required',
            'image' => ($imageRequired ? 'required' : 'nullable').'|image|mimes:jpg,jpeg,png,webp|max:2048',
        ]);

        $product->name = $req->name;
        $product->slug = Str::slug($req->name);
        $product->short_description = $req->short_description;
        $product->description = $req->description;
        $product->price = $req->price;
        $product->status = (bool) $req->status;
        $product->stock = $req->stock;
        $product->category_id = $req->category_id;

        if ($req->hasFile('image')) {
            if ($product->image && file_exists(public_path('uploads/products/'.$product->image))) {
                unlink(public_path('uploads/products/'.$product->image));
            }

            $image = $req->file('image');
            $imageName = time().'_'.Str::random(6).'.'.$image->extension();
            $image->move(public_path('uploads/products'), $imageName);
            $product->image = $imageName;
        }

        $product->save();
    }
}
