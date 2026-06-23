<div class="admin-actions-cell admin-action-icons" role="group" aria-label="{{ $label ?? 'Row actions' }}">
    @isset($viewRoute)
        <a
            class="admin-action-btn admin-action-btn-view"
            href="{{ $viewRoute }}"
            aria-label="{{ $viewLabel ?? 'View' }}"
            title="{{ $viewLabel ?? 'View' }}"
            style="width:28px;height:28px;min-width:28px;max-width:28px;min-height:28px;max-height:28px;padding:0;display:inline-flex;align-items:center;justify-content:center;line-height:1;overflow:hidden;"
        >
            <svg width="14" height="14" viewBox="0 0 24 24" aria-hidden="true" focusable="false" style="width:14px;height:14px;min-width:14px;min-height:14px;max-width:14px;max-height:14px;display:block;flex:0 0 14px;">
                <path d="M2.1 12c1.8-4.4 6-7.4 9.9-7.4S20.1 7.6 21.9 12c-1.8 4.4-6 7.4-9.9 7.4S3.9 16.4 2.1 12Zm9.9-4.4A4.4 4.4 0 1 0 16.4 12a4.4 4.4 0 0 0-4.4-4.4Zm0 2.1A2.3 2.3 0 1 1 9.7 12a2.3 2.3 0 0 1 2.3-2.3Z" fill="currentColor"/>
            </svg>
            <span class="visually-hidden">{{ $viewLabel ?? 'View' }}</span>
        </a>
    @endisset

    @isset($editRoute)
        <a
            class="admin-action-btn admin-action-btn-edit"
            href="{{ $editRoute }}"
            aria-label="{{ $editLabel ?? 'Edit' }}"
            title="{{ $editLabel ?? 'Edit' }}"
            style="width:28px;height:28px;min-width:28px;max-width:28px;min-height:28px;max-height:28px;padding:0;display:inline-flex;align-items:center;justify-content:center;line-height:1;overflow:hidden;"
        >
            <svg width="14" height="14" viewBox="0 0 24 24" aria-hidden="true" focusable="false" style="width:14px;height:14px;min-width:14px;min-height:14px;max-width:14px;max-height:14px;display:block;flex:0 0 14px;">
                <path d="M3 17.25V21h3.75L18.81 8.94l-3.75-3.75L3 17.25Zm2.92 1.83H5v-.92l9.06-9.06.92.92-9.06 9.06ZM20.71 7.04a1 1 0 0 0 0-1.41l-2.34-2.34a1 1 0 0 0-1.41 0l-1.85 1.85 3.75 3.75 1.85-1.85Z" fill="currentColor"/>
            </svg>
            <span class="visually-hidden">{{ $editLabel ?? 'Edit' }}</span>
        </a>
    @endisset

    @isset($deleteRoute)
        @if (! ($deleteDisabled ?? false))
            <button
                class="admin-action-btn admin-action-btn-delete"
                type="button"
                data-bs-toggle="modal"
                data-bs-target="#{{ $deleteModalId }}"
                aria-label="{{ $deleteLabel ?? 'Delete' }}"
                title="{{ $deleteLabel ?? 'Delete' }}"
                style="width:28px;height:28px;min-width:28px;max-width:28px;min-height:28px;max-height:28px;padding:0;display:inline-flex;align-items:center;justify-content:center;line-height:1;overflow:hidden;"
            >
                <svg width="14" height="14" viewBox="0 0 24 24" aria-hidden="true" focusable="false" style="width:14px;height:14px;min-width:14px;min-height:14px;max-width:14px;max-height:14px;display:block;flex:0 0 14px;">
                    <path d="M9 3.75h6l.75 1.5H21v1.5h-1l-1 12A2.25 2.25 0 0 1 16.75 21H7.25A2.25 2.25 0 0 1 5 18.75l-1-12H3v-1.5h5.25L9 3.75Zm.94 0-.3.6h4.72l-.3-.6H9.94ZM8.5 8.25v8.5h1.5v-8.5h-1.5Zm5.5 0h-1.5v8.5H14v-8.5Z" fill="currentColor"/>
                </svg>
                <span class="visually-hidden">{{ $deleteLabel ?? 'Delete' }}</span>
            </button>
        @else
            <button
                class="admin-action-btn admin-action-btn-delete"
                type="button"
                disabled
                aria-disabled="true"
                aria-label="{{ $deleteDisabledLabel ?? ($deleteLabel ?? 'Delete') }}"
                title="{{ $deleteDisabledLabel ?? ($deleteLabel ?? 'Delete') }}"
                style="width:28px;height:28px;min-width:28px;max-width:28px;min-height:28px;max-height:28px;padding:0;display:inline-flex;align-items:center;justify-content:center;line-height:1;overflow:hidden;"
            >
                <svg width="14" height="14" viewBox="0 0 24 24" aria-hidden="true" focusable="false" style="width:14px;height:14px;min-width:14px;min-height:14px;max-width:14px;max-height:14px;display:block;flex:0 0 14px;">
                    <path d="M9 3.75h6l.75 1.5H21v1.5h-1l-1 12A2.25 2.25 0 0 1 16.75 21H7.25A2.25 2.25 0 0 1 5 18.75l-1-12H3v-1.5h5.25L9 3.75Zm.94 0-.3.6h4.72l-.3-.6H9.94ZM8.5 8.25v8.5h1.5v-8.5h-1.5Zm5.5 0h-1.5v8.5H14v-8.5Z" fill="currentColor"/>
                </svg>
                <span class="visually-hidden">{{ $deleteDisabledLabel ?? ($deleteLabel ?? 'Delete') }}</span>
            </button>
        @endif
    @endisset
</div>
