<?php

namespace App\Http\Controllers\Api\PublicApi;

use App\Http\Controllers\Controller;
use App\Models\Achievement;
use App\Models\BankAccount;
use App\Models\Course;
use App\Models\Event;
use App\Models\GalleryAlbum;
use App\Models\Introduction;
use App\Models\Magazine;
use App\Models\Notice;
use App\Models\Project;
use App\Models\Setting;
use App\Support\Media;
use App\Support\PublicCache;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Read-only, cached endpoints used by the public website. */
class SiteController extends Controller
{
    /** Layout data needed on every page (header, footer, nav). */
    public function site(): JsonResponse
    {
        return response()->json(PublicCache::remember('site', function () {
            $g = Setting::groups(['site', 'contact', 'social']);
            foreach (['logo', 'hero_image'] as $k) {
                $g['site'][$k.'_url'] = Media::url($g['site'][$k] ?? null);
            }

            return $g + [
                'languages' => Introduction::where('is_visible', true)->orderBy('sort_order')
                    ->get(['language', 'language_name', 'native_name', 'direction']),
            ];
        }));
    }

    public function home(): JsonResponse
    {
        return response()->json(PublicCache::remember('home', function () {
            $s = Setting::groups(['site', 'about', 'stats', 'donation']);
            $s['site']['hero_image_url'] = Media::url($s['site']['hero_image'] ?? null);
            $s['about']['image_url'] = Media::url($s['about']['image'] ?? null);
            $courses = Course::active()->get();

            return [
                'site' => $s['site'],
                'about' => $s['about'],
                'stats' => $s['stats']['items'] ?? [],
                'deeni_courses' => $courses->where('category', 'deeni')->values(),
                'skill_courses' => $courses->where('category', 'skill')->values(),
                'achievements' => Achievement::active()->get(),
                'projects' => Project::active()->get(),
                'notices' => Notice::current()->limit(6)->get(),
                'introductions' => Introduction::where('is_visible', true)->orderBy('sort_order')
                    ->get(['id', 'language', 'language_name', 'native_name', 'direction', 'title', 'image']),
                'magazines' => Magazine::where('is_published', true)->orderByDesc('issue_month')->orderByDesc('id')->limit(4)->get(),
                'albums' => GalleryAlbum::published()->withCount('images')->with('firstImage')
                    ->orderByDesc('is_featured')->limit(8)->get(),
                'events' => Event::where('is_published', true)->orderByDesc('is_live')->orderByDesc('event_date')->limit(3)->get(),
                'donation' => ['appeal' => $s['donation']['appeal'] ?? null],
            ];
        }));
    }

    public function about(): JsonResponse
    {
        return response()->json(PublicCache::remember('about', function () {
            $s = Setting::groups(['site', 'about', 'stats']);
            $s['about']['image_url'] = Media::url($s['about']['image'] ?? null);

            return [
                'site' => $s['site'],
                'about' => $s['about'],
                'stats' => $s['stats']['items'] ?? [],
                'achievements' => Achievement::active()->get(),
                'projects' => Project::active()->get(),
            ];
        }));
    }

    public function courses(Request $request): JsonResponse
    {
        $cat = in_array($request->query('category'), Course::CATEGORIES, true) ? $request->query('category') : null;

        return response()->json(PublicCache::remember('courses:'.($cat ?? 'all'), fn () => [
            'data' => Course::where('is_active', true)->when($cat, fn ($q) => $q->where('category', $cat))
                ->orderBy('category')->orderBy('sort_order')->orderBy('id')->get(), // Deeni first, then skill
        ]));
    }

    public function course(string $slug): JsonResponse
    {
        $course = Course::where('slug', $slug)->where('is_active', true)->firstOrFail();

        return response()->json(['data' => $course, 'related' => Course::active()
            ->where('category', $course->category)->whereKeyNot($course->id)->limit(4)->get()]);
    }

    public function projects(): JsonResponse
    {
        return response()->json(PublicCache::remember('projects', fn () => ['data' => Project::active()->get()]));
    }

    public function gallery(Request $request): JsonResponse
    {
        $cat = array_key_exists((string) $request->query('category'), GalleryAlbum::CATEGORIES) ? $request->query('category') : null;

        return response()->json(PublicCache::remember('gallery:'.($cat ?? 'all'), fn () => [
            'categories' => collect(GalleryAlbum::CATEGORIES)->map(fn ($label, $value) => [
                'value' => $value, 'label' => $label,
                'count' => GalleryAlbum::where('is_published', true)->where('category', $value)->count(),
            ])->filter(fn ($c) => $c['count'] > 0)->values(),
            'data' => GalleryAlbum::published()->withCount('images')->with('firstImage')
                ->when($cat, fn ($q) => $q->where('category', $cat))->get(),
        ]));
    }

    public function album(string $slug): JsonResponse
    {
        return response()->json(PublicCache::remember("album:{$slug}", function () use ($slug) {
            $album = GalleryAlbum::where('slug', $slug)->where('is_published', true)->with('images')->firstOrFail();
            $album->category_label = GalleryAlbum::CATEGORIES[$album->category] ?? $album->category;

            return [
                'data' => $album,
                'related' => GalleryAlbum::published()->withCount('images')->with('firstImage')
                    ->whereKeyNot($album->id)->where('category', $album->category)->limit(3)->get(),
            ];
        }));
    }

    public function events(): JsonResponse
    {
        return response()->json(PublicCache::remember('events', function () {
            $all = Event::where('is_published', true)->with('album:id,slug,title')->orderByDesc('event_date')->get();
            $now = now();

            return [
                'live' => $all->where('is_live', true)->values(),
                'upcoming' => $all->where('is_live', false)->filter(fn ($e) => $e->event_date && $e->event_date->gt($now))
                    ->sortBy('event_date')->values(),
                'past' => $all->where('is_live', false)->filter(fn ($e) => ! $e->event_date || $e->event_date->lte($now))->values(),
            ];
        }, 120));
    }

    public function magazines(): JsonResponse
    {
        return response()->json(PublicCache::remember('magazines', fn () => [
            'data' => Magazine::where('is_published', true)->orderByDesc('issue_month')->orderByDesc('id')->get(),
        ]));
    }

    public function introduction(string $language): JsonResponse
    {
        $intro = Introduction::where('language', strtolower($language))->where('is_visible', true)->firstOrFail();

        return response()->json(['data' => $intro]);
    }

    public function donate(): JsonResponse
    {
        return response()->json(PublicCache::remember('donate', function () {
            $d = Setting::group('donation');
            $d['upi_qr_url'] = Media::url($d['upi_qr'] ?? null);

            return [
                'settings' => $d,
                'purposes' => $d['purposes'] ?? \App\Models\Donation::PURPOSES,
                'accounts' => BankAccount::where('is_active', true)->orderBy('sort_order')->get(),
                'projects' => Project::active()->where('status', '!=', 'completed')->get(),
            ];
        }));
    }
}
