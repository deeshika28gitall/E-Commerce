<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Support\ImageStorage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class AdminCategoryController extends Controller
{
    public function index()
    {
        return view('admin.categories.index', [
            'categories' => Category::withCount('products')->latest()->paginate(12)->withQueryString(),
            'categoryChoices' => Category::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function create()
    {
        return view('admin.categories.create');
    }

    public function show(Category $category)
    {
        $category->loadCount('products');

        return view('admin.categories.show', [
            'category' => $category,
            'categoryChoices' => Category::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function edit(Category $category)
    {
        return view('admin.categories.edit', [
            'category' => $category,
        ]);
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => ['required', 'string', 'max:191'],
            'slug' => ['required', 'string', 'max:191', 'unique:categories,slug'],
            'description' => ['nullable', 'string'],
            'hero_image' => ['nullable', 'string', 'max:2048'],
            'hero_image_file' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,gif'],
            'hero_image_current' => ['nullable', 'string', 'max:2048'],
            'hero_image_remove' => ['nullable', 'boolean'],
        ]);

        $validator->after(function ($validator) use ($request): void {
            if ($request->hasFile('hero_image_file') || $request->boolean('hero_image_remove')) {
                return;
            }

            $heroImage = trim((string) $request->input('hero_image', ''));

            if ($heroImage !== '' && filter_var($heroImage, FILTER_VALIDATE_URL) === false) {
                $validator->errors()->add('hero_image', 'The hero image must be a valid URL.');
            }
        });

        $validated = $validator->validate();
        $heroImage = $this->resolveHeroImage($request, $validated['hero_image_current'] ?? null);

        Category::create([
            'name' => $validated['name'],
            'slug' => $validated['slug'],
            'description' => $validated['description'] ?? null,
            'hero_image' => $heroImage,
        ]);

        return redirect()->route('admin.categories.index')->with('admin_success', 'Category created successfully.');
    }

    public function update(Request $request, Category $category)
    {
        $validator = Validator::make($request->all(), [
            'name' => ['required', 'string', 'max:191'],
            'slug' => ['required', 'string', 'max:191', Rule::unique('categories', 'slug')->ignore($category->id)],
            'description' => ['nullable', 'string'],
            'hero_image' => ['nullable', 'string', 'max:2048'],
            'hero_image_file' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,gif'],
            'hero_image_current' => ['nullable', 'string', 'max:2048'],
            'hero_image_remove' => ['nullable', 'boolean'],
        ]);

        $validator->after(function ($validator) use ($request): void {
            if ($request->hasFile('hero_image_file') || $request->boolean('hero_image_remove')) {
                return;
            }

            $heroImage = trim((string) $request->input('hero_image', ''));

            if ($heroImage !== '' && filter_var($heroImage, FILTER_VALIDATE_URL) === false) {
                $validator->errors()->add('hero_image', 'The hero image must be a valid URL.');
            }
        });

        $validated = $validator->validate();
        $heroImage = $this->resolveHeroImage($request, $validated['hero_image_current'] ?? $category->hero_image);

        $category->update([
            'name' => $validated['name'],
            'slug' => $validated['slug'],
            'description' => $validated['description'] ?? null,
            'hero_image' => $heroImage,
        ]);

        return redirect()->route('admin.categories.index')->with('admin_success', 'Category updated successfully.');
    }

    public function destroy(Request $request, Category $category)
    {
        $categoryCount = Category::query()->count();

        if ($categoryCount <= 1) {
            return back()->with('admin_error', 'At least one category must remain.');
        }

        $hasProducts = $category->products()->exists();

        if (! $hasProducts) {
            $category->delete();

            return redirect()->route('admin.categories.index')->with('admin_success', 'Category deleted successfully.');
        }

        $validated = $request->validate([
            'delete_mode' => ['required', Rule::in(['reassign', 'delete_products'])],
            'target_category_id' => [
                'required_if:delete_mode,reassign',
                'nullable',
                'integer',
                Rule::exists('categories', 'id')->where(fn ($query) => $query->where('id', '!=', $category->id)),
            ],
        ], [
            'target_category_id.required_if' => 'Please choose a target category to reassign the products.',
        ]);

        if (($validated['delete_mode'] ?? null) === 'reassign') {
            $targetCategoryId = (int) $validated['target_category_id'];

            DB::transaction(function () use ($category, $targetCategoryId): void {
                $category->products()->get()->each(function ($product) use ($category, $targetCategoryId): void {
                    $categoryIds = $product->categories()->pluck('id')->all();
                    $categoryIds = array_values(array_unique(array_merge(
                        array_values(array_diff($categoryIds, [$category->id])),
                        [$targetCategoryId]
                    )));

                    $product->update([
                        'category_id' => $targetCategoryId,
                    ]);

                    $product->categories()->sync($categoryIds);
                });
                $category->delete();
            });

            return redirect()->route('admin.categories.index')->with('admin_success', 'Category deleted and products reassigned successfully.');
        }

        DB::transaction(function () use ($category): void {
            $category->products()->get()->each(function ($product) use ($category): void {
                $categoryIds = $product->categories()->pluck('id')->all();
                $categoryIds = array_values(array_diff($categoryIds, [$category->id]));

                $product->categories()->sync($categoryIds);

                if ((int) $product->category_id === (int) $category->id) {
                    $product->category_id = $categoryIds[0] ?? $product->category_id;
                    $product->save();
                }

                if (empty($categoryIds)) {
                    $product->delete();
                }
            });
            $category->delete();
        });

        return redirect()->route('admin.categories.index')->with('admin_success', 'Category deleted successfully.');
    }

    private function resolveHeroImage(Request $request, ?string $currentValue = null): string
    {
        $currentValue = trim((string) ($currentValue ?? ''));

        if ($request->boolean('hero_image_remove')) {
            return '';
        }

        if ($request->hasFile('hero_image_file')) {
            return ImageStorage::store(
                $request->file('hero_image_file'),
                'categories',
                $request->input('slug', $request->input('name', 'category'))
            );
        }

        $heroImage = trim((string) $request->input('hero_image', ''));

        if ($heroImage !== '') {
            return $heroImage;
        }

        return $currentValue;
    }
}
