<?php

namespace App\Support;

use App\Models\PageContent;
use App\Services\Translation\TranslationService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\App;

class PageCms
{
    public static function pages(): array
    {
        return [
            'homepage' => [
                'label' => 'Homepage CMS',
                'preview' => route('home'),
            ],
            'women' => [
                'label' => 'Women Page CMS',
                'preview' => route('categories.show', 'women'),
            ],
            'men' => [
                'label' => 'Men Page CMS',
                'preview' => route('categories.show', 'men'),
            ],
            'new-arrivals' => [
                'label' => 'New Arrivals Page CMS',
                'preview' => route('categories.show', 'new-arrivals'),
            ],
            'offers' => [
                'label' => 'Offers Page CMS',
                'preview' => route('categories.show', 'offers'),
            ],
            'search' => [
                'label' => 'Search Page CMS',
                'preview' => route('search.index'),
            ],
            'product-detail' => [
                'label' => 'Product Detail Page CMS',
                'preview' => route('products.show', 'rose-gold-banarasi-saree'),
            ],
            'account' => [
                'label' => 'Account Page CMS',
                'preview' => route('account.profile'),
            ],
            'footer' => [
                'label' => 'Footer CMS',
                'preview' => route('home') . '#footer',
            ],
        ];
    }

    public static function definitions(): array
    {
        return [
            'homepage' => [
                'label' => 'Homepage CMS',
                'sections' => [
                    'hero' => [
                        'label' => 'Hero Section',
                        'defaults' => [
                            'badge_text' => 'New Season Collection',
                            'title' => 'Premium Indian Fashion for Every Occasion',
                            'short_description' => 'Shop women, men, festive styles, best sellers, and fresh arrivals from one polished catalog.',
                            'meta_title' => 'Aaranya | Premium Indian Fashion for Men & Women',
                            'meta_description' => 'Discover premium Indian fashion for men and women. Shop new arrivals, trending edits, festive collections, best sellers, and curated style picks at Aaranya.',
                            'meta_keywords' => 'premium Indian fashion, women dresses, men kurtas, festive wear, new arrivals, best sellers, fashion store',
                            'extra_data' => [
                                'ctas' => [
                                    ['label' => 'Shop Women', 'link' => '/categories/women'],
                                    ['label' => 'Shop Men', 'link' => '/categories/men'],
                                    ['label' => 'View Offers', 'link' => '/categories/offers'],
                                ],
                                'trust_line' => 'Easy returns • Secure checkout • Fast delivery',
                                'image_cards' => [
                                    [
                                        'label' => 'Women',
                                        'title' => 'Sarees, dresses, and occasion edits',
                                        'link' => '/categories/women',
                                        'image' => 'https://images.unsplash.com/photo-1496747611176-843222e1e57c?auto=format&fit=crop&w=900&q=80',
                                        'alt' => 'Woman wearing a premium floral dress',
                                    ],
                                    [
                                        'label' => 'Men',
                                        'title' => 'Kurtas, shirts, and refined staples',
                                        'link' => '/categories/men',
                                        'image' => 'https://images.unsplash.com/photo-1516762689617-e1cffcef479d?auto=format&fit=crop&w=900&q=80',
                                        'alt' => 'Premium men fashion flatlay',
                                    ],
                                    [
                                        'label' => 'Festive',
                                        'title' => 'Wedding-ready styles',
                                        'link' => '#festive',
                                        'image' => 'https://images.unsplash.com/photo-1610030469983-98e550d6193c?auto=format&fit=crop&w=900&q=80',
                                        'alt' => 'Festive Indian fashion outfit',
                                    ],
                                ],
                            ],
                        ],
                        'extra_data_keys' => ['ctas', 'trust_line', 'image_cards'],
                        'hidden_fields' => ['long_description', 'button_text', 'button_link', 'image_url', 'background_image_url', 'stats_number', 'stats_label', 'display_order', 'is_active'],
                    ],
                    'trending_now' => [
                        'label' => 'Trending Now',
                        'defaults' => [
                            'title' => 'The styles people are clicking today',
                            'short_description' => 'The styles people are clicking today',
                            'button_text' => 'See new arrivals',
                            'button_link' => '#new-arrivals',
                        ],
                    ],
                    'new_arrivals' => [
                        'label' => 'New Arrivals',
                        'defaults' => [
                            'title' => 'Fresh drops with a premium finish',
                            'button_text' => 'Browse best sellers',
                            'button_link' => '#best-sellers',
                        ],
                    ],
                    'best_sellers' => [
                        'label' => 'Best Sellers',
                        'defaults' => [
                            'title' => 'Customer-loved picks that keep selling',
                            'button_text' => 'See festive collection',
                            'button_link' => '#festive',
                        ],
                    ],
                    'offers' => [
                        'label' => 'Offers',
                        'defaults' => [
                            'title' => 'Best-value styles from the current catalog',
                            'short_description' => 'Deal-led picks surfaced directly from Products so the homepage stays in sync with the catalog.',
                            'button_text' => 'Shop offers',
                            'button_link' => route('categories.show', 'offers'),
                        ],
                    ],
                    'festive_collection' => [
                        'label' => 'Festive / Seasonal Collection',
                        'defaults' => [
                            'title' => 'Curated edits for weddings, pujas, getaways, and in-between days',
                            'short_description' => 'Build a wardrobe around moments that matter. This collection keeps the homepage seasonal without losing the product focus.',
                            'button_text' => 'Browse festive styles',
                            'button_link' => '#offers',
                        ],
                    ],
                    'why_shop' => [
                        'label' => 'Why Shop With Us',
                        'defaults' => [
                            'title' => 'A premium storefront built to feel easy and aspirational',
                            'short_description' => 'The experience is designed around discovery, clarity, and strong visuals, with fast paths to the most important collections.',
                            'extra_data' => [
                                'items' => [
                                    'Curated styles for men and women',
                                    'Seasonal edits that keep the homepage fresh',
                                    'Premium product-first layout inspired by leading Indian retailers',
                                    'Simple browsing with clear search and category paths',
                                ],
                            ],
                        ],
                    ],
                    'newsletter' => [
                        'label' => 'Newsletter',
                        'defaults' => [
                            'title' => 'Get first access to fresh drops and festive offers',
                            'short_description' => 'Stay ahead of the season with new arrival alerts, collection edits, and storewide updates.',
                            'button_text' => 'Subscribe',
                            'button_link' => '#newsletter',
                            'extra_data' => [
                                'help_text' => 'No spam. Only useful fashion updates and exclusive previews.',
                            ],
                        ],
                    ],
                ],
            ],
            'women' => [
                'label' => 'Women Page CMS',
                'sections' => [
                    'hero' => [
                        'label' => 'Hero',
                        'defaults' => [
                            'title' => 'Women Fashion',
                            'short_description' => 'Sarees, dresses, co-ords, and occasion edits for every mood.',
                            'button_text' => 'Browse women',
                            'button_link' => '#products',
                        ],
                    ],
                    'category_intro' => [
                        'label' => 'Category Intro',
                        'defaults' => [
                            'title' => 'Curated styles for every occasion',
                            'short_description' => 'Find polished daywear, festive statements, and effortless everyday pieces.',
                        ],
                    ],
                    'listing_heading' => [
                        'label' => 'Listing Heading',
                        'defaults' => [
                            'title' => 'Women picks',
                            'short_description' => 'Showing the most relevant styles for the current filters.',
                        ],
                    ],
                    'empty_state' => [
                        'label' => 'Empty State',
                        'defaults' => [
                            'title' => 'No styles found',
                            'short_description' => 'Try adjusting the filters to uncover more women’s fashion edits.',
                            'button_text' => 'Clear filters',
                            'button_link' => '#products',
                        ],
                    ],
                    'seo' => [
                        'label' => 'SEO',
                        'defaults' => [
                            'meta_title' => 'Women Fashion | Aaranya',
                            'meta_description' => 'Shop curated women fashion edits at Aaranya.',
                            'meta_keywords' => 'women fashion, sarees, dresses, co-ords, Indian fashion',
                        ],
                    ],
                ],
            ],
            'men' => [
                'label' => 'Men Page CMS',
                'sections' => [
                    'hero' => [
                        'label' => 'Hero',
                        'defaults' => [
                            'title' => 'Men Fashion',
                            'short_description' => 'Kurtas, shirts, layering pieces, and elevated everyday staples.',
                            'button_text' => 'Browse men',
                            'button_link' => '#products',
                        ],
                    ],
                    'category_intro' => [
                        'label' => 'Category Intro',
                        'defaults' => [
                            'title' => 'Refined wardrobe essentials',
                            'short_description' => 'From festive kurtas to smart casual layers, the edit stays sharp and easy to browse.',
                        ],
                    ],
                    'listing_heading' => [
                        'label' => 'Listing Heading',
                        'defaults' => [
                            'title' => 'Men picks',
                            'short_description' => 'Showing the most relevant styles for the current filters.',
                        ],
                    ],
                    'empty_state' => [
                        'label' => 'Empty State',
                        'defaults' => [
                            'title' => 'No styles found',
                            'short_description' => 'Try adjusting the filters to uncover more men’s fashion edits.',
                            'button_text' => 'Clear filters',
                            'button_link' => '#products',
                        ],
                    ],
                    'seo' => [
                        'label' => 'SEO',
                        'defaults' => [
                            'meta_title' => 'Men Fashion | Aaranya',
                            'meta_description' => 'Shop curated men fashion edits at Aaranya.',
                            'meta_keywords' => 'men fashion, kurtas, shirts, layering, Indian fashion',
                        ],
                    ],
                ],
            ],
            'new-arrivals' => [
                'label' => 'New Arrivals Page CMS',
                'sections' => [
                    'hero' => [
                        'label' => 'Hero',
                        'defaults' => [
                            'title' => 'Fresh drops with a premium finish',
                            'short_description' => 'New pieces arrive with the same clean product-first presentation.',
                            'button_text' => 'Browse new arrivals',
                            'button_link' => '#products',
                        ],
                    ],
                    'listing_heading' => [
                        'label' => 'Listing Heading',
                        'defaults' => [
                            'title' => 'New arrivals',
                            'short_description' => 'Freshly added styles, ready to shop.',
                        ],
                    ],
                    'badge_labels' => [
                        'label' => 'Badge Labels',
                        'defaults' => [
                            'badge_text' => 'Just in',
                            'extra_data' => [
                                'alt_badges' => ['Fresh drop', 'New'],
                            ],
                        ],
                    ],
                    'empty_state' => [
                        'label' => 'Empty State',
                        'defaults' => [
                            'title' => 'Nothing new right now',
                            'short_description' => 'Check back soon for fresh arrivals and seasonal edits.',
                            'button_text' => 'Browse all products',
                            'button_link' => '#products',
                        ],
                    ],
                    'seo' => [
                        'label' => 'SEO',
                        'defaults' => [
                            'meta_title' => 'New Arrivals | Aaranya',
                            'meta_description' => 'Discover the newest arrivals at Aaranya.',
                            'meta_keywords' => 'new arrivals, fashion drops, Indian fashion',
                        ],
                    ],
                ],
            ],
            'offers' => [
                'label' => 'Offers Page CMS',
                'sections' => [
                    'hero' => [
                        'label' => 'Hero',
                        'defaults' => [
                            'title' => 'Offers and style savings',
                            'short_description' => 'Browse deal-led edits without losing the premium storefront feel.',
                            'button_text' => 'Shop offers',
                            'button_link' => '#products',
                        ],
                    ],
                    'offers_heading' => [
                        'label' => 'Offers Heading',
                        'defaults' => [
                            'title' => 'Discounted styles',
                            'short_description' => 'Look for price-led edits across the current catalog.',
                        ],
                    ],
                    'discount_banner' => [
                        'label' => 'Discount Banner',
                        'defaults' => [
                            'title' => 'Save on selected styles',
                            'short_description' => 'Limited-time offers on curated pieces.',
                            'badge_text' => 'Offers live',
                        ],
                    ],
                    'empty_state' => [
                        'label' => 'Empty State',
                        'defaults' => [
                            'title' => 'No offers available right now',
                            'short_description' => 'Please check back later for more deal-led edits.',
                            'button_text' => 'Browse best sellers',
                            'button_link' => '#products',
                        ],
                    ],
                    'seo' => [
                        'label' => 'SEO',
                        'defaults' => [
                            'meta_title' => 'Offers | Aaranya',
                            'meta_description' => 'Shop offers and discounted fashion at Aaranya.',
                            'meta_keywords' => 'offers, discounts, sale fashion, Indian fashion',
                        ],
                    ],
                ],
            ],
            'search' => [
                'label' => 'Search Page CMS',
                'sections' => [
                    'hero' => [
                        'label' => 'Hero',
                        'defaults' => [
                            'title' => 'Find your next Aaranya style',
                            'short_description' => 'Search product names, category names, and short descriptions across the current catalog.',
                        ],
                    ],
                    'results_heading' => [
                        'label' => 'Results Heading',
                        'defaults' => [
                            'title' => 'Catalog results',
                            'short_description' => 'Use filters to narrow down the styles you want.',
                        ],
                    ],
                    'empty_search' => [
                        'label' => 'Empty Search',
                        'defaults' => [
                            'title' => 'Tell us what you are looking for',
                            'short_description' => 'Use the search bar above or the navbar search to find products by name, category, or description.',
                        ],
                    ],
                    'no_results' => [
                        'label' => 'No Results',
                        'defaults' => [
                            'title' => 'No products found',
                            'short_description' => 'Try a broader search like kurta, saree, linen, women, or men.',
                            'button_text' => 'Start a new search',
                            'button_link' => '#search',
                        ],
                    ],
                    'suggested_text' => [
                        'label' => 'Suggested Text',
                        'defaults' => [
                            'short_description' => 'Try kurta, saree, linen, women, or men.',
                        ],
                    ],
                    'seo' => [
                        'label' => 'SEO',
                        'defaults' => [
                            'meta_title' => 'Search | Aaranya',
                            'meta_description' => 'Search premium Indian fashion products at Aaranya.',
                            'meta_keywords' => 'search fashion products, kurta, saree, Indian fashion',
                        ],
                    ],
                ],
            ],
            'product-detail' => [
                'label' => 'Product Detail Page CMS',
                'sections' => [
                    'detail' => [
                        'label' => 'Product Info',
                        'defaults' => [
                            'title' => 'Product details',
                            'short_description' => 'Carefully curated product information and premium shopping labels.',
                            'button_text' => 'Add to cart',
                            'extra_data' => [
                                'stock_label' => 'In stock',
                                'buy_now_label' => 'Buy now',
                                'proceed_label' => 'Proceed to buy',
                                'delivery_info' => 'Premium packaging, fast dispatch, and order tracking on every shipment.',
                                'return_info' => 'Returns and exchanges follow the standard store policy shown at checkout.',
                            ],
                        ],
                    ],
                    'highlights' => [
                        'label' => 'Highlights',
                        'defaults' => [
                            'title' => 'Top highlights',
                            'short_description' => 'Key specifications shown near the product detail summary.',
                            'extra_data' => [
                                'items' => [
                                    ['label' => 'Material composition', 'value' => 'Premium woven fabric'],
                                    ['label' => 'Fit type', 'value' => 'Comfort fit'],
                                    ['label' => 'Sleeve type', 'value' => 'As shown'],
                                    ['label' => 'Collar style', 'value' => 'Round neck'],
                                    ['label' => 'Length', 'value' => 'Regular length'],
                                    ['label' => 'Country of origin', 'value' => 'India'],
                                ],
                            ],
                        ],
                    ],
                    'accordion_sections' => [
                        'label' => 'Accordion Sections',
                        'defaults' => [
                            'title' => 'More details',
                            'short_description' => 'Expandable product information that can be updated from CMS.',
                            'extra_data' => [
                                'items' => [
                                    [
                                        'title' => 'Style',
                                        'content' => 'Designed with a premium silhouette that balances polish and comfort. Pair it with statement accessories for occasion wear or keep it minimal for a refined everyday look.',
                                    ],
                                    [
                                        'title' => 'Item details',
                                        'content' => 'Fabric finish: soft and breathable. Cut: modern and easy to layer. Occasion: festive, casual, and dressy styling depending on how you accessorize.',
                                    ],
                                    [
                                        'title' => 'Care instructions',
                                        'content' => 'Gentle machine wash or dry clean as appropriate for the fabric. Wash with similar colours and dry in shade to preserve the finish.',
                                    ],
                                    [
                                        'title' => 'Shipping & returns',
                                        'content' => 'Orders are processed quickly. Delivery timing depends on location and stock availability. Returns and exchanges follow the standard store policy shown at checkout.',
                                    ],
                                ],
                            ],
                        ],
                    ],
                    'brand' => [
                        'label' => 'Brand / Manufacturer',
                        'defaults' => [
                            'title' => 'From the brand',
                            'short_description' => 'A polished fashion edit designed for contemporary wardrobes, special moments, and everyday confidence.',
                            'image_url' => null,
                            'badge_text' => 'Top Brand',
                            'extra_data' => [
                                'items' => [
                                    'Premium fabric feel with an elevated finish',
                                    'Styled for modern occasions and everyday wear',
                                    'Easy to pair with accessories, footwear, and layers',
                                ],
                            ],
                        ],
                    ],
                    'related_products' => [
                        'label' => 'Related Products',
                        'defaults' => [
                            'title' => 'More from this collection',
                            'short_description' => 'Suggested styles that complement the current product.',
                        ],
                    ],
                    'trust_badges' => [
                        'label' => 'Trust Badges',
                        'defaults' => [
                            'extra_data' => [
                                'items' => ['Secure payments', 'Fast dispatch', 'Easy returns'],
                            ],
                        ],
                    ],
                    'seo' => [
                        'label' => 'SEO',
                        'defaults' => [
                            'meta_title' => 'Product Detail',
                            'meta_description' => 'View premium product details at Aaranya.',
                            'meta_keywords' => 'product detail, Indian fashion, Aaranya',
                        ],
                    ],
                ],
            ],
            'account' => [
                'label' => 'Account Page CMS',
                'sections' => [
                    'profile' => [
                        'label' => 'Profile',
                        'defaults' => [
                            'title' => 'My Profile',
                            'short_description' => 'This is the account area for signed-in customers. Profile editing can be added in a later phase.',
                        ],
                    ],
                    'orders' => [
                        'label' => 'Orders',
                        'defaults' => [
                            'title' => 'My Orders',
                            'short_description' => 'Order tracking, invoices, and delivery updates can be added in the next phase.',
                        ],
                    ],
                    'empty_orders' => [
                        'label' => 'Empty Orders',
                        'defaults' => [
                            'title' => 'No orders yet',
                            'short_description' => 'Your order history will appear here once you place an order.',
                        ],
                    ],
                    'help' => [
                        'label' => 'Help Text',
                        'defaults' => [
                            'short_description' => 'Need help with your account? Reach out to support for guidance.',
                        ],
                    ],
                    'seo' => [
                        'label' => 'SEO',
                        'defaults' => [
                            'meta_title' => 'Account | Aaranya',
                            'meta_description' => 'Manage your Aaranya profile and orders.',
                            'meta_keywords' => 'account, profile, orders, Aaranya',
                        ],
                    ],
                ],
            ],
            'footer' => [
                'label' => 'Footer CMS',
                'sections' => [
                    'brand' => [
                        'label' => 'Brand Description',
                        'defaults' => [
                            'title' => config('app.name', 'Aaranya'),
                            'short_description' => 'Elevated ethnic and contemporary fashion for men and women, curated for festive moments, weddings, workdays, and weekend edits.',
                            'badge_text' => 'Premium Indian fashion',
                            'extra_data' => [
                                'trust_badges' => ['Secure payments', 'Fast dispatch', 'Easy returns'],
                            ],
                        ],
                    ],
                    'shop_links' => [
                        'label' => 'Shop Links',
                        'defaults' => [
                            'title' => 'Shop',
                            'extra_data' => [
                                'items' => [
                                    ['label' => 'Women', 'link' => '#women'],
                                    ['label' => 'Men', 'link' => '#men'],
                                    ['label' => 'New Arrivals', 'link' => '#new-arrivals'],
                                    ['label' => 'Best Sellers', 'link' => '#best-sellers'],
                                ],
                            ],
                        ],
                    ],
                    'collection_links' => [
                        'label' => 'Collection Links',
                        'defaults' => [
                            'title' => 'Collections',
                            'extra_data' => [
                                'items' => [
                                    ['label' => 'Festive', 'link' => '#festive'],
                                    ['label' => 'Trending Now', 'link' => '#trending'],
                                    ['label' => 'Reviews', 'link' => '#reviews'],
                                    ['label' => 'Newsletter', 'link' => '#newsletter'],
                                ],
                            ],
                        ],
                    ],
                    'support' => [
                        'label' => 'Support Text',
                        'defaults' => [
                            'title' => 'Visit us',
                            'short_description' => 'Designed for a premium Indian shopping experience with a product-first layout and clear seasonal edits.',
                            'long_description' => 'Email: support@aaranya.test',
                        ],
                    ],
                    'social_links' => [
                        'label' => 'Social Links',
                        'defaults' => [
                            'extra_data' => [
                                'items' => [],
                            ],
                        ],
                    ],
                ],
            ],
        ];
    }

    public static function definition(string $pageKey): array
    {
        return static::definitions()[$pageKey] ?? [];
    }

    public static function sectionDefinition(string $pageKey, string $sectionKey): array
    {
        return static::definition($pageKey)['sections'][$sectionKey] ?? [];
    }

    public static function pageLabel(string $pageKey): string
    {
        return static::pages()[$pageKey]['label'] ?? Str::headline($pageKey);
    }

    public static function previewUrl(string $pageKey): string
    {
        return static::pages()[$pageKey]['preview'] ?? route('home');
    }

    public static function imageUrl(mixed $value): ?string
    {
        $value = is_string($value) ? trim($value) : '';

        if ($value === '') {
            return null;
        }

        if (Str::startsWith($value, ['http://', 'https://', 'data:image'])) {
            $parts = parse_url($value);

            if (is_array($parts)) {
                $host = strtolower((string) ($parts['host'] ?? ''));
                $path = (string) ($parts['path'] ?? '');

                if (in_array($host, ['localhost', '127.0.0.1', '::1'], true) && Str::startsWith($path, '/storage/')) {
                    return $path;
                }
            }

            return $value;
        }

        if (Str::startsWith($value, ['/storage/', 'storage/'])) {
            return Str::startsWith($value, '/') ? $value : '/' . $value;
        }

        return '/storage/' . ltrim($value, '/');
    }

    public static function sections(string $pageKey): array
    {
        return static::definition($pageKey)['sections'] ?? [];
    }

    public static function section(string $pageKey, string $sectionKey, array $fallback = []): array
    {
        $section = static::sectionDefinition($pageKey, $sectionKey);
        $defaults = $section['defaults'] ?? [];
        $record = static::query($pageKey, $sectionKey);
        $recordData = $record ? static::translatedRecordData($record) : [];

        $base = [
            'title' => null,
            'short_description' => null,
            'long_description' => null,
            'button_text' => null,
            'button_link' => null,
            'image_url' => null,
            'background_image_url' => null,
            'badge_text' => null,
            'stats_number' => null,
            'stats_label' => null,
            'meta_title' => null,
            'meta_description' => null,
            'meta_keywords' => null,
            'display_order' => 0,
            'is_active' => true,
            'extra_data' => [],
        ];

        $sectionData = array_replace_recursive($base, $defaults, $fallback, $recordData);

        if ($record === null && App::getLocale() !== 'en') {
            $sectionData = static::translateSectionPayload($sectionData, $pageKey, $sectionKey);
        }

        return $sectionData;
    }

    protected static function translateSectionPayload(array $values, string $pageKey, string $sectionKey, string $prefix = ''): array
    {
        $translated = [];
        $service = app(TranslationService::class);
        $locale = App::getLocale();

        foreach ($values as $key => $value) {
            $path = $prefix === '' ? (string) $key : $prefix . '.' . $key;

            if (is_array($value)) {
                $translated[$key] = static::translateSectionPayload($value, $pageKey, $sectionKey, $path);
                continue;
            }

            if (! is_string($value)) {
                $translated[$key] = $value;
                continue;
            }

            $translated[$key] = $service->translateText($value, $locale, [
                'page_key' => $pageKey,
                'section_key' => $sectionKey,
                'field' => $path,
            ]) ?? $value;
        }

        return $translated;
    }

    protected static function translatedRecordData(PageContent $record): array
    {
        $fields = [
            'title',
            'short_description',
            'long_description',
            'button_text',
            'button_link',
            'image_url',
            'background_image_url',
            'badge_text',
            'stats_number',
            'stats_label',
            'meta_title',
            'meta_description',
            'meta_keywords',
            'display_order',
            'is_active',
        ];

        $data = array_filter($record->toArray(), static fn ($value) => ! is_null($value));
        $locale = App::getLocale();
        $service = app(TranslationService::class);

        foreach ($fields as $field) {
            if (! array_key_exists($field, $data)) {
                continue;
            }

            $data[$field] = $service->translateModelField($record, $field, $locale);
        }

        if (array_key_exists('extra_data', $data) && is_array($data['extra_data'])) {
            $data['extra_data'] = static::translateNestedSectionData($record, $data['extra_data'], 'extra_data', $locale);
        } elseif (array_key_exists('extra_data', $data) && is_string($data['extra_data'])) {
            $decoded = json_decode($data['extra_data'], true);

            if (is_array($decoded)) {
                $data['extra_data'] = static::translateNestedSectionData($record, $decoded, 'extra_data', $locale);
            }
        }

        return $data;
    }

    protected static function translateNestedSectionData(PageContent $record, array $values, string $prefix = '', ?string $locale = null): array
    {
        $translated = [];
        $locale = $locale ?? App::getLocale();
        $service = app(TranslationService::class);

        foreach ($values as $key => $value) {
            $field = $prefix === '' ? (string) $key : $prefix . '.' . $key;

            if (is_array($value)) {
                $translated[$key] = static::translateNestedSectionData($record, $value, $field, $locale);
                continue;
            }

            $cached = $service->cachedModelTranslation($record, $field, $locale);

            if (is_string($cached) && $cached !== '') {
                $translated[$key] = $cached;
                continue;
            }

            if (! is_string($value) || trim($value) === '') {
                $translated[$key] = $value;
                continue;
            }

            $resolved = $service->translateText($value, $locale, [
                'type' => $record::class,
                'field' => $field,
            ]);

            if (is_string($resolved) && trim($resolved) !== '' && $resolved !== $value) {
                $service->storeTranslation($record, $field, $locale, $resolved);
                $translated[$key] = $resolved;
            } else {
                $translated[$key] = $value;
            }
        }

        return $translated;
    }

    public static function value(string $pageKey, string $sectionKey, string $field, mixed $fallback = null): mixed
    {
        $section = static::section($pageKey, $sectionKey);

        return data_get($section, $field, $fallback);
    }

    public static function items(string $pageKey, string $sectionKey, array $fallback = []): array
    {
        $section = static::section($pageKey, $sectionKey, ['extra_data' => ['items' => $fallback]]);

        return Arr::get($section, 'extra_data.items', $fallback) ?: $fallback;
    }

    public static function query(string $pageKey, string $sectionKey): ?PageContent
    {
        return PageContent::query()
            ->where('page_key', $pageKey)
            ->where('section_key', $sectionKey)
            ->first();
    }

    public static function pageContents(string $pageKey)
    {
        return PageContent::query()
            ->forPage($pageKey)
            ->orderBy('display_order')
            ->orderBy('id')
            ->get()
            ->keyBy('section_key');
    }

    public static function pageUpdatedAt(string $pageKey): ?string
    {
        $updatedAt = PageContent::query()
            ->forPage($pageKey)
            ->max('updated_at');

        return $updatedAt ? Carbon::parse($updatedAt)->toIso8601String() : null;
    }

    public static function liveUpdatedAt(string $pageKey): ?string
    {
        $timestamps = array_filter([
            static::pageUpdatedAt($pageKey),
            $pageKey === 'footer' ? null : static::pageUpdatedAt('footer'),
        ]);

        if ($timestamps === []) {
            return null;
        }

        $latest = null;

        foreach ($timestamps as $timestamp) {
            $current = Carbon::parse($timestamp);

            if ($latest === null || $current->greaterThan($latest)) {
                $latest = $current;
            }
        }

        return $latest?->toIso8601String();
    }

    public static function liveSnapshot(string $pageKey): array
    {
        $sections = [];

        foreach (array_keys(static::sections($pageKey)) as $sectionKey) {
            $record = static::query($pageKey, $sectionKey);

            $sections[$sectionKey] = [
                'label' => static::sectionDefinition($pageKey, $sectionKey)['label'] ?? Str::headline($sectionKey),
                'updated_at' => $record?->updated_at?->toIso8601String(),
                'content' => static::section($pageKey, $sectionKey),
            ];
        }

        return [
            'page_key' => $pageKey,
            'page_label' => static::pageLabel($pageKey),
            'updated_at' => static::liveUpdatedAt($pageKey),
            'sections' => $sections,
            'footer' => $pageKey === 'footer' ? null : static::liveSnapshotSections('footer'),
        ];
    }

    public static function liveSnapshotSections(string $pageKey): array
    {
        $sections = [];

        foreach (array_keys(static::sections($pageKey)) as $sectionKey) {
            $record = static::query($pageKey, $sectionKey);

            $sections[$sectionKey] = [
                'label' => static::sectionDefinition($pageKey, $sectionKey)['label'] ?? Str::headline($sectionKey),
                'updated_at' => $record?->updated_at?->toIso8601String(),
                'content' => static::section($pageKey, $sectionKey),
            ];
        }

        return [
            'page_key' => $pageKey,
            'page_label' => static::pageLabel($pageKey),
            'updated_at' => static::pageUpdatedAt($pageKey),
            'sections' => $sections,
        ];
    }

    public static function extraDataGroups(string $pageKey, string $sectionKey, mixed $extraData = []): array
    {
        $current = is_array($extraData) ? $extraData : [];
        $defaults = data_get(static::sectionDefinition($pageKey, $sectionKey), 'defaults.extra_data', []);
        $template = is_array($defaults) ? $defaults : [];
        $allowedKeys = data_get(static::sectionDefinition($pageKey, $sectionKey), 'extra_data_keys');

        if (is_array($allowedKeys)) {
            $current = Arr::only($current, $allowedKeys);
            $template = Arr::only($template, $allowedKeys);
        }

        $groups = [];
        $scalars = [];
        $source = array_replace_recursive($template, $current);

        foreach ($source as $key => $value) {
            if (is_array($value)) {
                $groupRows = $value;
                $templateRows = is_array($template[$key] ?? null) ? $template[$key] : [];
                $groups[] = static::buildExtraDataGroup($key, $groupRows, $templateRows);
                continue;
            }

            $scalars[] = [
                'key' => (string) $key,
                'value' => $value,
            ];
        }

        if ($scalars !== []) {
            $groups[] = [
                'key' => '__root__',
                'label' => 'Key / Value',
                'kind' => 'key_value',
                'fields' => [
                    ['name' => 'key', 'label' => 'Key'],
                    ['name' => 'value', 'label' => 'Value'],
                ],
                'rows' => $scalars,
            ];
        }

        return $groups;
    }

    public static function fieldVisible(string $pageKey, string $sectionKey, string $field): bool
    {
        $hidden = data_get(static::sectionDefinition($pageKey, $sectionKey), 'hidden_fields', []);

        return ! is_array($hidden) || ! in_array($field, $hidden, true);
    }

    public static function normalizeExtraDataInput(string $pageKey, string $sectionKey, mixed $input): array
    {
        if (! is_array($input)) {
            return [];
        }

        $groups = static::extraDataGroups($pageKey, $sectionKey, static::section($pageKey, $sectionKey)['extra_data'] ?? []);
        $groupKinds = [];

        foreach ($groups as $group) {
            $groupKinds[$group['key']] = $group['kind'];
        }

        $output = [];

        foreach ($input as $groupKey => $rows) {
            if (! is_array($rows)) {
                continue;
            }

            if ($groupKey === '__root__') {
                foreach ($rows as $row) {
                    if (! is_array($row)) {
                        continue;
                    }

                    $key = trim((string) ($row['key'] ?? ''));
                    $value = static::normalizeExtraScalar($row['value'] ?? null);

                    if ($key !== '' && $value !== null) {
                        $output[$key] = $value;
                    }
                }

                continue;
            }

            $kind = $groupKinds[$groupKey] ?? 'object_rows';
            $rowList = array_values($rows);

            if ($kind === 'string_list') {
                $values = [];

                foreach ($rowList as $row) {
                    if (! is_array($row)) {
                        continue;
                    }

                    $value = static::normalizeExtraScalar($row['value'] ?? null);

                    if ($value !== null) {
                        $values[] = $value;
                    }
                }

                $output[$groupKey] = $values;
                continue;
            }

            $items = [];

            foreach ($rowList as $row) {
                if (! is_array($row)) {
                    continue;
                }

                $clean = [];

                foreach ($row as $field => $value) {
                    $normalized = static::normalizeExtraScalar($value);

                    if ($normalized !== null) {
                        $clean[$field] = $normalized;
                    }
                }

                if ($clean !== []) {
                    $items[] = $clean;
                }
            }

            $output[$groupKey] = $items;
        }

        return $output;
    }

    private static function buildExtraDataGroup(string $key, mixed $rows, mixed $templateRows = []): array
    {
        $label = Str::headline(str_replace('_', ' ', $key));
        $kind = 'object_rows';
        $fieldNames = [];
        $sourceRows = is_array($rows) ? $rows : [];
        $templateRows = is_array($templateRows) ? $templateRows : [];

        if (array_is_list($sourceRows)) {
            $firstRow = static::firstNonEmptyRow($sourceRows) ?? static::firstNonEmptyRow($templateRows);

            if (is_array($firstRow) && array_keys($firstRow) === ['value']) {
                $kind = 'string_list';
                $fieldNames = ['value'];
            } elseif (is_array($firstRow) && static::isLinkRow($firstRow)) {
                $kind = 'link_list';
                $fieldNames = ['label', 'link'];
            } elseif (is_array($firstRow)) {
                $kind = 'object_rows';
                $fieldNames = array_keys($firstRow);
            } else {
                $kind = 'string_list';
                $fieldNames = ['value'];
                $sourceRows = static::wrapScalarRows($sourceRows);
                $templateRows = static::wrapScalarRows($templateRows);
            }
        } else {
            $kind = 'key_value';
            $fieldNames = ['key', 'value'];
            $sourceRows = static::rowsFromAssoc($sourceRows);
            $templateRows = static::rowsFromAssoc($templateRows);
        }

        if ($sourceRows === [] && $templateRows !== []) {
            $sourceRows = $templateRows;
        }

        if ($sourceRows === []) {
            $sourceRows = [static::emptyRowForFields($fieldNames)];
        }

        return [
            'key' => $key,
            'label' => $label,
            'kind' => $kind,
            'fields' => static::fieldsFromNames($fieldNames),
            'rows' => $sourceRows,
        ];
    }

    private static function rowsFromAssoc(array $values): array
    {
        $rows = [];

        foreach ($values as $key => $value) {
            if (is_array($value)) {
                continue;
            }

            $normalized = static::normalizeExtraScalar($value);

            if ($normalized !== null) {
                $rows[] = ['key' => (string) $key, 'value' => $normalized];
            }
        }

        return $rows;
    }

    private static function wrapScalarRows(array $values): array
    {
        $rows = [];

        foreach ($values as $value) {
            $normalized = static::normalizeExtraScalar($value);

            if ($normalized !== null) {
                $rows[] = ['value' => $normalized];
            }
        }

        return $rows;
    }

    private static function firstNonEmptyRow(array $rows): ?array
    {
        foreach ($rows as $row) {
            if (is_array($row) && $row !== []) {
                return $row;
            }
        }

        return null;
    }

    private static function isLinkRow(array $row): bool
    {
        $keys = array_keys($row);

        sort($keys);

        return $keys === ['label', 'link'] || $keys === ['label', 'url'];
    }

    public static function isImageFieldName(string $fieldName): bool
    {
        $normalized = Str::of($fieldName)->lower();

        return $normalized->contains('image') || Str::endsWith((string) $normalized, ['_img', '_image', 'image_url', 'background_image_url']);
    }

    private static function fieldsFromNames(array $fieldNames): array
    {
        return array_values(array_map(static function (string $fieldName): array {
            return [
                'name' => $fieldName,
                'type' => static::isImageFieldName($fieldName) ? 'image' : 'text',
                'label' => match ($fieldName) {
                    'url', 'link' => 'URL',
                    'title' => 'Title / Text',
                    'alt' => 'Alt Text',
                    'value' => 'Value',
                    default => Str::headline(str_replace('_', ' ', $fieldName)),
                },
            ];
        }, $fieldNames));
    }

    private static function emptyRowForFields(array $fieldNames): array
    {
        $row = [];

        foreach ($fieldNames as $fieldName) {
            $row[$fieldName] = '';
        }

        return $row;
    }

    private static function normalizeExtraScalar(mixed $value): mixed
    {
        if (is_string($value)) {
            $value = trim($value);

            return $value === '' ? null : $value;
        }

        if (is_int($value) || is_float($value) || is_bool($value)) {
            return $value;
        }

        return $value !== null ? $value : null;
    }
}
