<?php

namespace Database\Seeders;

use App\Models\PageContent;
use App\Support\PageCms;
use Illuminate\Database\Seeder;

class PageContentSeeder extends Seeder
{
    public function run(): void
    {
        foreach (PageCms::definitions() as $pageKey => $pageDefinition) {
            foreach ($pageDefinition['sections'] as $sectionKey => $sectionDefinition) {
                $defaults = $sectionDefinition['defaults'] ?? [];

                PageContent::updateOrCreate(
                    [
                        'page_key' => $pageKey,
                        'section_key' => $sectionKey,
                    ],
                    [
                        'title' => $defaults['title'] ?? null,
                        'short_description' => $defaults['short_description'] ?? null,
                        'long_description' => $defaults['long_description'] ?? null,
                        'button_text' => $defaults['button_text'] ?? null,
                        'button_link' => $defaults['button_link'] ?? null,
                        'image_url' => $defaults['image_url'] ?? null,
                        'background_image_url' => $defaults['background_image_url'] ?? null,
                        'badge_text' => $defaults['badge_text'] ?? null,
                        'stats_number' => $defaults['stats_number'] ?? null,
                        'stats_label' => $defaults['stats_label'] ?? null,
                        'meta_title' => $defaults['meta_title'] ?? null,
                        'meta_description' => $defaults['meta_description'] ?? null,
                        'meta_keywords' => $defaults['meta_keywords'] ?? null,
                        'display_order' => $defaults['display_order'] ?? 0,
                        'is_active' => $defaults['is_active'] ?? true,
                        'extra_data' => $defaults['extra_data'] ?? null,
                    ]
                );
            }
        }
    }
}
