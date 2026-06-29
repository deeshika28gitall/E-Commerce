<?php

namespace App\Models;

use App\Support\CompanyAssetStorage;
use Illuminate\Database\Eloquent\Model;

class CompanySetting extends Model
{
    protected $fillable = [
        'company_name',
        'brand_tagline',
        'logo_path',
        'favicon_path',
        'support_email',
        'sales_email',
        'phone_number',
        'whatsapp_number',
        'primary_phone_number',
        'secondary_phone_number',
        'toll_free_number',
        'primary_whatsapp_number',
        'secondary_whatsapp_number',
        'address_line_1',
        'address_line_2',
        'city',
        'state',
        'country',
        'pincode',
        'website',
        'gst_number',
        'cin_number',
        'support_hours',
        'social_links',
    ];

    protected function casts(): array
    {
        return [
            'social_links' => 'array',
        ];
    }

    public function logoUrl(): ?string
    {
        return CompanyAssetStorage::url($this->logo_path);
    }

    public function faviconUrl(): ?string
    {
        return CompanyAssetStorage::url($this->favicon_path);
    }

    public function formattedAddress(string $separator = ', '): string
    {
        return collect([
            $this->address_line_1,
            $this->address_line_2,
            trim(collect([$this->city, $this->state])->filter()->implode(', ')),
            trim(collect([$this->country, $this->pincode])->filter()->implode(' - '), ' -'),
        ])->filter(fn ($line) => filled($line))->implode($separator);
    }

    public function websiteDisplay(): ?string
    {
        $website = trim((string) $this->website);

        if ($website === '') {
            return null;
        }

        $host = parse_url($website, PHP_URL_HOST);

        return $host ?: $website;
    }

    public function primaryPhoneNumber(): ?string
    {
        return $this->firstFilled($this->primary_phone_number, $this->phone_number);
    }

    public function primaryWhatsAppNumber(): ?string
    {
        return $this->firstFilled($this->primary_whatsapp_number, $this->whatsapp_number);
    }

    /**
     * @return list<string>
     */
    public function phoneNumbers(): array
    {
        return $this->filledList([
            $this->primaryPhoneNumber(),
            $this->secondary_phone_number,
        ]);
    }

    /**
     * @return list<string>
     */
    public function whatsAppNumbers(): array
    {
        return $this->filledList([
            $this->primaryWhatsAppNumber(),
            $this->secondary_whatsapp_number,
        ]);
    }

    /**
     * @param array<int, mixed> $values
     * @return list<string>
     */
    private function filledList(array $values): array
    {
        return collect($values)
            ->map(fn ($value) => trim((string) ($value ?? '')))
            ->filter()
            ->unique()
            ->values()
            ->all();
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
}
