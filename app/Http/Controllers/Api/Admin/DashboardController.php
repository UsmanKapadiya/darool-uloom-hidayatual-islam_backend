<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdmissionEnquiry;
use App\Models\ContactMessage;
use App\Models\Course;
use App\Models\Donation;
use App\Models\Event;
use App\Models\GalleryAlbum;
use App\Models\GalleryImage;
use App\Models\Magazine;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Carbon;

class DashboardController extends Controller
{
    public function __invoke(): JsonResponse
    {
        // Last 6 months of donation totals + enquiry counts (computed in PHP: DB-agnostic)
        $start = now()->startOfMonth()->subMonths(5);
        $months = collect(range(0, 5))->map(fn ($i) => $start->copy()->addMonths($i)->format('Y-m'));

        $donations = Donation::where('created_at', '>=', $start)->where('status', 'received')->get(['amount', 'created_at'])
            ->groupBy(fn ($d) => Carbon::parse($d->created_at)->format('Y-m'))->map->sum('amount');
        $admissions = AdmissionEnquiry::where('created_at', '>=', $start)->get(['created_at'])
            ->groupBy(fn ($d) => Carbon::parse($d->created_at)->format('Y-m'))->map->count();

        return response()->json([
            'counts' => [
                'courses' => Course::count(),
                'albums' => GalleryAlbum::count(),
                'photos' => GalleryImage::count(),
                'events' => Event::count(),
                'magazines' => Magazine::count(),
                'unread_messages' => ContactMessage::where('is_read', false)->count(),
                'new_admissions' => AdmissionEnquiry::where('status', 'new')->count(),
                'pending_donations' => Donation::where('status', 'pending')->count(),
            ],
            'donations' => [
                'received_total' => (float) Donation::where('status', 'received')->sum('amount'),
                'this_month' => (float) Donation::where('status', 'received')->where('created_at', '>=', now()->startOfMonth())->sum('amount'),
            ],
            'chart' => $months->map(fn ($m) => [
                'month' => Carbon::createFromFormat('Y-m', $m)->format('M Y'),
                'donations' => (float) ($donations[$m] ?? 0),
                'admissions' => (int) ($admissions[$m] ?? 0),
            ])->values(),
            'recent' => [
                'donations' => Donation::latest()->limit(5)->get(['id', 'full_name', 'amount', 'purpose', 'status', 'created_at']),
                'admissions' => AdmissionEnquiry::latest()->limit(5)->get(['id', 'student_name', 'course_name', 'phone', 'status', 'created_at']),
                'messages' => ContactMessage::latest()->limit(5)->get(['id', 'name', 'subject', 'is_read', 'created_at']),
            ],
        ]);
    }
}
