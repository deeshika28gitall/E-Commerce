<?php

namespace App\Support;

use Illuminate\Support\Str;

class CollectionMenu
{
    public static function shell(string $gender): array
    {
        $gender = self::normalizeGender($gender);

        return [
            'label' => $gender === 'women' ? 'Women' : 'Men',
            'landing' => route('categories.show', $gender),
            'groups' => self::menu($gender),
        ];
    }

    public static function menu(string $gender): array
    {
        return match (self::normalizeGender($gender)) {
            'women' => self::womenMenu(),
            'men' => self::menMenu(),
            default => [],
        };
    }

    public static function labels(string $gender): array
    {
        return collect(self::menu($gender))
            ->flatMap(fn (array $group) => collect($group['items'] ?? [])->pluck('label'))
            ->values()
            ->all();
    }

    public static function options(): array
    {
        return collect(['women', 'men'])
            ->flatMap(fn (string $gender) => collect(self::menu($gender))
                ->flatMap(fn (array $group) => collect($group['items'] ?? [])
                    ->filter(fn (array $item) => ! empty($item['slug']))
                    ->map(fn (array $item) => [
                        'gender' => $gender,
                        'label' => $item['label'],
                        'slug' => $item['slug'],
                    ])))
            ->unique(fn (array $item) => $item['gender'] . '|' . $item['slug'])
            ->values()
            ->all();
    }

    public static function findLabel(string $gender, string $slug): ?string
    {
        $slug = self::normalizeSlug($slug);

        foreach (self::menu($gender) as $group) {
            foreach (($group['items'] ?? []) as $item) {
                if (($item['slug'] ?? null) === $slug) {
                    return $item['label'] ?? null;
                }
            }
        }

        return null;
    }

    public static function url(string $gender, string $labelOrSlug): string
    {
        return route('collections.show', [
            'gender' => self::normalizeGender($gender),
            'collection' => self::normalizeSlug($labelOrSlug),
        ]);
    }

    public static function normalizeGender(string $gender): string
    {
        return in_array(strtolower(trim($gender)), ['women', 'men'], true) ? strtolower(trim($gender)) : '';
    }

    public static function normalizeSlug(string $value): string
    {
        return Str::slug(trim($value));
    }

    private static function womenMenu(): array
    {
        return [
            [
                'heading' => 'Indian & Fusion Wear',
                'items' => [
                    self::item('Kurtas & Suits', 'kurtas-suits'),
                    self::item('Kurtis, Tunics & Tops', 'kurtis-tunics-tops'),
                    self::item('Sarees', 'sarees'),
                    self::item('Ethnic Wear', 'ethnic-wear'),
                    self::item('Leggings, Salwars & Churidars', 'leggings-salwars-churidars'),
                    self::item('Skirts & Palazzos', 'skirts-palazzos'),
                    self::item('Dress Materials', 'dress-materials'),
                    self::item('Lehenga Cholis', 'lehenga-cholis'),
                    self::item('Dupattas & Shawls', 'dupattas-shawls'),
                    self::item('Jackets', 'jackets'),
                ],
            ],
            [
                'heading' => 'Western Wear',
                'items' => [
                    self::item('Dresses', 'dresses'),
                    self::item('Tops', 'tops'),
                    self::item('T-Shirts', 't-shirts'),
                    self::item('Jeans', 'jeans'),
                    self::item('Trousers & Capris', 'trousers-capris'),
                    self::item('Shorts & Skirts', 'shorts-skirts'),
                    self::item('Co-ords', 'co-ords'),
                    self::item('Playsuits', 'playsuits'),
                    self::item('Jumpsuits', 'jumpsuits'),
                    self::item('Shrugs', 'shrugs'),
                    self::item('Sweaters & Sweatshirts', 'sweaters-sweatshirts'),
                ],
            ],
            [
                'heading' => 'Festive & Occasion Wear',
                'items' => [
                    self::item('Wedding Collection', 'wedding-collection'),
                    self::item('Party Wear', 'party-wear'),
                    self::item('Festive Sarees', 'festive-sarees'),
                    self::item('Designer Suits', 'designer-suits'),
                    self::item('Anarkalis', 'anarkalis'),
                    self::item('Gowns', 'gowns'),
                ],
            ],
            [
                'heading' => 'Offers & New',
                'items' => [
                    self::item('New Arrivals', 'new-arrivals'),
                    self::item('Best Sellers', 'best-sellers'),
                    self::item('Trending Now', 'trending-now'),
                    self::item('Offers', 'offers'),
                ],
            ],
        ];
    }

    private static function menMenu(): array
    {
        return [
            [
                'heading' => 'Topwear',
                'items' => [
                    self::item('T-Shirts', 't-shirts'),
                    self::item('Casual Shirts', 'casual-shirts'),
                    self::item('Formal Shirts', 'formal-shirts'),
                    self::item('Sweatshirts', 'sweatshirts'),
                    self::item('Sweaters', 'sweaters'),
                    self::item('Jackets', 'jackets'),
                    self::item('Blazers & Coats', 'blazers-coats'),
                    self::item('Suits', 'suits'),
                    self::item('Rain Jackets', 'rain-jackets'),
                ],
            ],
            [
                'heading' => 'Indian & Festive Wear',
                'items' => [
                    self::item('Kurtas & Kurta Sets', 'kurtas-kurta-sets'),
                    self::item('Sherwanis', 'sherwanis'),
                    self::item('Nehru Jackets', 'nehru-jackets'),
                    self::item('Dhotis', 'dhotis'),
                    self::item('Ethnic Sets', 'ethnic-sets'),
                    self::item('Festive Wear', 'festive-wear'),
                ],
            ],
            [
                'heading' => 'Bottomwear',
                'items' => [
                    self::item('Jeans', 'jeans'),
                    self::item('Casual Trousers', 'casual-trousers'),
                    self::item('Formal Trousers', 'formal-trousers'),
                    self::item('Shorts', 'shorts'),
                    self::item('Track Pants & Joggers', 'track-pants-joggers'),
                ],
            ],
            [
                'heading' => 'Offers & New',
                'items' => [
                    self::item('New Arrivals', 'new-arrivals'),
                    self::item('Best Sellers', 'best-sellers'),
                    self::item('Trending Now', 'trending-now'),
                    self::item('Offers', 'offers'),
                ],
            ],
        ];
    }

    private static function item(string $label, ?string $slug = null): array
    {
        return [
            'label' => $label,
            'slug' => self::normalizeSlug($slug ?: $label),
        ];
    }
}
