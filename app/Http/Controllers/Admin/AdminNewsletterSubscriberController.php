<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\NewsletterSubscriber;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminNewsletterSubscriberController extends Controller
{
    public function index(Request $request)
    {
        $search = trim((string) $request->query('search', ''));

        $subscribers = NewsletterSubscriber::query()
            ->search($search)
            ->latest('subscribed_at')
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('admin.newsletter-subscribers.index', [
            'subscribers' => $subscribers,
            'search' => $search,
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $search = trim((string) $request->query('search', ''));
        $filename = 'newsletter-subscribers-' . now()->format('Y-m-d-His') . '.csv';

        return response()->streamDownload(function () use ($search): void {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['ID', 'Email', 'Status', 'Subscribed At', 'Created At']);

            NewsletterSubscriber::query()
                ->search($search)
                ->latest('subscribed_at')
                ->latest('id')
                ->chunk(200, function ($subscribers) use ($handle): void {
                    foreach ($subscribers as $subscriber) {
                        fputcsv($handle, [
                            $subscriber->id,
                            $subscriber->email,
                            $subscriber->status,
                            $subscriber->subscribed_at?->format('Y-m-d H:i:s'),
                            $subscriber->created_at?->format('Y-m-d H:i:s'),
                        ]);
                    }
                });

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv',
        ]);
    }
}
