<?php

namespace App\Http\Controllers;

use App\Models\CustomerReview;
use App\Models\Product;
use App\Support\ReviewMediaStorage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Validator;

class ReviewController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        return $this->persistReview($request, null, back());
    }

    public function storeForProduct(Product $product, Request $request): RedirectResponse
    {
        return $this->persistReview(
            $request,
            $product,
            redirect()->to(route('products.show', $product) . '#product-reviews')
        );
    }

    private function persistReview(Request $request, ?Product $product, RedirectResponse $redirect): RedirectResponse
    {
        $validator = Validator::make($request->all(), [
            'rating' => [$product ? 'required' : 'nullable', 'integer', 'min:1', 'max:5'],
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['required', 'string', 'max:40'],
            'city' => ['required', 'string', 'max:120'],
            'review_message' => ['required', 'string', 'max:5000'],
            'media_images' => ['nullable', 'array', 'max:5'],
            'media_images.*' => ['file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
            'media_video' => ['nullable', 'file', 'mimes:mp4,webm', 'max:20480'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
        ], [
            'media_images.max' => 'You may upload up to 5 photos.',
            'media_images.*.image' => 'Each photo must be a valid image file.',
            'media_images.*.mimes' => 'Photos must be JPG, JPEG, PNG, or WEBP files.',
            'media_images.*.max' => 'Each photo must be 3 MB or smaller.',
            'media_video.mimes' => 'The video must be an MP4 or WEBM file.',
            'media_video.max' => 'The video must be 20 MB or smaller.',
            'image.image' => 'The photo must be a valid image file.',
            'image.mimes' => 'The photo must be JPG, JPEG, PNG, or WEBP.',
            'image.max' => 'The photo must be 3 MB or smaller.',
        ], [
            'media_images.*' => 'photo',
            'media_video' => 'video',
            'image' => 'photo',
        ]);

        $validator->after(function ($validator) use ($request) {
            $imageFiles = collect($request->file('media_images', []))
                ->filter(fn ($file) => $file instanceof UploadedFile && $file->isValid());
            $videoFile = $request->file('media_video');
            $legacyImage = $request->file('image');

            $totalFiles = $imageFiles->count()
                + ($videoFile instanceof UploadedFile && $videoFile->isValid() ? 1 : 0)
                + ($legacyImage instanceof UploadedFile && $legacyImage->isValid() ? 1 : 0);

            if ($imageFiles->count() > 5) {
                $validator->errors()->add('media_images', 'You may upload up to 5 images.');
            }

            if ($videoFile instanceof UploadedFile && $videoFile->isValid() && $totalFiles > 6) {
                $validator->errors()->add('media_video', 'You may upload up to 6 files in total.');
            } elseif ($totalFiles > 6) {
                $validator->errors()->add('media_images', 'You may upload up to 6 files in total.');
            }
        });

        if ($validator->fails()) {
            return $redirect->withErrors($validator)->withInput();
        }

        $validated = $validator->validated();
        $legacyImage = null;

        $hasNewMedia = $request->hasFile('media_images') || $request->hasFile('media_video');

        if (! $hasNewMedia && $request->hasFile('image') && $request->file('image')->isValid()) {
            $legacyImage = ReviewMediaStorage::storeImage($request->file('image'));
        }

        $review = CustomerReview::create([
            'product_id' => $product?->id,
            'rating' => $validated['rating'] ?? null,
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'],
            'city' => $validated['city'],
            'image' => $legacyImage,
            'review_message' => $validated['review_message'],
            'is_approved' => false,
            'approved_at' => null,
        ]);

        if ($hasNewMedia) {
            $this->storeReviewMedia($review, $request);
        }

        return $redirect->with('review_success', 'Thank you! Your review has been submitted and is awaiting approval.');
    }

    private function storeReviewMedia(CustomerReview $review, Request $request): void
    {
        $sortOrder = 0;

        foreach (collect($request->file('media_images', []))->filter(fn ($file) => $file instanceof UploadedFile && $file->isValid()) as $file) {
            $review->media()->create([
                'file_path' => ReviewMediaStorage::storeImage($file),
                'file_type' => 'image',
                'original_name' => $file->getClientOriginalName(),
                'sort_order' => $sortOrder++,
            ]);
        }

        $video = $request->file('media_video');

        if ($video instanceof UploadedFile && $video->isValid()) {
            $review->media()->create([
                'file_path' => ReviewMediaStorage::storeVideo($video),
                'file_type' => 'video',
                'original_name' => $video->getClientOriginalName(),
                'sort_order' => $sortOrder,
            ]);
        }
    }
}
