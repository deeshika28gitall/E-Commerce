<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CheckoutAuthFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_checkout_redirects_to_login_and_login_returns_to_checkout_without_losing_cart(): void
    {
        $product = $this->createProductWithVariant();
        $user = User::create([
            'name' => 'Checkout User',
            'first_name' => 'Checkout',
            'last_name' => 'User',
            'email' => 'checkout-login-' . uniqid() . '@example.com',
            'mobile' => '98765' . random_int(10000, 99999),
            'password' => 'password',
        ]);

        $this->post(route('cart.store'), [
            'product_id' => $product->id,
            'variant_id' => $product->variants->first()->id,
            'quantity' => 1,
        ])->assertRedirect();

        $this->get(route('checkout.show'))
            ->assertRedirect(route('login'))
            ->assertSessionHas('url.intended', route('checkout.show'));

        $this->post(route('auth.login'), [
            'identifier' => $user->email,
            'password' => 'password',
        ])
            ->assertRedirect(route('checkout.show'));

        $this->assertAuthenticatedAs($user);
        $this->assertSessionHas("cart.items.{$product->variants->first()->id}.quantity", 1);
    }

    public function test_guest_register_redirects_back_to_checkout_and_preserves_cart(): void
    {
        $product = $this->createProductWithVariant();
        $variant = $product->variants->first();

        $this->post(route('cart.store'), [
            'product_id' => $product->id,
            'variant_id' => $variant->id,
            'quantity' => 1,
        ])->assertRedirect();

        $this->get(route('checkout.show'))
            ->assertRedirect(route('login'))
            ->assertSessionHas('url.intended', route('checkout.show'));

        $email = 'checkout-register-' . uniqid() . '@example.com';
        $mobile = '98765' . random_int(10000, 99999);

        $this->post(route('auth.register'), [
            'first_name' => 'Checkout',
            'last_name' => 'Register',
            'email' => $email,
            'mobile' => $mobile,
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])
            ->assertRedirect(route('checkout.show'));

        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', [
            'email' => $email,
            'mobile' => $mobile,
        ]);
        $this->assertSessionHas("cart.items.{$variant->id}.quantity", 1);
    }

    public function test_checkout_place_order_requires_authentication(): void
    {
        $product = $this->createProductWithVariant();
        $variant = $product->variants->first();

        $this->post(route('cart.store'), [
            'product_id' => $product->id,
            'variant_id' => $variant->id,
            'quantity' => 1,
        ])->assertRedirect();

        $this->post(route('checkout.place-order'), [
            'customer_name' => 'Guest User',
            'customer_email' => 'guest@example.com',
            'customer_phone' => '9876543210',
            'address_line_1' => '123 Main Street',
            'city' => 'Hyderabad',
            'state' => 'Telangana',
            'country' => 'India',
            'postal_code' => '500001',
        ])
            ->assertRedirect(route('login'))
            ->assertSessionHas('url.intended', route('checkout.show'));
    }

    private function createProductWithVariant(): Product
    {
        $category = Category::create([
            'name' => 'Women',
            'slug' => 'women-' . uniqid(),
            'description' => 'Women category',
            'hero_image' => 'https://example.com/category.jpg',
        ]);

        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Checkout Flow Product ' . uniqid(),
            'slug' => 'checkout-flow-product-' . uniqid(),
            'short_description' => 'Checkout flow test product',
            'long_description' => 'Checkout flow test long description',
            'price' => 1999,
            'sale_price' => 1299,
            'stock' => 5,
            'main_image' => 'products/checkout-flow-product.jpg',
            'gallery_images' => [],
            'status' => 'active',
        ]);

        $product->categories()->attach($category->id);
        $product->variants()->create([
            'color_name' => 'Default',
            'color_code' => null,
            'size_label' => 'One Size',
            'stock_quantity' => 5,
            'price_adjustment' => null,
            'sku' => 'CHK-' . uniqid(),
            'is_active' => true,
            'sort_order' => 0,
        ]);

        return $product->load('variants');
    }
}
