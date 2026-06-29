<?php

namespace App\Services;

use App\Models\CompanySetting;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Schema;
use Throwable;

class CompanyProfileService
{
    private ?CompanySetting $cached = null;

    public function current(): CompanySetting
    {
        if ($this->cached instanceof CompanySetting) {
            return $this->cached;
        }

        if ($this->tableExists()) {
            $setting = CompanySetting::query()->latest('id')->first();

            if ($setting) {
                return $this->cached = $setting;
            }
        }

        return $this->cached = new CompanySetting($this->fallbackAttributes());
    }

    public function clear(): void
    {
        $this->cached = null;
    }

    public function applyMailIdentity(): void
    {
        $company = $this->current();
        $config = [];

        if (filled($company->support_email)) {
            $config['mail.from.address'] = $company->support_email;
        }

        if (filled($company->company_name)) {
            $config['mail.from.name'] = $company->company_name;
        }

        if ($config !== []) {
            Config::set($config);
        }
    }

    public function name(): string
    {
        return $this->firstFilled($this->current()->company_name, config('app.name', 'Aaranya'));
    }

    public function tagline(): string
    {
        return $this->firstFilled($this->current()->brand_tagline, 'Premium Indian fashion');
    }

    public function supportEmail(): string
    {
        return $this->firstFilled($this->current()->support_email, config('mail.from.address'));
    }

    public function phone(): string
    {
        return $this->firstFilled($this->current()->primaryPhoneNumber());
    }

    public function websiteDisplay(): string
    {
        return $this->firstFilled($this->current()->websiteDisplay(), parse_url((string) config('app.url'), PHP_URL_HOST));
    }

    public function formattedAddress(string $separator = ', '): string
    {
        return $this->firstFilled($this->current()->formattedAddress($separator));
    }

    /**
     * @return array<string, string|null>
     */
    private function fallbackAttributes(): array
    {
        return [
            'company_name' => config('app.name', 'Aaranya'),
            'brand_tagline' => 'Premium Indian fashion',
            'support_email' => config('mail.from.address'),
            'website' => config('app.url'),
            'country' => 'India',
            'social_links' => [],
        ];
    }

    private function firstFilled(mixed ...$values): string
    {
        foreach ($values as $value) {
            $value = trim((string) ($value ?? ''));

            if ($value !== '') {
                return $value;
            }
        }

        return '';
    }

    private function tableExists(): bool
    {
        try {
            return Schema::hasTable('company_settings');
        } catch (Throwable) {
            return false;
        }
    }
}
