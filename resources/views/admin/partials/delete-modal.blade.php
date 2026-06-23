<div class="modal fade admin-delete-modal" id="{{ $modalId }}" tabindex="-1" aria-labelledby="{{ $modalId }}Label" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header border-0 pb-0 align-items-start">
                <div>
                    <p class="admin-kicker mb-1">Confirm delete</p>
                    <h2 class="modal-title h5 mb-0" id="{{ $modalId }}Label">{{ $title }}</h2>
                </div>
                <button type="button" class="btn-close ms-3 mt-1" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <div class="modal-body pt-3">
                <p class="admin-modal-copy mb-3">{{ $message }}</p>
                <form action="{{ $action }}" method="POST" class="d-flex gap-2 justify-content-end flex-wrap">
                    @csrf
                    @method('DELETE')
                    <button type="button" class="btn btn-outline-dark" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger">Delete</button>
                </form>
            </div>
        </div>
    </div>
</div>
