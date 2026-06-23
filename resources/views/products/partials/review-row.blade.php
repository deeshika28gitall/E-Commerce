@php
    $reviewRowClass = trim('review-row ' . ($rowClass ?? ''));
    $reviewRating = (int) ($review->rating ?? 0);
    $reviewDate = optional($review->approved_at ?? $review->created_at)->format('d M Y');
    $displayMediaItems = collect($review->display_media_items ?? []);
@endphp

<article class="{{ $reviewRowClass }}">
    <div class="review-row-header">
        <div class="review-row-author">
            <div class="review-row-name">{{ $review->name }}</div>
            <div class="review-row-meta">
                @if ($review->city)
                    <span>{{ $review->city }}</span>
                @endif
                @if ($reviewDate)
                    <span>{{ $reviewDate }}</span>
                @endif
            </div>
        </div>

        <div class="review-row-rating" aria-label="{{ $reviewRating }} out of 5 stars">
            <span class="review-row-rating-score">{{ number_format((float) $reviewRating, 1) }}</span>
            <span class="review-row-rating-stars" aria-hidden="true">
                @for ($i = 1; $i <= 5; $i++)
                    <span class="{{ $i <= $reviewRating ? 'is-filled' : '' }}">★</span>
                @endfor
            </span>
        </div>
    </div>

    <div class="review-row-body">
        <p class="review-row-message mb-0">{{ $review->review_message }}</p>

        @if ($displayMediaItems->isNotEmpty())
            <div class="review-row-media-grid mt-3">
                @foreach ($displayMediaItems as $media)
                    @php
                        $mediaType = data_get($media, 'type', 'image');
                        $mediaUrl = data_get($media, 'url');
                        $mediaName = data_get($media, 'name', 'Review media');
                        $isVideo = $mediaType === 'video';
                    @endphp
                    @if ($mediaUrl)
                        <button
                            type="button"
                            class="review-row-media review-row-media--{{ $isVideo ? 'video' : 'image' }}"
                            data-review-media-trigger
                            data-media-type="{{ $mediaType }}"
                            data-media-src="{{ $mediaUrl }}"
                            data-media-label="{{ $mediaName }}"
                            aria-label="Open {{ $mediaName }}"
                        >
                            @if ($isVideo)
                                <video class="review-row-media-preview" muted playsinline preload="metadata">
                                    <source src="{{ $mediaUrl }}">
                                </video>
                                <span class="review-row-media-badge">Video</span>
                            @else
                                <img
                                    class="review-row-media-preview"
                                    src="{{ $mediaUrl }}"
                                    alt="{{ $mediaName }}"
                                    loading="lazy"
                                    onerror="this.onerror=null;this.closest('button')?.remove();"
                                >
                            @endif
                        </button>
                    @endif
                @endforeach
            </div>
        @endif
    </div>
</article>
