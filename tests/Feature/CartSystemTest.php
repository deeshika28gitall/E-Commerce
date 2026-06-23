<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CartSystemTest extends TestCase
{
    use RefreshDatabase;

    public function test_add_to_cart_stores_item_and_updates_count(): void
    {
        $product = $this->createProduct(stock: 5);

        $response = $this->post(route('cart.store'), [
            'product_id' => $product->id,
            'quantity' => 2,
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('cart_success');
        $response->assertSessionHas("cart.items.{$product->id}.quantity", 2);

        $homeResponse = $this->get(route('home'));
        $homeResponse->assertSee('cart-count-badge');
        $homeResponse->assertSee('2');
    }

    public function test_adding_same_product_again_increases_quantity_up_to_stock(): void
    {
        $product = $this->createProduct(stock: 4);

        $this->post(route('cart.store'), [
            'product_id' => $product->id,
            'quantity' => 2,
        ]);

        $response = $this->post(route('cart.store'), [
            'product_id' => $product->id,
            'quantity' => 3,
        ]);

        $response->assertRedirect();
        $response->assertSessionHas("cart.items.{$product->id}.quantity", 4);
    }

    public function test_cart_page_renders_items_and_supports_quantity_update_and_remove(): void
    {
        $product = $this->createProduct(stock: 6, price: 2999, salePrice: 1999);

        $this->post(route('cart.store'), [
            'product_id' => $product->id,
            'quantity' => 2,
        ]);

        $cartResponse = $this->get(route('cart.index'));
        $cartResponse->assertOk();
        $cartResponse->assertSee($product->name);
        $cartResponse->assertSee('₹3,998');

        $updateResponse = $this->patch(route('cart.update', $product), [
            'direction' => 'increase',
        ]);

        $updateResponse->assertRedirect();
        $updateResponse->assertSessionHas("cart.items.{$product->id}.quantity", 3);

        $removeResponse = $this->delete(route('cart.destroy', $product));
        $removeResponse->assertRedirect();
        $removeResponse->assertSessionMissing("cart.items.{$product->id}");
    }

    public function test_buy_now_redirects_to_cart_with_selected_quantity(): void
    {
        $product = $this->createProduct(stock: 3);

        $response = $this->post(route('cart.buy-now'), [
            'product_id' => $product->id,
            'quantity' => 2,
        ]);

        $response->assertRedirect(route('cart.index'));
        $response->assertSessionHas("cart.items.{$product->id}.quantity", 2);
    }

    public function test_out_of_stock_product_cannot_be_added(): void
    {
        $product = $this->createProduct(stock: 0);

        $response = $this->post(route('cart.store'), [
            'product_id' => $product->id,
            'quantity' => 1,
        ]);

        $response->assertSessionHasErrors('product_id');
        $response->assertSessionMissing("cart.items.{$product->id}");
    }

    private function createProduct(int $stock, float $price = 1999, ?float $salePrice = 1499): Product
    {
        $category = Category::create([
            'name' => 'Women',
            'slug' => 'women-' . uniqid(),
            'description' => 'Women category',
            'hero_image' => 'https://example.com/category.jpg',
        ]);

        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Cart Test Product ' . uniqid(),
            'slug' => 'cart-test-product-' . uniqid(),
            'short_description' => 'Cart test short description',
            'long_description' => 'Cart test long description',
            'price' => $price,
            'sale_price' => $salePrice,
            'stock' => $stock,
            'main_image' => 'products/cart-test-product.jpg',
            'gallery_images' => [],
            'status' => 'active',
        ]);

        $product->categories()->attach($category->id);

        return $product;
    }
}
