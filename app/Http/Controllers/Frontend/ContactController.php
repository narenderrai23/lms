<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Http\Requests\Frontend\ContactRequest;
use App\Mail\ContactEnquiryMail;
use App\Support\Frontend;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Modules\Course\Models\Course;

/**
 * The enquiry form in the contact section of the single page. Enquiries are
 * emailed to the address set under Admin → Settings → Email (falling back to
 * the app's mail "from" address); every outcome returns to "/#contact".
 */
class ContactController extends Controller
{
    public function send(ContactRequest $request): RedirectResponse
    {
        $back = Frontend::anchor('contact');

        // Honeypot: real visitors never see the "website" field. Bots that fill
        // it get the success message and nothing is sent.
        if ($request->filled('website')) {
            return redirect()->to($back)->with('contact_sent', true);
        }

        $data = $request->validated();

        $course = ! empty($data['course_id'])
            ? Course::query()->find($data['course_id'], ['id', 'title', 'code'])
            : null;

        $to = setting('email') ?: config('mail.from.address');

        try {
            Mail::to($to)->send(new ContactEnquiryMail($data, $course?->title, $request->ip()));
        } catch (\Throwable $e) {
            Log::error('Website enquiry could not be emailed', [
                'error' => $e->getMessage(),
                'email' => $data['email'],
            ]);

            return redirect()->to($back)
                ->withInput()
                ->with('contact_error', __('We could not send your message right now. Please call us or try again in a few minutes.'));
        }

        return redirect()->to($back)->with('contact_sent', true);
    }
}
