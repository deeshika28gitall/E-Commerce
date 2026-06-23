@extends('layouts.app')

@section('page_title', 'Language Settings | Aaranya Fashion')
@section('meta_description', 'Choose your preferred Aaranya browsing language.')

@section('content')
@php
    $selectedLanguage = old('language', $currentLanguage);
    $currentNotice = $languages[$selectedLanguage] ?? $languages['EN'];
    $noticePayload = collect($languages)->mapWithKeys(fn ($language, $code) => [
        $code => [
            'heading' => $language['notice_heading'],
            'text' => $language['notice_text'],
        ],
    ]);
    $buttonPayload = [
        'EN' => [
            'cancel' => 'Cancel',
            'save' => 'Save changes',
        ],
        'HI' => [
            'cancel' => 'रद्द करें',
            'save' => 'परिवर्तन सहेजें',
        ],
        'TA' => [
            'cancel' => 'ரத்து செய்',
            'save' => 'மாற்றங்களை சேமி',
        ],
        'TE' => [
            'cancel' => 'రద్దు చేయి',
            'save' => 'మార్పులను సేవ్ చేయి',
        ],
        'KN' => [
            'cancel' => 'ರದ್ದುಮಾಡಿ',
            'save' => 'ಬದಲಾವಣೆಗಳನ್ನು ಉಳಿಸಿ',
        ],
        'ML' => [
            'cancel' => 'റദ്ദാക്കുക',
            'save' => 'മാറ്റങ്ങൾ സംരക്ഷിക്കുക',
        ],
        'BN' => [
            'cancel' => 'বাতিল করুন',
            'save' => 'পরিবর্তন সংরক্ষণ করুন',
        ],
        'MR' => [
            'cancel' => 'रद्द करा',
            'save' => 'बदल जतन करा',
        ],
    ];
@endphp

<section
    class="container py-5 language-settings-page"
    data-language-settings-page
    data-language-notices='@json($noticePayload, JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_HEX_TAG)'
    data-language-buttons='@json($buttonPayload, JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_HEX_TAG)'
>
    <div class="row g-4 align-items-start">
        <div class="col-lg-7">
            <article class="soft-card p-4 p-lg-5">
                <span class="section-kicker">Preferences</span>
                <h1 class="section-title mb-3">Language Settings</h1>
                <p class="meta-note mb-4">Choose your preferred language for browsing, shopping, and communication.</p>

                <form id="language-settings-form" action="{{ route('language-settings.update') }}" method="POST">
                    @csrf
                    <input type="hidden" name="return_url" value="{{ $backUrl }}">

                    <div class="language-option-list">
                        @foreach ($languages as $code => $language)
                            <label class="language-settings-option">
                                <input type="radio" name="language" value="{{ $code }}" @checked($selectedLanguage === $code)>
                                <span>
                                    <strong>{{ $language['native'] }} - {{ $code }}</strong>
                                    <small>{{ $language['label'] }}</small>
                                </span>
                            </label>
                        @endforeach
                    </div>

                    @error('language')
                        <div class="alert alert-danger rounded-4 mt-3">{{ $message }}</div>
                    @enderror
                </form>
            </article>
        </div>

        <div class="col-lg-5">
            <aside class="soft-card p-4 p-lg-5 d-flex flex-column h-100">
                <span class="section-kicker">Translation notice</span>
                <h2 class="h3 mt-2" data-language-notice-heading>{{ $currentNotice['notice_heading'] }}</h2>
                <p class="meta-note mb-0" data-language-notice-text>{{ $currentNotice['notice_text'] }}</p>

                <div class="cart-summary-divider my-4"></div>

                <div class="d-flex flex-wrap gap-3 mt-auto" data-language-action-bar>
                    <a
                        href="{{ $backUrl }}"
                        class="btn btn-outline-dark rounded-pill px-4"
                        data-language-cancel-button
                    >
                        Cancel
                    </a>
                    <button
                        type="submit"
                        form="language-settings-form"
                        class="btn btn-brand rounded-pill px-4"
                        data-language-save-button
                    >
                        Save changes
                    </button>
                </div>
            </aside>
        </div>
    </div>
</section>
@endsection
