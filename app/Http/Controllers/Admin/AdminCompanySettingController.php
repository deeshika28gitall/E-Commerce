<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CompanySetting;
use App\Services\CompanyProfileService;
use App\Support\CompanyAssetStorage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminCompanySettingController extends Controller
{
    public function edit(CompanyProfileService $companyProfile): View
    {
        return view('admin.settings.company', [
            'setting' => $companyProfile->current(),
        ]);
    }

    public function update(Request $request, CompanyProfileService $companyProfile): RedirectResponse
    {
        $setting = CompanySetting::query()->latest('id')->first() ?: new CompanySetting();
        $validated = $request->validate($this->rules());

        $payload = collect($validated)
            ->except(['logo', 'favicon'])
            ->map(fn ($value) => is_string($value) ? trim($value) : $value)
            ->all();

        foreach (['instagram', 'facebook', 'youtube', 'linkedin', 'x', 'pinterest'] as $key) {
            $payload['social_links'][$key] = trim((string) $request->input("social_links.$key"));
        }

        $payload['phone_number'] = $payload['primary_phone_number'] ?? null;

        $payload['whatsapp_number'] = $payload['primary_whatsapp_number'] ?? null;

        if ($request->hasFile('logo')) {
            CompanyAssetStorage::delete($setting->logo_path);
            $payload['logo_path'] = CompanyAssetStorage::store($request->file('logo'));
        }

        if ($request->hasFile('favicon')) {
            CompanyAssetStorage::delete($setting->favicon_path);
            $payload['favicon_path'] = CompanyAssetStorage::store($request->file('favicon'));
        }

        $setting->fill($payload)->save();
        $companyProfile->clear();

        return redirect()
            ->route('admin.settings.company.edit')
            ->with('admin_success', 'Company information saved successfully.');
    }

    /**
     * @return array<string, mixed>
     */
    private function rules(): array
    {
        return [
            'company_name' => ['required', 'string', 'max:191'],
            'brand_tagline' => ['nullable', 'string', 'max:191'],
            'logo' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp,svg'],
            'favicon' => ['nullable', 'file', 'mimes:png,jpg,jpeg,webp,svg,ico'],
            'support_email' => ['nullable', 'email:rfc', 'max:191'],
            'sales_email' => ['nullable', 'email:rfc', 'max:191'],
            'primary_phone_number' => ['required', 'regex:/^[0-9+\-\s()]{7,20}$/', 'max:60'],
            'secondary_phone_number' => ['nullable', 'regex:/^[0-9+\-\s()]{7,20}$/', 'max:60'],
            'toll_free_number' => ['nullable', 'regex:/^[0-9+\-\s()]{7,20}$/', 'max:60'],
            'primary_whatsapp_number' => ['nullable', 'regex:/^[0-9+\-\s()]{7,20}$/', 'max:60'],
            'secondary_whatsapp_number' => ['nullable', 'regex:/^[0-9+\-\s()]{7,20}$/', 'max:60'],
            'address_line_1' => ['nullable', 'string', 'max:255'],
            'address_line_2' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:120'],
            'state' => ['nullable', 'string', 'max:120'],
            'country' => ['nullable', 'string', 'max:120'],
            'pincode' => ['nullable', 'string', 'max:40'],
            'website' => ['nullable', 'url', 'max:2048'],
            'gst_number' => ['nullable', 'string', 'max:80'],
            'cin_number' => ['nullable', 'string', 'max:80'],
            'support_hours' => ['nullable', 'string', 'max:191'],
            'social_links.facebook' => ['nullable', 'url', 'max:2048'],
            'social_links.instagram' => ['nullable', 'url', 'max:2048'],
            'social_links.linkedin' => ['nullable', 'url', 'max:2048'],
            'social_links.x' => ['nullable', 'url', 'max:2048'],
            'social_links.youtube' => ['nullable', 'url', 'max:2048'],
            'social_links.pinterest' => ['nullable', 'url', 'max:2048'],
        ];
    }
}
