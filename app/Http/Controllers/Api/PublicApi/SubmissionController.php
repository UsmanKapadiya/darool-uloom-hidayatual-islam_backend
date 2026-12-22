<?php

namespace App\Http\Controllers\Api\PublicApi;

use App\Http\Controllers\Controller;
use App\Models\AdmissionEnquiry;
use App\Models\ContactMessage;
use App\Models\Course;
use App\Models\Donation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Public form submissions. Rate limited in routes; a hidden "website" field acts
 * as a honeypot — bots that fill it get a fake success and nothing is stored.
 */
class SubmissionController extends Controller
{
    private const PHONE = ['required', 'string', 'regex:/^[0-9+\-\s()]{7,20}$/'];

    public function contact(Request $request): JsonResponse
    {
        if ($this->isBot($request)) {
            return $this->ok('Thank you! Your message has been sent.');
        }
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'email' => 'nullable|email|max:190|required_without:phone',
            'phone' => ['nullable', 'string', 'regex:/^[0-9+\-\s()]{7,20}$/', 'required_without:email'],
            'subject' => 'nullable|string|max:190',
            'message' => 'required|string|min:5|max:5000',
        ]);
        ContactMessage::create($data + ['ip' => $request->ip()]);

        return $this->ok('Thank you! Your message has been sent. We will get back to you soon, InshaAllah.');
    }

    public function donation(Request $request): JsonResponse
    {
        if ($this->isBot($request)) {
            return $this->ok('JazakAllahu Khayran!');
        }
        $data = $request->validate([
            'full_name' => 'required|string|max:120',
            'mobile' => self::PHONE,
            'email' => 'nullable|email|max:190',
            'amount' => 'required|numeric|min:1|max:10000000',
            'purpose' => 'required|string|max:60',
            'pan_number' => ['nullable', 'regex:/^[A-Za-z]{5}[0-9]{4}[A-Za-z]$/'],
            'city' => 'nullable|string|max:120',
            'payment_method' => 'nullable|in:bank_transfer,upi,cash,cheque',
            'reference_no' => 'nullable|string|max:120',
            'message' => 'nullable|string|max:2000',
        ], ['pan_number.regex' => 'Please enter a valid PAN (e.g. ABCDE1234F).']);

        if (! empty($data['pan_number'])) {
            $data['pan_number'] = strtoupper($data['pan_number']);
        }
        $donation = Donation::create($data + ['status' => 'pending', 'ip' => $request->ip()]);

        return $this->ok('JazakAllahu Khayran! Your donation details were received. Our office will confirm once the amount is credited.',
            ['reference' => 'DUHI-'.str_pad((string) $donation->id, 5, '0', STR_PAD_LEFT)]);
    }

    public function admission(Request $request): JsonResponse
    {
        if ($this->isBot($request)) {
            return $this->ok('Thank you! Your admission enquiry was received.');
        }
        $data = $request->validate([
            'student_name' => 'required|string|max:120',
            'guardian_name' => 'nullable|string|max:120',
            'phone' => self::PHONE,
            'email' => 'nullable|email|max:190',
            'date_of_birth' => 'nullable|date|before:today',
            'gender' => 'nullable|in:male,female',
            'city' => 'nullable|string|max:120',
            'course_id' => 'nullable|integer|exists:courses,id',
            'previous_education' => 'nullable|string|max:190',
            'message' => 'nullable|string|max:2000',
        ]);
        $data['course_name'] = isset($data['course_id']) ? Course::find($data['course_id'])?->title : null;
        AdmissionEnquiry::create($data + ['status' => 'new', 'ip' => $request->ip()]);

        return $this->ok('Thank you! Your admission enquiry was received. Our office will call you soon, InshaAllah.');
    }

    private function isBot(Request $request): bool
    {
        return filled($request->input('website'));
    }

    private function ok(string $message, array $extra = []): JsonResponse
    {
        return response()->json(['message' => $message] + $extra, 201);
    }
}
