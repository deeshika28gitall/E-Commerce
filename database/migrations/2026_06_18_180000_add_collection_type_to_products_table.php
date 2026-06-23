<?php

use App\Models\Product;
use App\Support\CollectionMenu;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table): void {
            $table->string('collection_type', 191)->nullable()->after('long_description');
            $table->string('collection_type_slug', 191)->nullable()->index()->after('collection_type');
        });

        Product::query()
            ->select(['id', 'name', 'slug', 'collection_type', 'collection_type_slug', 'category_id'])
            ->orderBy('id')
            ->chunkById(100, function ($products): void {
                foreach ($products as $product) {
                    if (! empty($product->collection_type_slug)) {
                        continue;
                    }

                    $collectionType = $this->inferCollectionType($product->name, $product->slug);

                    if ($collectionType === null) {
                        continue;
                    }

                    $product->forceFill([
                        'collection_type' => $collectionType,
                        'collection_type_slug' => CollectionMenu::normalizeSlug($collectionType),
                    ])->saveQuietly();
                }
            });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table): void {
            $table->dropColumn(['collection_type', 'collection_type_slug']);
        });
    }

    private function inferCollectionType(?string $name, ?string $slug): ?string
    {
        $haystack = Str::lower(trim(($name ?? '') . ' ' . ($slug ?? '')));

        $rules = [
            'women' => [
                '/saree/' => 'Sarees',
                '/anarkali/' => 'Anarkalis',
                '/maxi[-\s]?dress/' => 'Dresses',
                '/dress/' => 'Dresses',
                '/lehenga/' => 'Lehenga Cholis',
                '/palazzo/' => 'Skirts & Palazzos',
                '/kurta\s*set/' => 'Kurtas & Suits',
                '/kurti|tunic|top/' => 'Kurtis, Tunics & Tops',
            ],
            'men' => [
                '/kurta\s*set/' => 'Kurtas & Kurta Sets',
                '/kurta/' => 'Kurtas & Kurta Sets',
                '/t[-\s]?shirt/' => 'T-Shirts',
                '/shirt/' => 'Casual Shirts',
                '/jacket/' => 'Jackets',
            ],
        ];

        foreach ($rules as $genderRules) {
            foreach ($genderRules as $pattern => $label) {
                if (preg_match($pattern, $haystack)) {
                    return $label;
                }
            }
        }

        return null;
    }
};
