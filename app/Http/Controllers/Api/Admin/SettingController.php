<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Support\Media;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Settings are stored as JSON groups. Each group has its own validation so the
 * admin UI can save one tab at a time.
 */
class SettingController extends Controller
{
    public const GROUPS = ['site', 'contact', 'about', 'stats', 'social', 'donation'];

    public function index(): JsonResponse
    {
        return response()->json(['data' => Setting::groups(self::GROUPS)]);
    }

    public function update(Request $request, string $group): JsonResponse
    {
        abort_unless(in_array($group, self::GROUPS, true), 404);
        $data = $request->validate($this->rules($group));
        $setting = Setting::firstOrNew(['key' => $group]);
        $setting->value = array_replace($setting->value ?? [], $data);
        $setting->save();

        return response()->json(['data' => $setting->value, 'message' => 'Settings saved']);
    }

    /** Generic image upload for settings (logo, hero, about photo, UPI QR). Returns path + URL. */
    public function upload(Request $request): JsonResponse
    {
        $request->validate(['file' => 'required|file|mimes:jpg,jpeg,png,webp,gif|max:10240']);
        $file = $request->file('file');
        $path = $file->guessExtension() === 'gif'
            ? Media::storeFile($file, 'settings')
            : Media::storeImage($file, 'settings', 1920)['path'];

        return response()->json(['path' => $path, 'url' => Media::url($path)], 201);
    }

    private function rules(string $group): array
    {
        return match ($group) {
            'site' => [
                'name_en' => 'required|string|max:190',
                'name_ur' => 'nullable|string|max:190',
                'name_gu' => 'nullable|string|max:190',
                'short_name' => 'nullable|string|max:120',
                'tagline' => 'nullable|string|max:255',
                'location' => 'nullable|string|max:190',
                'established_year' => 'nullable|integer|min:1800|max:2100',
                'registration' => 'nullable|string|max:120',
                'logo' => 'nullable|string|max:255',
                'hero_image' => 'nullable|string|max:255',
                'hero_title' => 'nullable|string|max:255',
                'hero_subtitle' => 'nullable|string|max:500',
                'announcement' => 'nullable|string|max:255',
            ],
            'contact' => [
                'address' => 'nullable|string|max:500',
                'phones' => 'nullable|array|max:6',
                'phones.*.label' => 'nullable|string|max:60',
                'phones.*.number' => 'required|string|max:30',
                'email' => 'nullable|email|max:190',
                'whatsapp' => 'nullable|string|max:30',
                'map_embed_url' => 'nullable|url|max:2000',
                'office_hours' => 'nullable|array|max:7',
                'office_hours.*.days' => 'required|string|max:60',
                'office_hours.*.time' => 'required|string|max:60',
            ],
            'about' => [
                'heading' => 'nullable|string|max:255',
                'summary' => 'nullable|string|max:1000',
                'description' => 'nullable|string|max:20000',
                'mission' => 'nullable|string|max:2000',
                'vision' => 'nullable|string|max:2000',
                'image' => 'nullable|string|max:255',
                'values' => 'nullable|array|max:12',
                'values.*' => 'string|max:120',
            ],
            'stats' => [
                'items' => 'nullable|array|max:8',
                'items.*.label' => 'required|string|max:60',
                'items.*.label_local' => 'nullable|string|max:60',
                'items.*.value' => 'required|integer|min:0',
                'items.*.suffix' => 'nullable|string|max:5',
            ],
            'social' => [
                'youtube' => 'nullable|url|max:255',
                'facebook' => 'nullable|url|max:255',
                'instagram' => 'nullable|url|max:255',
                'twitter' => 'nullable|url|max:255',
            ],
            'donation' => [
                'intro' => 'nullable|string|max:2000',
                'appeal' => 'nullable|string|max:2000',
                'purposes' => 'nullable|array|max:20',
                'purposes.*' => 'string|max:60',
                'upi_id' => 'nullable|string|max:100',
                'upi_qr' => 'nullable|string|max:255',
                'tax_note' => 'nullable|string|max:500',
            ],
        };
    }
}
