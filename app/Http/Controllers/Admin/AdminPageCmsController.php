<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PageContent;
use App\Support\PageCms;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\ViewErrorBag;
use Illuminate\View\View;

class AdminPageCmsController extends Controller
{
    public function show(string $pageKey): View
    {
        abort_unless(array_key_exists($pageKey, PageCms::definitions()), 404);

        $sections = PageCms::sections($pageKey);
        $currentPage = max(1, (int) request()->integer('page', 1));
        $perPage = 4;
        $sectionKeys = array_keys($sections);
        $sectionSlice = array_slice($sectionKeys, ($currentPage - 1) * $perPage, $perPage, true);
        $sectionPageItems = array_intersect_key($sections, array_flip($sectionSlice));
        $paginator = new LengthAwarePaginator(
            $sectionPageItems,
            count($sections),
            $perPage,
            $currentPage,
            [
                'path' => request()->url(),
                'pageName' => 'page',
                'query' => request()->query(),
            ]
        );

        return view('admin.pages.show', [
            'pageKey' => $pageKey,
            'pageLabel' => PageCms::pageLabel($pageKey),
            'pageDefinition' => PageCms::definition($pageKey),
            'sections' => $paginator,
            'contents' => PageCms::pageContents($pageKey),
            'previewUrl' => PageCms::previewUrl($pageKey),
            'currentPage' => $currentPage,
        ]);
    }

    public function update(Request $request, string $pageKey, string $sectionKey): RedirectResponse|JsonResponse
    {
        abort_unless(array_key_exists($pageKey, PageCms::definitions()), 404);
        abort_unless(array_key_exists($sectionKey, PageCms::sections($pageKey)), 404);

        $currentSection = PageCms::section($pageKey, $sectionKey);
        $currentExtraData = is_array(data_get($currentSection, 'extra_data')) ? data_get($currentSection, 'extra_data') : [];
        $extraDataGroups = PageCms::extraDataGroups($pageKey, $sectionKey, $currentExtraData);

        $validator = Validator::make($request->all(), [
            'section_key' => ['required', 'string'],
            'title' => ['nullable', 'string', 'max:255'],
            'short_description' => ['nullable', 'string', 'max:500'],
            'long_description' => ['nullable', 'string'],
            'button_text' => ['nullable', 'string', 'max:120'],
            'button_link' => ['nullable', 'string', 'max:2048'],
            'image_url' => ['nullable', 'string', 'max:2048'],
            'image_url_file' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,gif'],
            'background_image_url' => ['nullable', 'string', 'max:2048'],
            'background_image_url_file' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,gif'],
            'image_url_current' => ['nullable', 'string', 'max:2048'],
            'background_image_url_current' => ['nullable', 'string', 'max:2048'],
            'image_url_remove' => ['nullable', 'boolean'],
            'background_image_url_remove' => ['nullable', 'boolean'],
            'badge_text' => ['nullable', 'string', 'max:120'],
            'stats_number' => ['nullable', 'string', 'max:60'],
            'stats_label' => ['nullable', 'string', 'max:120'],
            'meta_title' => ['nullable', 'string', 'max:255'],
            'meta_description' => ['nullable', 'string', 'max:500'],
            'meta_keywords' => ['nullable', 'string', 'max:500'],
            'display_order' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
            'extra_data' => ['nullable', 'array'],
            'extra_data_current' => ['nullable', 'array'],
            'extra_data_remove' => ['nullable', 'array'],
            'extra_data_files' => ['nullable', 'array'],
            'extra_data_files.*.*.*' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,gif'],
        ]);

        $validator->after(function ($validator) use ($request, $pageKey, $sectionKey, $extraDataGroups): void {
            if (! $request->hasFile('image_url_file') && ! $request->boolean('image_url_remove')) {
                $imageUrl = trim((string) $request->input('image_url', ''));

                if ($imageUrl !== '' && filter_var($imageUrl, FILTER_VALIDATE_URL) === false) {
                    $validator->errors()->add('image_url', 'The image url must be a valid URL.');
                }
            }

            if (! $request->hasFile('background_image_url_file') && ! $request->boolean('background_image_url_remove')) {
                $backgroundImageUrl = trim((string) $request->input('background_image_url', ''));

                if ($backgroundImageUrl !== '' && filter_var($backgroundImageUrl, FILTER_VALIDATE_URL) === false) {
                    $validator->errors()->add('background_image_url', 'The background image url must be a valid URL.');
                }
            }

            $extraDataInput = is_array($request->input('extra_data', [])) ? $request->input('extra_data', []) : [];
            $extraDataCurrent = is_array($request->input('extra_data_current', [])) ? $request->input('extra_data_current', []) : [];
            $extraDataRemove = is_array($request->input('extra_data_remove', [])) ? $request->input('extra_data_remove', []) : [];

            foreach ($extraDataGroups as $group) {
                $groupKey = $group['key'] ?? '';
                $fields = $group['fields'] ?? [];

                foreach ($fields as $field) {
                    if (($field['type'] ?? 'text') !== 'image') {
                        continue;
                    }

                    $fieldName = $field['name'] ?? '';

                    foreach (($extraDataInput[$groupKey] ?? []) as $rowKey => $row) {
                        $value = trim((string) data_get($row, $fieldName, ''));
                        $fileInput = "extra_data_files.$groupKey.$rowKey.$fieldName";

                        if ($value === '' || $request->hasFile($fileInput) || data_get($extraDataRemove, $groupKey . '.' . $rowKey . '.' . $fieldName)) {
                            continue;
                        }

                        if (filter_var($value, FILTER_VALIDATE_URL) === false) {
                            $validator->errors()->add(
                                "extra_data.$groupKey.$rowKey.$fieldName",
                                'The ' . $field['label'] . ' must be a valid URL.'
                            );
                        }
                    }
                }
            }
        });

        if ($validator->fails()) {
            $cmsPage = max(1, (int) $request->input('cms_page', 1));
            $redirectUrl = route('admin.pages.show', ['pageKey' => $pageKey, 'page' => $cmsPage]);

            if ($request->expectsJson()) {
                session()->flash('_old_input', $request->except(['image_url_file', 'background_image_url_file', 'extra_data_files']));
                session()->flash('errors', (new ViewErrorBag())->put('default', $validator->errors()));
                session()->flash('cms_open_section', $sectionKey);
                session()->flash('admin_error', 'Please fix the highlighted fields and try again.');

                return response()->json([
                    'message' => 'Please fix the highlighted fields and try again.',
                    'errors' => $validator->errors(),
                    'section_key' => $sectionKey,
                    'redirect_url' => $redirectUrl,
                ], 422);
            }

            return redirect()
                ->route('admin.pages.show', ['pageKey' => $pageKey, 'page' => $cmsPage])
                ->withInput($request->except(['image_url_file', 'background_image_url_file', 'extra_data_files']))
                ->withErrors($validator)
                ->with('cms_open_section', $sectionKey)
                ->with('admin_error', 'Please fix the highlighted fields and try again.');
        }

        $data = $validator->validated();
        $existingExtraData = $currentExtraData;
        $fieldValueForSave = static function (string $field, mixed $default = null) use ($pageKey, $sectionKey, $data, $currentSection) {
            if (! PageCms::fieldVisible($pageKey, $sectionKey, $field)) {
                return data_get($currentSection, $field, $default);
            }

            return $data[$field] ?? $default;
        };
        $imageUrl = PageCms::fieldVisible($pageKey, $sectionKey, 'image_url')
            ? $this->resolveCmsImageValue(
                $request,
                'image_url',
                'image_url_current',
                'image_url_remove',
                'image_url_file',
                $pageKey,
                $sectionKey
            )
            : data_get($currentSection, 'image_url');
        $backgroundImageUrl = PageCms::fieldVisible($pageKey, $sectionKey, 'background_image_url')
            ? $this->resolveCmsImageValue(
                $request,
                'background_image_url',
                'background_image_url_current',
                'background_image_url_remove',
                'background_image_url_file',
                $pageKey,
                $sectionKey
            )
            : data_get($currentSection, 'background_image_url');
        $rawExtraData = is_array($request->input('extra_data', [])) ? $request->input('extra_data', []) : [];
        $rawExtraData = $this->applyCmsExtraDataUploads(
            $request->file('extra_data_files', []),
            $rawExtraData,
            is_array($request->input('extra_data_current', [])) ? $request->input('extra_data_current', []) : [],
            is_array($request->input('extra_data_remove', [])) ? $request->input('extra_data_remove', []) : [],
            $pageKey,
            $sectionKey
        );
        $extraData = $request->has('extra_data_present')
            ? PageCms::normalizeExtraDataInput($pageKey, $sectionKey, $rawExtraData)
            : $existingExtraData;

        $cmsPage = max(1, (int) $request->input('cms_page', 1));

        $savedContent = PageContent::updateOrCreate(
            [
                'page_key' => $pageKey,
                'section_key' => $sectionKey,
            ],
            [
                'title' => $data['title'] ?? null,
                'short_description' => $data['short_description'] ?? null,
                'long_description' => $fieldValueForSave('long_description'),
                'button_text' => $fieldValueForSave('button_text'),
                'button_link' => $fieldValueForSave('button_link'),
                'image_url' => $imageUrl,
                'background_image_url' => $backgroundImageUrl,
                'badge_text' => $fieldValueForSave('badge_text'),
                'stats_number' => $fieldValueForSave('stats_number'),
                'stats_label' => $fieldValueForSave('stats_label'),
                'meta_title' => $data['meta_title'] ?? null,
                'meta_description' => $data['meta_description'] ?? null,
                'meta_keywords' => $data['meta_keywords'] ?? null,
                'display_order' => $fieldValueForSave('display_order', 0),
                'is_active' => (bool) $fieldValueForSave('is_active', true),
                'extra_data' => $extraData,
            ]
        );

        session()->forget([
            '_old_input',
            'errors',
            'cms_open_section',
            'admin_error',
        ]);

        if ($request->expectsJson()) {
            session()->flash('admin_success', PageCms::pageLabel($pageKey) . ' saved successfully.');
            session()->flash('cms_page', $cmsPage);

            return response()->json([
                'message' => PageCms::pageLabel($pageKey) . ' saved successfully.',
                'page_key' => $pageKey,
                'section_key' => $sectionKey,
                'page_updated_at' => PageCms::liveUpdatedAt($pageKey),
                'saved_at' => $savedContent->updated_at?->toIso8601String(),
                'section' => PageCms::section($pageKey, $sectionKey),
                'redirect_url' => route('admin.pages.show', ['pageKey' => $pageKey, 'page' => $cmsPage]),
            ]);
        }

        return redirect()
            ->route('admin.pages.show', ['pageKey' => $pageKey, 'page' => $cmsPage])
            ->with('admin_success', PageCms::pageLabel($pageKey) . ' saved successfully.')
            ->with('cms_page', $cmsPage);
    }

    private function resolveCmsImageValue(Request $request, string $inputName, string $currentName, string $removeName, string $fileName, string $pageKey, string $sectionKey): ?string
    {
        $file = $request->file($fileName);

        if ($file && method_exists($file, 'isValid') && $file->isValid()) {
            return $this->storeCmsUpload($file, $pageKey, $sectionKey, $inputName);
        }

        if ($request->boolean($removeName)) {
            return null;
        }

        $value = is_string($request->input($inputName)) ? trim($request->input($inputName)) : '';

        if ($value !== '') {
            return $value;
        }

        $current = is_string($request->input($currentName)) ? trim($request->input($currentName)) : '';

        return $current !== '' ? $current : null;
    }

    private function applyCmsExtraDataUploads(mixed $files, array $extraData, array $currentValues, array $removeValues, string $pageKey, string $sectionKey): array
    {
        if (! is_array($files)) {
            return $extraData;
        }

        foreach ($files as $groupKey => $rows) {
            if (! is_array($rows)) {
                continue;
            }

            foreach ($rows as $rowKey => $fields) {
                if (! is_array($fields)) {
                    continue;
                }

                foreach ($fields as $fieldName => $file) {
                    if (! $file || ! method_exists($file, 'isValid') || ! $file->isValid()) {
                        continue;
                    }

                    data_set(
                        $extraData,
                        $groupKey . '.' . $rowKey . '.' . $fieldName,
                        $this->storeCmsUpload($file, $pageKey, $sectionKey, $groupKey . '-' . $rowKey . '-' . $fieldName)
                    );
                }
            }
        }

        $groups = PageCms::extraDataGroups($pageKey, $sectionKey, PageCms::section($pageKey, $sectionKey)['extra_data'] ?? []);

        foreach ($groups as $group) {
            $groupKey = $group['key'] ?? '';
            $fields = $group['fields'] ?? [];

            foreach ($fields as $field) {
                if (($field['type'] ?? 'text') !== 'image') {
                    continue;
                }

                $fieldName = $field['name'] ?? '';

                foreach (array_keys($extraData[$groupKey] ?? []) as $rowKey) {
                    $file = data_get($files, $groupKey . '.' . $rowKey . '.' . $fieldName);
                    if ($file && method_exists($file, 'isValid') && $file->isValid()) {
                        continue;
                    }

                    if (data_get($removeValues, $groupKey . '.' . $rowKey . '.' . $fieldName)) {
                        data_set($extraData, $groupKey . '.' . $rowKey . '.' . $fieldName, null);
                        continue;
                    }

                    $value = trim((string) data_get($extraData, $groupKey . '.' . $rowKey . '.' . $fieldName, ''));

                    if ($value !== '') {
                        continue;
                    }

                    $current = trim((string) data_get($currentValues, $groupKey . '.' . $rowKey . '.' . $fieldName, ''));

                    if ($current !== '') {
                        data_set($extraData, $groupKey . '.' . $rowKey . '.' . $fieldName, $current);
                    }
                }
            }
        }

        return $extraData;
    }

    private function storeCmsUpload($file, string $pageKey, string $sectionKey, string $fieldName): string
    {
        $directory = 'cms/' . $pageKey . '/' . $sectionKey;
        $safeName = Str::slug($fieldName . '-' . now()->format('YmdHis')) . '-' . Str::random(8);
        $extension = strtolower($file->getClientOriginalExtension() ?: $file->extension() ?: 'jpg');
        $path = $file->storeAs($directory, $safeName . '.' . $extension, 'public');

        return $path;
    }
}
