<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MailSetting;
use App\Services\MailSettingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Throwable;

class AdminMailSettingController extends Controller
{
    public function edit(MailSettingService $mailSettings): View
    {
        return view('admin.settings.smtp', [
            'setting' => $mailSettings->current(),
            'masker' => $mailSettings,
        ]);
    }

    public function update(Request $request, MailSettingService $mailSettings): RedirectResponse
    {
        $existing = $mailSettings->current();
        $validated = $this->validateSettings($request, $existing);

        $password = $request->filled('smtp_password')
            ? $validated['smtp_password']
            : $existing?->smtp_password;

        $payload = [
            'mailer' => $validated['mailer'],
            'host' => $validated['mailer'] === MailSetting::MAILER_SMTP ? trim((string) ($validated['host'] ?? '')) : null,
            'port' => $validated['mailer'] === MailSetting::MAILER_SMTP ? (int) $validated['port'] : null,
            'username' => $validated['mailer'] === MailSetting::MAILER_SMTP ? trim((string) ($validated['username'] ?? '')) : null,
            'smtp_password' => $password,
            'encryption' => $this->normalizeEncryption($validated['encryption'] ?? null),
            'from_email' => strtolower(trim($validated['from_email'])),
            'from_name' => trim($validated['from_name']),
            'is_active' => $request->boolean('is_active'),
        ];

        $setting = $existing
            ? tap($existing)->update($payload)
            : MailSetting::query()->create($payload);

        $mailSettings->apply($setting->refresh());

        return redirect()
            ->route('admin.settings.smtp.edit')
            ->with('admin_success', 'SMTP settings saved successfully.');
    }

    public function sendTest(Request $request, MailSettingService $mailSettings): RedirectResponse
    {
        $validated = $request->validate([
            'test_email' => ['required', 'email:rfc', 'max:191'],
        ]);

        $mailSettings->applyActiveSettings();

        try {
            Mail::raw('Your SMTP settings are working successfully.', function ($message) use ($validated): void {
                $message->to(strtolower(trim($validated['test_email'])))
                    ->subject('Aaranya SMTP Test Email');
            });

            return back()->with('admin_success', 'Test email sent successfully.');
        } catch (Throwable $exception) {
            Log::warning('SMTP test email failed.', [
                'exception' => $exception::class,
            ]);

            return back()
                ->withInput()
                ->with('admin_error', 'Test email could not be sent. Please check the saved SMTP settings and try again.');
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function validateSettings(Request $request, ?MailSetting $existing): array
    {
        $mailer = $request->input('mailer');
        $requiresSmtpPassword = $mailer === MailSetting::MAILER_SMTP
            && blank($existing?->smtp_password)
            && ! $request->filled('smtp_password');

        return $request->validate([
            'mailer' => ['required', Rule::in([MailSetting::MAILER_SMTP, MailSetting::MAILER_LOG])],
            'host' => ['required_if:mailer,smtp', 'nullable', 'string', 'max:255'],
            'port' => ['required_if:mailer,smtp', 'nullable', 'integer', 'between:1,65535'],
            'username' => ['required_if:mailer,smtp', 'nullable', 'string', 'max:255'],
            'smtp_password' => [$requiresSmtpPassword ? 'required' : 'nullable', 'string', 'max:255'],
            'encryption' => ['nullable', Rule::in(['tls', 'ssl', 'null'])],
            'from_email' => ['required', 'email:rfc', 'max:191'],
            'from_name' => ['required', 'string', 'max:191'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'smtp_password.required' => 'SMTP password is required when creating an SMTP configuration.',
        ]);
    }

    private function normalizeEncryption(?string $encryption): ?string
    {
        $encryption = strtolower(trim((string) $encryption));

        return in_array($encryption, ['tls', 'ssl'], true) ? $encryption : null;
    }
}
