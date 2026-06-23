@php
    $categoryChoices = collect($categoryChoices ?? []);
    $otherCategories = $categoryChoices->where('id', '!=', $category->id)->values();
    $categoryCount = (int) ($categoryCount ?? $categoryChoices->count());
    $productCount = (int) ($category->products_count ?? 0);
    $canDelete = $categoryCount > 1;
@endphp

<div class="modal fade admin-delete-modal" id="{{ $modalId }}" tabindex="-1" aria-labelledby="{{ $modalId }}Label" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header border-0 pb-0 align-items-start">
                <div>
                    <p class="admin-kicker mb-1">Confirm delete</p>
                    <h2 class="modal-title h5 mb-0" id="{{ $modalId }}Label">Delete {{ $category->name }}</h2>
                </div>
                <button type="button" class="btn-close ms-3 mt-1" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <div class="modal-body pt-3">
                @if (! $canDelete)
                    <div class="alert alert-warning border-0 mb-0">
                        At least one category must remain. Add another category before deleting this one.
                    </div>
                @elseif ($productCount === 0)
                    <p class="admin-modal-copy mb-3">
                        This category has no linked products. You can delete it normally.
                    </p>

                    <form action="{{ route('admin.categories.destroy', $category) }}" method="POST" class="d-flex gap-2 justify-content-end flex-wrap">
                        @csrf
                        @method('DELETE')
                        <button type="button" class="btn btn-outline-dark" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-danger">Delete category</button>
                    </form>
                @else
                    <p class="admin-modal-copy mb-3">
                        This category has products. Please choose what to do with linked products.
                    </p>

                    <div class="d-grid gap-3">
                        <form action="{{ route('admin.categories.destroy', $category) }}" method="POST" class="d-grid gap-3">
                            @csrf
                            @method('DELETE')
                            <input type="hidden" name="delete_mode" value="reassign">

                            <div>
                                <label for="target-category-{{ $category->id }}" class="form-label">Reassign products to</label>
                                <select
                                    id="target-category-{{ $category->id }}"
                                    name="target_category_id"
                                    class="form-select"
                                    required
                                >
                                    <option value="">Select category</option>
                                    @foreach ($otherCategories as $otherCategory)
                                        <option value="{{ $otherCategory->id }}">{{ $otherCategory->name }}</option>
                                    @endforeach
                                </select>
                                <p class="admin-field-help">Products will move to the selected category, then this category will be deleted.</p>
                            </div>

                            <div class="d-flex gap-2 justify-content-end flex-wrap">
                                <button type="button" class="btn btn-outline-dark" data-bs-dismiss="modal">Cancel</button>
                                <button type="submit" class="btn btn-brand">Reassign products &amp; delete</button>
                            </div>
                        </form>

                        <form action="{{ route('admin.categories.destroy', $category) }}" method="POST" class="d-flex gap-2 justify-content-end flex-wrap">
                            @csrf
                            @method('DELETE')
                            <input type="hidden" name="delete_mode" value="delete_products">
                            <button type="button" class="btn btn-outline-dark" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn btn-danger">Delete category &amp; products</button>
                        </form>
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
