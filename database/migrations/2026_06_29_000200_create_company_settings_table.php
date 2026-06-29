<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('company_settings', function (Blueprint $table) {
            $table->id();
            $table->string('company_name')->nullable();
            $table->string('brand_tagline')->nullable();
            $table->string('logo_path', 2048)->nullable();
            $table->string('favicon_path', 2048)->nullable();
            $table->string('support_email')->nullable();
            $table->string('sales_email')->nullable();
            $table->string('phone_number')->nullable();
            $table->string('whatsapp_number')->nullable();
            $table->string('address_line_1')->nullable();
            $table->string('address_line_2')->nullable();
            $table->string('city')->nullable();
            $table->string('state')->nullable();
            $table->string('country')->nullable();
            $table->string('pincode')->nullable();
            $table->string('website', 2048)->nullable();
            $table->string('gst_number')->nullable();
            $table->string('cin_number')->nullable();
            $table->string('support_hours')->nullable();
            $table->json('social_links')->nullable();
            $table->timestamps();
        });

        $this->seedFromExistingContent();
    }

    public function down(): void
    {
        Schema::dropIfExists('company_settings');
    }

    private function seedFromExistingContent(): void
    {
        $brand = $this->section('brand');
        $support = $this->section('support');
        $social = $this->section('social_links');
        $supportText = trim(implode("\n", array_filter([
            $support['short_description'] ?? null,
            $support['long_description'] ?? null,
        ])));

        DB::table('company_settings')->insert([
            'company_name' => $this->firstFilled($brand['title'] ?? null, config('app.name', 'Aaranya')),
            'brand_tagline' => $this->firstFilled($brand['badge_text'] ?? null, 'Premium Indian fashion'),
            'support_email' => $this->firstFilled($this->labelValue($supportText, 'Email'), $this->email($supportText), config('mail.from.address')),
            'phone_number' => $this->firstFilled($this->labelValue($supportText, 'Phone'), $this->phone($supportText)),
            'address_line_1' => $this->firstFilled($this->labelValue($supportText, 'Address')),
            'website' => $this->firstFilled($this->labelValue($supportText, 'Website'), config('app.url')),
            'gst_number' => $this->firstFilled($this->labelValue($supportText, 'GST'), $this->labelValue($supportText, 'GSTIN')),
            'social_links' => json_encode($this->socialLinks($social), JSON_THROW_ON_ERROR),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function section(string $sectionKey): array
    {
        if (! Schema::hasTable('page_contents')) {
            return [];
        }

        $row = DB::table('page_contents')
            ->where('page_key', 'footer')
            ->where('section_key', $sectionKey)
            ->first();

        if (! $row) {
            return [];
        }

        return [
            'title' => $row->title,
            'short_description' => $row->short_description,
            'long_description' => $row->long_description,
            'badge_text' => $row->badge_text,
            'extra_data' => $row->extra_data ? json_decode($row->extra_data, true) : [],
        ];
    }

    private function socialLinks(array $social): array
    {
        $items = data_get($social, 'extra_data.items', []);

        if (! is_array($items)) {
            return [];
        }

        $links = [
            'facebook' => null,
            'instagram' => null,
            'linkedin' => null,
            'x' => null,
            'youtube' => null,
            'pinterest' => null,
        ];

        foreach ($items as $item) {
            $label = Str::of((string) ($item['label'] ?? ''))->lower();
            $link = trim((string) ($item['link'] ?? ''));

            if ($link === '') {
                continue;
            }

            foreach (array_keys($links) as $key) {
                if ($label->contains($key === 'x' ? ['x', 'twitter'] : [$key])) {
                    $links[$key] = $link;
                }
            }
        }

        return $links;
    }

    private function labelValue(string $text, string $label): ?string
    {
        if (preg_match('/' . preg_quote($label, '/') . '\s*:\s*([^\n|]+)/i', $text, $matches) === 1) {
            return trim($matches[1]);
        }

        return null;
    }

    private function email(string $text): ?string
    {
        if (preg_match('/[A-Z0-9._%+\-]+@[A-Z0-9.\-]+\.[A-Z]{2,}/i', $text, $matches) === 1) {
            return $matches[0];
        }

        return null;
    }

    private function phone(string $text): ?string
    {
        if (preg_match('/(?:\+?\d[\d\s().-]{7,}\d)/', $text, $matches) === 1) {
            return trim($matches[0]);
        }

        return null;
    }

    private function firstFilled(mixed ...$values): ?string
    {
        foreach ($values as $value) {
            $value = trim((string) ($value ?? ''));

            if ($value !== '') {
                return $value;
            }
        }

        return null;
    }
};
