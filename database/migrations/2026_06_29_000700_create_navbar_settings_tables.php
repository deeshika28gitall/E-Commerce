<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('navbar_settings', function (Blueprint $table): void {
            $table->id();
            $table->boolean('show_logo')->default(true);
            $table->boolean('show_brand_name')->default(true);
            $table->boolean('show_brand_tagline')->default(true);
            $table->boolean('delivery_enabled')->default(true);
            $table->string('delivery_label')->default('Delivering to');
            $table->string('delivery_default_text')->default('India');
            $table->string('delivery_action_text')->default('Update location');
            $table->boolean('search_enabled')->default(true);
            $table->string('search_placeholder')->default('Search sarees, kurtas, sherwanis');
            $table->string('search_button_text')->default('Search');
            $table->boolean('language_selector_enabled')->default(true);
            $table->boolean('account_enabled')->default(true);
            $table->boolean('wishlist_enabled')->default(true);
            $table->boolean('cart_enabled')->default(true);
            $table->timestamps();
        });

        Schema::create('navbar_links', function (Blueprint $table): void {
            $table->id();
            $table->string('key')->nullable()->unique();
            $table->string('label');
            $table->string('destination', 2048);
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->boolean('opens_new_tab')->default(false);
            $table->timestamps();
        });

        DB::table('navbar_settings')->insert([
            'show_logo' => true,
            'show_brand_name' => true,
            'show_brand_tagline' => true,
            'delivery_enabled' => true,
            'delivery_label' => 'Delivering to',
            'delivery_default_text' => 'India',
            'delivery_action_text' => 'Update location',
            'search_enabled' => true,
            'search_placeholder' => 'Search sarees, kurtas, sherwanis',
            'search_button_text' => 'Search',
            'language_selector_enabled' => true,
            'account_enabled' => true,
            'wishlist_enabled' => true,
            'cart_enabled' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('navbar_links')->insert([
            $this->link('women', 'Women', 'route:categories.show:women', 10),
            $this->link('men', 'Men', 'route:categories.show:men', 20),
            $this->link('new-arrivals', 'New Arrivals', 'route:categories.show:new-arrivals', 30),
            $this->link('offers', 'Offers', 'route:offers.index', 40),
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('navbar_links');
        Schema::dropIfExists('navbar_settings');
    }

    private function link(string $key, string $label, string $destination, int $sortOrder): array
    {
        return [
            'key' => $key,
            'label' => $label,
            'destination' => $destination,
            'sort_order' => $sortOrder,
            'is_active' => true,
            'opens_new_tab' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ];
    }
};
