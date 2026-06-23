@extends('layouts.admin')

@section('page_title', 'Create Newsletter Campaign')
@section('heading', 'Create Newsletter Campaign')

@section('topbar_actions')
    <a class="admin-link-button" href="{{ route('admin.newsletter-campaigns.index') }}">Back to campaigns</a>
@endsection

@section('content')
<section class="admin-card admin-form-card admin-form-card--wide newsletter-campaign-create-card">
    <div class="admin-card-header admin-card-header--actions-only">
        <span class="admin-muted">{{ $activeSubscriberCount }} active subscribers</span>
    </div>

    <form class="admin-form admin-page-form newsletter-campaign-form" method="POST" action="{{ route('admin.newsletter-campaigns.store') }}">
        @csrf
        @include('admin.newsletter-campaigns._form', ['campaign' => $campaign])
    </form>
</section>
@endsection
