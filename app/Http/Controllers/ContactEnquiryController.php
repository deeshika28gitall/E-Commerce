<?php

namespace App\Http\Controllers;

use App\Models\ContactEnquiry;
use App\Notifications\ContactEnquiryAcknowledgementNotification;
use App\Notifications\ContactEnquiryAdminNotification;
use App\Services\CompanyProfileService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\View\View;
use Throwable;

class ContactEnquiryController extends Controller
{
    public function create(): View
    {
        return view('contact');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'email' => ['required', 'email:rfc', 'max:191'],
            'phone' => ['required', 'regex:/^\d{10}$/'],
            'subject' => ['required', 'string', 'max:160'],
            'message' => ['required', 'string', 'min:10', 'max:5000'],
        ], [
            'name.required' => 'Enter your name.',
            'name.min' => 'Name must be at least 2 characters.',
            'email.required' => 'Enter your email address.',
            'email.email' => 'Enter a valid email address.',
            'phone.required' => 'Enter your phone number.',
            'phone.regex' => 'Enter a valid 10-digit Indian phone number.',
            'subject.required' => 'Enter a subject.',
            'message.required' => 'Enter your message.',
            'message.min' => 'Message must be at least 10 characters.',
        ]);

        $enquiry = ContactEnquiry::create([
            'name' => trim($validated['name']),
            'email' => strtolower(trim($validated['email'])),
            'phone' => $validated['phone'],
            'subject' => trim($validated['subject']),
            'message' => trim($validated['message']),
            'status' => ContactEnquiry::STATUS_NEW,
        ]);

        $this->sendNotifications($enquiry);

        return back()->with('contact_success', 'Thank you. Your enquiry has been submitted successfully.');
    }

    private function sendNotifications(ContactEnquiry $enquiry): void
    {
        if (! $this->smtpConfigured()) {
            return;
        }

        try {
            Notification::route('mail', $this->adminEmail())
                ->notify(new ContactEnquiryAdminNotification($enquiry));

            Notification::route('mail', $enquiry->email)
                ->notify(new ContactEnquiryAcknowledgementNotification($enquiry));
        } catch (Throwable $exception) {
            Log::warning('Contact enquiry email notification failed.', [
                'enquiry_id' => $enquiry->id,
                'message' => $exception->getMessage(),
            ]);
        }
    }

    private function smtpConfigured(): bool
    {
        if (config('mail.default') === 'log') {
            return filled(config('mail.from.address'));
        }

        return config('mail.default') === 'smtp'
            && filled(config('mail.mailers.smtp.host'))
            && filled(config('mail.mailers.smtp.port'))
            && filled(config('mail.from.address'));
    }

    private function adminEmail(): string
    {
        return app(CompanyProfileService::class)->supportEmail();
    }
}
