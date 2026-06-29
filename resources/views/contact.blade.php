@extends('layouts.app')

@section('page_title', 'Contact ' . ($company->company_name ?? config('app.name', 'Aaranya')) . ' | ' . ($company->company_name ?? config('app.name', 'Aaranya')))

@section('content')
<section class="container py-5">
    <div class="soft-card p-4 p-lg-5">
        <div class="row g-4 align-items-start">
            <div class="col-lg-5">
                <span class="section-kicker">Contact</span>
                <h1 class="section-title mb-3">Tell us how we can help</h1>
                <p class="meta-note">Send us your enquiry and our team will get back to you soon.</p>
                <div class="d-grid gap-2 meta-note">
                    @if ($company->formattedAddress())
                        <span>Address: {{ $company->formattedAddress() }}</span>
                    @endif
                    @if ($company->primaryPhoneNumber())
                        <span>Primary Phone: <a href="tel:{{ preg_replace('/\s+/', '', $company->primaryPhoneNumber()) }}">{{ $company->primaryPhoneNumber() }}</a></span>
                    @endif
                    @if ($company->secondary_phone_number)
                        <span>Secondary Phone: <a href="tel:{{ preg_replace('/\s+/', '', $company->secondary_phone_number) }}">{{ $company->secondary_phone_number }}</a></span>
                    @endif
                    @if ($company->toll_free_number)
                        <span>Toll Free: <a href="tel:{{ preg_replace('/\s+/', '', $company->toll_free_number) }}">{{ $company->toll_free_number }}</a></span>
                    @endif
                    @if ($company->primaryWhatsAppNumber())
                        <span>Primary WhatsApp: {{ $company->primaryWhatsAppNumber() }}</span>
                    @endif
                    @if ($company->secondary_whatsapp_number)
                        <span>Secondary WhatsApp: {{ $company->secondary_whatsapp_number }}</span>
                    @endif
                    @if ($company->support_email)
                        <span>Email: <a href="mailto:{{ $company->support_email }}">{{ $company->support_email }}</a></span>
                    @endif
                    @if ($company->support_hours)
                        <span>Support Hours: {{ $company->support_hours }}</span>
                    @endif
                </div>
            </div>

            <div class="col-lg-7">
                @if (session('contact_success'))
                    <div class="alert alert-success rounded-4 border-0 shadow-sm" role="status">
                        {{ session('contact_success') }}
                    </div>
                @endif

                <form method="POST" action="{{ route('contact.store') }}" class="row g-3">
                    @csrf
                    <div class="col-md-6">
                        <label class="form-label" for="contact-name">Name</label>
                        <input id="contact-name" name="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name') }}" required minlength="2">
                        @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="contact-email">Email</label>
                        <input id="contact-email" name="email" type="email" class="form-control @error('email') is-invalid @enderror" value="{{ old('email') }}" required>
                        @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="contact-phone">Phone</label>
                        <input id="contact-phone" name="phone" class="form-control @error('phone') is-invalid @enderror" value="{{ old('phone') }}" inputmode="numeric" pattern="[0-9]{10}" required>
                        @error('phone') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="contact-subject">Subject</label>
                        <input id="contact-subject" name="subject" class="form-control @error('subject') is-invalid @enderror" value="{{ old('subject') }}" required>
                        @error('subject') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="contact-message">Message</label>
                        <textarea id="contact-message" name="message" rows="5" class="form-control @error('message') is-invalid @enderror" required minlength="10">{{ old('message') }}</textarea>
                        @error('message') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-12">
                        <button type="submit" class="btn btn-brand btn-lg px-4">Submit enquiry</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</section>
@endsection
