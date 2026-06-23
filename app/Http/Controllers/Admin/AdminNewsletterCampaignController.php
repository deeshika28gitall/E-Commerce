<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Jobs\SendNewsletterCampaignJob;
use App\Models\NewsletterCampaign;
use App\Models\NewsletterSubscriber;
use App\Services\NewsletterCampaignSender;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;
use Throwable;

class AdminNewsletterCampaignController extends Controller
{
    public function index(): View
    {
        return view('admin.newsletter-campaigns.index', [
            'campaigns' => NewsletterCampaign::query()
                ->latest()
                ->paginate(15)
                ->withQueryString(),
        ]);
    }

    public function create(): View
    {
        return view('admin.newsletter-campaigns.create', [
            'campaign' => new NewsletterCampaign(),
            'activeSubscriberCount' => $this->activeSubscriberCount(),
        ]);
    }

    public function store(Request $request, NewsletterCampaignSender $sender): RedirectResponse
    {
        $validated = $this->campaignValidator($request)->validate();

        $campaign = NewsletterCampaign::create([
            'subject' => $validated['subject'],
            'title' => $validated['title'] ?? null,
            'body' => $validated['body'],
            'status' => NewsletterCampaign::STATUS_DRAFT,
        ]);

        if ($request->input('action') === 'send') {
            return $this->send($campaign, $sender);
        }

        return redirect()
            ->route('admin.newsletter-campaigns.show', $campaign)
            ->with('admin_success', 'Newsletter campaign saved as draft.');
    }

    public function show(NewsletterCampaign $campaign): View
    {
        return view('admin.newsletter-campaigns.show', [
            'campaign' => $campaign->loadCount('logs'),
            'logs' => $campaign->logs()
                ->latest()
                ->paginate(25)
                ->withQueryString(),
            'activeSubscriberCount' => $this->activeSubscriberCount(),
        ]);
    }

    public function send(NewsletterCampaign $campaign, NewsletterCampaignSender $sender): RedirectResponse
    {
        if (! $campaign->isSendable()) {
            return back()->with('admin_error', 'This campaign has already been sent or is already in progress.');
        }

        $activeSubscriberCount = $this->activeSubscriberCount();

        if ($activeSubscriberCount < 1) {
            return back()->with('admin_error', 'At least one active newsletter subscriber is required before sending a campaign.');
        }

        if (config('queue.default') !== 'sync') {
            $campaign->forceFill([
                'total_recipients' => $activeSubscriberCount,
            ])->save();

            SendNewsletterCampaignJob::dispatch($campaign->id);

            return redirect()
                ->route('admin.newsletter-campaigns.show', $campaign)
                ->with('admin_success', 'Campaign send has been queued for active subscribers.');
        }

        $sender->sendToActiveSubscribers($campaign);

        return redirect()
            ->route('admin.newsletter-campaigns.show', $campaign)
            ->with('admin_success', 'Campaign sending completed.');
    }

    public function testSend(Request $request, NewsletterCampaignSender $sender): RedirectResponse
    {
        $validated = Validator::make($request->all(), [
            'test_email' => ['required', 'email:rfc', 'max:191'],
            'subject' => ['required', 'string', 'max:191'],
            'title' => ['nullable', 'string', 'max:191'],
            'body' => ['required', 'string'],
        ], [
            'test_email.required' => 'Enter a test email address.',
            'test_email.email' => 'Enter a valid test email address.',
            'subject.required' => 'Enter a campaign subject before sending a test.',
            'body.required' => 'Enter campaign body before sending a test.',
        ])->validate();

        $campaign = new NewsletterCampaign([
            'subject' => trim($validated['subject']),
            'title' => isset($validated['title']) ? trim((string) $validated['title']) : null,
            'body' => trim($validated['body']),
            'status' => NewsletterCampaign::STATUS_DRAFT,
        ]);

        try {
            $sender->sendTest($campaign, $validated['test_email']);
        } catch (Throwable $exception) {
            report($exception);

            return back()
                ->withInput()
                ->with('admin_error', 'Test email could not be sent. Please check mail configuration and try again.');
        }

        return back()
            ->withInput()
            ->with('admin_success', 'Test campaign email sent.');
    }

    public function destroy(NewsletterCampaign $campaign): RedirectResponse
    {
        $campaign->logs()->delete();
        $campaign->delete();

        return redirect()
            ->route('admin.newsletter-campaigns.index')
            ->with('admin_success', 'Newsletter campaign deleted successfully.');
    }

    private function campaignValidator(Request $request)
    {
        return Validator::make($request->all(), [
            'subject' => ['required', 'string', 'max:191'],
            'title' => ['nullable', 'string', 'max:191'],
            'body' => ['required', 'string'],
        ], [
            'subject.required' => 'Enter a campaign subject.',
            'body.required' => 'Enter the campaign message.',
        ]);
    }

    private function activeSubscriberCount(): int
    {
        return NewsletterSubscriber::query()
            ->where('status', NewsletterSubscriber::STATUS_ACTIVE)
            ->count();
    }
}
