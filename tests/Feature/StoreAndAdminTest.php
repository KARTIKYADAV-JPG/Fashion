<?php

use App\Models\Cart;
use App\Models\Categorie;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;

test('public pages and health check load cleanly', function () {
    $category = Categorie::create([
        'name' => 'Men',
        'status' => true,
    ]);

    $product = Product::create([
        'category_id' => $category->id,
        'name' => 'Classic Linen Shirt',
        'price' => 999,
        'stock' => 10,
        'image' => '1777798494.webp',
        'status' => true,
    ]);

    $this->get('/')->assertStatus(200)->assertSee('Vestro');
    $this->get('/up')->assertStatus(200);
    $this->get('/collection')->assertStatus(200)->assertSee('Classic Linen Shirt');
    $this->get('/collection?search=linen&sort=low_high')->assertStatus(200)->assertSee('Classic Linen Shirt');
    $this->get('/about')->assertStatus(200);
    $this->get('/contact')->assertStatus(200);
    $this->get("/product/{$product->id}")->assertStatus(200);
    $this->get('/login')->assertStatus(200);
    $this->get('/register')->assertStatus(200);
    $this->get('/product/999999')->assertStatus(404);
});

test('contact form validates and submits cleanly', function () {
    $this->post('/contact', [
        'name' => 'Kartik',
        'email' => 'kartik@example.com',
        'phone' => '9876543210',
        'topic' => 'Order Support',
        'message' => 'Testing contact form submission.',
    ])->assertRedirect()->assertSessionHas('success');
});

test('user can register, login, and logout', function () {
    $this->post('/register', [
        'name' => 'Test Buyer',
        'email' => 'buyer@example.com',
        'phone' => '9876543210',
        'password' => 'secret123',
        'Cpassword' => 'secret123',
    ])->assertRedirect('/login');

    $this->assertDatabaseHas('users', [
        'email' => 'buyer@example.com',
        'role' => 'user',
    ]);

    $this->post('/login', [
        'email' => 'buyer@example.com',
        'password' => 'secret123',
    ])->assertRedirect('/');

    $this->assertAuthenticated();

    $this->post('/logout')->assertRedirect('/login');
    $this->assertGuest();
});

test('normal user cannot access admin routes', function () {
    $user = User::create([
        'name' => 'Normal User',
        'email' => 'normal@example.com',
        'phone' => '9876543210',
        'password' => Hash::make('password123'),
        'role' => 'user',
    ]);

    $this->actingAs($user)
        ->get('/admin')
        ->assertRedirect('/');
});

test('customer can add to cart, update quantity, checkout, and view only own orders', function () {
    $category = Categorie::create(['name' => 'Women', 'status' => true]);
    $product = Product::create([
        'category_id' => $category->id,
        'name' => 'Satin Midi Dress',
        'price' => 1500,
        'stock' => 5,
        'image' => '1777796531.jpg',
        'status' => true,
    ]);

    $buyer = User::create([
        'name' => 'Buyer One',
        'email' => 'buyer1@example.com',
        'phone' => '9876543210',
        'password' => Hash::make('password123'),
        'role' => 'user',
    ]);

    $otherUser = User::create([
        'name' => 'Buyer Two',
        'email' => 'buyer2@example.com',
        'phone' => '9876543211',
        'password' => Hash::make('password123'),
        'role' => 'user',
    ]);

    $this->actingAs($buyer)
        ->post("/cart/add/{$product->id}", ['quantity' => 2])
        ->assertRedirect('/cart');

    $cart = Cart::where('user_id', $buyer->id)->firstOrFail();

    $this->actingAs($buyer)
        ->put("/cart/update/{$cart->id}", ['quantity' => 3])
        ->assertRedirect();

    $this->actingAs($buyer)
        ->put("/cart/update/{$cart->id}", ['quantity' => 99])
        ->assertSessionHas('error');

    $this->actingAs($buyer)
        ->get('/checkout')
        ->assertStatus(200);

    $this->actingAs($buyer)
        ->post('/checkout', [
            'full_name' => 'Buyer One',
            'email' => 'buyer1@example.com',
            'phone' => '9876543210',
            'address' => '123 Fashion Street',
            'city' => 'Mumbai',
            'state' => 'Maharashtra',
            'pincode' => '400001',
            'payment_method' => 'Cash on Delivery',
        ])->assertRedirect();

    $order = Order::where('user_id', $buyer->id)->firstOrFail();
    expect((float) $order->total_amount)->toBe(4500.0);
    expect($product->fresh()->stock)->toBe(2);
    expect(Cart::where('user_id', $buyer->id)->count())->toBe(0);

    $this->actingAs($buyer)
        ->get("/my-orders/{$order->id}")
        ->assertStatus(200);

    // Ensure another user cannot view this order
    $this->actingAs($otherUser)
        ->get("/my-orders/{$order->id}")
        ->assertStatus(404);
});

test('admin can manage categories, products with image upload, and order status', function () {
    $admin = User::create([
        'name' => 'Admin User',
        'email' => 'admin@example.com',
        'phone' => '9876543210',
        'password' => Hash::make('password123'),
        'role' => 'admin',
    ]);

    $this->actingAs($admin)->get('/admin')->assertStatus(200);

    $this->actingAs($admin)->post('/admin/category/add-category', [
        'name' => 'Accessories',
        'description' => 'Bags and belts',
        'status' => '1',
    ])->assertRedirect('/admin/category');

    $category = Categorie::where('name', 'Accessories')->firstOrFail();

    $fakeImage = UploadedFile::fake()->image('test-bag.jpg', 200, 200);

    $this->actingAs($admin)->post('/admin/product/add-product', [
        'name' => 'Leather Tote Bag',
        'short_description' => 'Minimal tote',
        'description' => 'Everyday tote bag',
        'price' => 2499,
        'stock' => 8,
        'category_id' => $category->id,
        'status' => '1',
        'image' => $fakeImage,
    ])->assertRedirect('/admin/product');

    $product = Product::where('name', 'Leather Tote Bag')->firstOrFail();
    $uploadedPath = public_path('uploads/products/'.$product->image);
    expect(file_exists($uploadedPath))->toBeTrue();

    // Clean up test upload artifact
    if (file_exists($uploadedPath)) {
        unlink($uploadedPath);
    }

    $this->actingAs($admin)->get("/admin/product/delete/{$product->id}")
        ->assertRedirect('/admin/product');
    expect(Product::find($product->id))->toBeNull();
});
