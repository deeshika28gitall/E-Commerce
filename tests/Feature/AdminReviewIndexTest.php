<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\CustomerReview;
use App\Models\CustomerReviewMedia;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class AdminReviewIndexTest extends TestCase
{
    use RefreshDatabase;

    public function test_default_index_shows_all_reviews_newest_first_and_paginates(): void
    {
        Carbon::setTestNow('2026-06-18 09:00:00');

        [$admin, $product] = $this->createAdminAndProduct();

        CustomerReview::create([
            'product_id' => $product->id,
            'rating' => 5,
            'name' => 'Newest Review',
            'review_message' => 'New review message',
            'is_approved' => true,
            'approved_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        for ($i = 1; $i <= 12; $i++) {
            CustomerReview::create([
                'product_id' => $product->id,
                'rating' => 4,
                'name' => 'Older Review ' . $i,
                'review_message' => 'Older review message ' . $i,
                'is_approved' => $i % 2 === 0,
                'approved_at' => $i % 2 === 0 ? now()->subDays($i)->addHour() : null,
                'created_at' => now()->subDays($i),
                'updated_at' => now()->subDays($i),
            ]);
        }

        $response = $this->actingAs($admin)->get(route('admin.reviews.index'));

        $response->assertOk();
        $response->assertSee('13 reviews');
        $response->assertSee('All Products');
        $response->assertSeeInOrder(['Newest Review', 'Older Review 1']);

        $pageTwoResponse = $this->actingAs($admin)->get(route('admin.reviews.index', ['page' => 2]));
        $pageTwoResponse->assertOk();
        $pageTwoResponse->assertSee('Older Review 12');
        $pageTwoResponse->assertDontSee('Newest Review');
    }

    public function test_quick_filters_scope_pending_approved_media_and_recent_reviews(): void
    {
        Carbon::setTestNow('2026-06-18 09:00:00');

        [$admin, $product] = $this->createAdminAndProduct();

        CustomerReview::create([
            'product_id' => $product->id,
            'rating' => 5,
            'name' => 'Approved Review',
            'review_message' => 'Approved review message',
            'is_approved' => true,
            'approved_at' => now(),
            'created_at' => now()->subDay(),
            'updated_at' => now()->subDay(),
        ]);

        CustomerReview::create([
            'product_id' => $product->id,
            'rating' => 4,
            'name' => 'Pending Review',
            'review_message' => 'Pending review message',
            'is_approved' => false,
            'approved_at' => null,
            'created_at' => now()->subDays(2),
            'updated_at' => now()->subDays(2),
        ]);

        $mediaReview = CustomerReview::create([
            'product_id' => $product->id,
            'rating' => 5,
            'name' => 'Media Review',
            'review_message' => 'Media review message',
            'image' => 'reviews/media-review.jpg',
            'is_approved' => true,
            'approved_at' => now(),
            'created_at' => now()->subDays(3),
            'updated_at' => now()->subDays(3),
        ]);

        CustomerReviewMedia::create([
            'review_id' => $mediaReview->id,
            'file_path' => 'reviews/media-review-2.jpg',
            'file_type' => 'image',
            'original_name' => 'media-review-2.jpg',
            'sort_order' => 1,
        ]);

        CustomerReview::create([
            'product_id' => $product->id,
            'rating' => 4,
            'name' => 'Older Review',
            'review_message' => 'Older review message',
            'is_approved' => true,
            'approved_at' => now()->subDays(10),
            'created_at' => now()->subDays(10),
            'updated_at' => now()->subDays(10),
        ]);

        $pendingResponse = $this->actingAs($admin)->get(route('admin.reviews.index', ['filter' => 'pending']));
        $pendingResponse->assertOk();
        $pendingResponse->assertSee('Pending Review');
        $pendingResponse->assertDontSee('Approved Review');

        $approvedResponse = $this->actingAs($admin)->get(route('admin.reviews.index', ['filter' => 'approved']));
        $approvedResponse->assertOk();
        $approvedResponse->assertSee('Approved Review');
        $approvedResponse->assertDontSee('Pending Review');

        $mediaResponse = $this->actingAs($admin)->get(route('admin.reviews.index', ['filter' => 'media']));
        $mediaResponse->assertOk();
        $mediaResponse->assertSee('Media Review');
        $mediaResponse->assertDontSee('Pending Review');

        $recentResponse = $this->actingAs($admin)->get(route('admin.reviews.index', ['filter' => 'recent']));
        $recentResponse->assertOk();
        $recentResponse->assertSee('Approved Review');
        $recentResponse->assertSee('Pending Review');
        $recentResponse->assertDontSee('Older Review');
    }

    public function test_product_dropdown_combines_with_quick_filters(): void
    {
        Carbon::setTestNow('2026-06-18 09:00:00');

        [$admin, $product, $otherProduct] = $this->createTwoProductFixtures();

        $pendingProductResponse = $this->actingAs($admin)->get(route('admin.reviews.index', [
            'filter' => 'pending',
            'product_id' => $product->id,
        ]));

        $pendingProductResponse->assertOk();
        $pendingProductResponse->assertSee('Product Pending Review');
        $pendingProductResponse->assertDontSee('Product Approved Review');
        $pendingProductResponse->assertDontSee('Other Product Approved Review');

        $approvedAllProductsResponse = $this->actingAs($admin)->get(route('admin.reviews.index', [
            'filter' => 'approved',
        ]));

        $approvedAllProductsResponse->assertOk();
        $approvedAllProductsResponse->assertSee('Product Approved Review');
        $approvedAllProductsResponse->assertSee('Other Product Approved Review');
        $approvedAllProductsResponse->assertDontSee('Product Pending Review');
    }

    private function createAdminAndProduct(): array
    {
        $category = Category::create([
            'name' => 'Women',
            'slug' => 'women-' . uniqid(),
            'description' => 'Women category',
            'hero_image' => 'https://example.com/category.jpg',
        ]);

        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Demo Product',
            'slug' => 'demo-product-' . uniqid(),
            'short_description' => 'Demo short description',
            'long_description' => 'Demo long description',
            'price' => 1999,
            'sale_price' => 1499,
            'stock' => 10,
            'main_image' => 'products/demo-product.jpg',
            'gallery_images' => [],
            'status' => 'active',
        ]);

        $product->categories()->attach($category->id);

        $admin = User::create([
            'name' => 'Admin User',
            'email' => 'admin-' . uniqid() . '@example.com',
            'password' => 'password',
            'is_admin' => true,
        ]);

        return [$admin, $product];
    }

    private function createTwoProductFixtures(): array
    {
        $category = Category::create([
            'name' => 'Women',
            'slug' => 'women-' . uniqid(),
            'description' => 'Women category',
            'hero_image' => 'https://example.com/category.jpg',
        ]);

        $otherCategory = Category::create([
            'name' => 'Men',
            'slug' => 'men-' . uniqid(),
            'description' => 'Men category',
            'hero_image' => 'https://example.com/category-2.jpg',
        ]);

        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Product Review Product',
            'slug' => 'product-review-product-' . uniqid(),
            'short_description' => 'Demo short description',
            'long_description' => 'Demo long description',
            'price' => 1999,
            'sale_price' => 1499,
            'stock' => 10,
            'main_image' => 'products/demo-product.jpg',
            'gallery_images' => [],
            'status' => 'active',
        ]);

        $otherProduct = Product::create([
            'category_id' => $otherCategory->id,
            'name' => 'Other Product Review Product',
            'slug' => 'other-product-review-product-' . uniqid(),
            'short_description' => 'Demo short description',
            'long_description' => 'Demo long description',
            'price' => 2999,
            'sale_price' => 2499,
            'stock' => 10,
            'main_image' => 'products/demo-product-2.jpg',
            'gallery_images' => [],
            'status' => 'active',
        ]);

        $product->categories()->attach($category->id);
        $otherProduct->categories()->attach($otherCategory->id);

        $admin = User::create([
            'name' => 'Admin User',
            'email' => 'admin-' . uniqid() . '@example.com',
            'password' => 'password',
            'is_admin' => true,
        ]);

        CustomerReview::create([
            'product_id' => $product->id,
            'rating' => 3,
            'name' => 'Product Pending Review',
            'review_message' => 'Product pending review message',
            'is_approved' => false,
            'approved_at' => null,
            'created_at' => now()->subDay(),
            'updated_at' => now()->subDay(),
        ]);

        CustomerReview::create([
            'product_id' => $product->id,
            'rating' => 5,
            'name' => 'Product Approved Review',
            'review_message' => 'Product approved review message',
            'is_approved' => true,
            'approved_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        CustomerReview::create([
            'product_id' => $otherProduct->id,
            'rating' => 4,
            'name' => 'Other Product Approved Review',
            'review_message' => 'Other product approved review message',
            'is_approved' => true,
            'approved_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return [$admin, $product, $otherProduct];
    }
}
