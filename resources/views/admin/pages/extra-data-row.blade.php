@php
    $row = is_array($row ?? null) ? $row : [];
    $fields = $group['fields'] ?? [];
    $groupKey = $group['key'] ?? '__root__';
    $rowIndex = (string) ($index ?? '__INDEX__');
@endphp

<div class="cms-extra-row" data-cms-row>
    <div class="row g-2 align-items-end">
        @foreach ($fields as $field)
            @php
                $isImageField = ($field['type'] ?? 'text') === 'image';
                $columnClass = $isImageField || count($fields) === 1 ? 'col-12' : (count($fields) === 2 ? 'col-12 col-md-6' : 'col-12 col-md-4');
                $fieldName = $field['name'];
                $inputName = 'extra_data[' . $groupKey . '][' . $rowIndex . '][' . $fieldName . ']';
                $fieldId = $sectionKey . '-' . $groupKey . '-' . $rowIndex . '-' . $fieldName;
                $fieldValue = $row[$fieldName] ?? '';
                $fileName = 'extra_data_files[' . $groupKey . '][' . $rowIndex . '][' . $fieldName . ']';
                $currentName = 'extra_data_current[' . $groupKey . '][' . $rowIndex . '][' . $fieldName . ']';
                $removeName = 'extra_data_remove[' . $groupKey . '][' . $rowIndex . '][' . $fieldName . ']';
                $errorKey = 'extra_data.' . $groupKey . '.' . $rowIndex . '.' . $fieldName;
                $fileErrorKey = 'extra_data_files.' . $groupKey . '.' . $rowIndex . '.' . $fieldName;
                $currentValue = $fieldValue;
                $oldExtraData = old('extra_data', []);
                $oldValue = data_get($oldExtraData, $groupKey . '.' . $rowIndex . '.' . $fieldName);
                $urlValue = is_string($oldValue)
                    ? $oldValue
                    : (\Illuminate\Support\Str::startsWith((string) $fieldValue, ['http://', 'https://']) ? $fieldValue : '');
            @endphp
            <div class="{{ $columnClass }}">
                @if ($isImageField)
                    @include('admin.pages.image-field', [
                        'sectionKey' => $sectionKey,
                        'label' => $field['label'],
                        'fieldName' => $inputName,
                        'fileName' => $fileName,
                        'currentName' => $currentName,
                        'removeName' => $removeName,
                        'fileErrorKey' => $fileErrorKey,
                        'inputId' => $fieldId,
                        'currentValue' => $currentValue,
                        'urlValue' => $urlValue,
                        'errorKey' => $errorKey,
                        'help' => 'Upload an image or paste a direct image URL.',
                    ])
                @else
                    <label class="form-label" for="{{ $fieldId }}">
                        {{ $field['label'] }}
                    </label>
                    <input
                        id="{{ $fieldId }}"
                        type="text"
                        class="form-control"
                        name="{{ $inputName }}"
                        value="{{ $fieldValue }}"
                        data-field-name="{{ $fieldName }}"
                    >
                    @error($errorKey)
                        <p class="admin-field-error">{{ $message }}</p>
                    @enderror
                    @error($fileErrorKey)
                        <p class="admin-field-error">{{ $message }}</p>
                    @enderror
                @endif
            </div>
        @endforeach
        <div class="col-12 col-md-auto ms-md-auto d-flex justify-content-end">
            <button type="button" class="cms-remove-row" data-cms-remove-row aria-label="Remove row" title="Remove row">
                <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                    <path d="M9 3h6l1 2h4v2H4V5h4l1-2Zm1 6h2v8h-2V9Zm4 0h2v8h-2V9ZM6 7h12l-1 14H7L6 7Z" fill="currentColor"/>
                </svg>
                <span>Remove</span>
            </button>
        </div>
    </div>
</div>
