<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ContactEnquiry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class AdminContactEnquiryController extends Controller
{
    public function index(Request $request)
    {
        $search = trim((string) $request->query('search', ''));
        $status = $request->query('status');

        $enquiries = ContactEnquiry::query()
            ->search($search)
            ->status(is_string($status) ? $status : null)
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('admin.contact-enquiries.index', [
            'enquiries' => $enquiries,
            'search' => $search,
            'status' => is_string($status) ? $status : 'all',
        ]);
    }

    public function show(ContactEnquiry $contactEnquiry)
    {
        return view('admin.contact-enquiries.show', [
            'enquiry' => $contactEnquiry,
        ]);
    }

    public function markRead(ContactEnquiry $contactEnquiry): RedirectResponse
    {
        $contactEnquiry->update([
            'status' => ContactEnquiry::STATUS_READ,
        ]);

        return back()->with('admin_success', 'Enquiry marked as read.');
    }

    public function markReplied(ContactEnquiry $contactEnquiry): RedirectResponse
    {
        $contactEnquiry->update([
            'status' => ContactEnquiry::STATUS_REPLIED,
        ]);

        return back()->with('admin_success', 'Enquiry marked as replied.');
    }
}
