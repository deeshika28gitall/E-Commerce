@php
    $groupId = $sectionKey . '-' . $group['key'];
    $rows = $group['rows'] ?? [];
@endphp

<div class="cms-extra-group" data-cms-group="{{ $groupId }}">
    <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
        <div>
            <strong class="d-block">{{ $group['label'] }}</strong>
            <span class="small text-secondary">Add, remove, and reorder rows as needed.</span>
        </div>
        <button type="button" class="btn btn-outline-dark btn-sm" data-cms-add-row>Add More</button>
    </div>

    <div class="cms-extra-rows d-grid gap-2" data-cms-rows>
        @foreach ($rows as $index => $row)
            @include('admin.pages.extra-data-row', [
                'group' => $group,
                'row' => $row,
                'index' => $index,
                'sectionKey' => $sectionKey,
            ])
        @endforeach
    </div>

    <template data-cms-template>
        @include('admin.pages.extra-data-row', [
            'group' => $group,
            'row' => [],
            'index' => '__INDEX__',
            'sectionKey' => $sectionKey,
        ])
    </template>
</div>
