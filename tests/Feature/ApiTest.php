<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Donation;
use App\Models\GalleryAlbum;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->seed(DatabaseSeeder::class);
    }

    private function admin(): static
    {
        $token = User::first()->createToken('t')->plainTextToken;

        return $this->withHeader('Authorization', "Bearer {$token}");
    }

    public function test_home_contains_leaflet_details(): void
    {
        $res = $this->getJson('/api/public/home')->assertOk();
        $this->assertCount(7, $res->json('deeni_courses'));
        $this->assertCount(7, $res->json('skill_courses'));
        $this->assertSame(98, collect($res->json('achievements'))->firstWhere('title', 'Huffaz-e-Quran')['count']);
        $this->assertSame(90, collect($res->json('projects'))->firstWhere('title', 'Masjid construction')['progress']);
        $this->assertSame(290, $res->json('stats.0.value'));
        $this->assertNotNull($res->json('albums.0.cover_url'));
    }

    public function test_public_cache_survives_a_persistent_store(): void
    {
        config(['cache.default' => 'file']);
        \Illuminate\Support\Facades\Cache::flush();
        $first = $this->getJson('/api/public/home')->assertOk()->json();
        $second = $this->getJson('/api/public/home')->assertOk()->json(); // served from cache
        $this->assertSame($first, $second);
        $this->assertIsList($second['albums']);
        $this->assertSame(98, $second['achievements'][0]['count']);
        \Illuminate\Support\Facades\Cache::flush();
    }

    public function test_site_gallery_and_album_endpoints(): void
    {
        $this->getJson('/api/public/site')->assertOk()->assertJsonPath('site.established_year', 2016)
            ->assertJsonCount(5, 'languages');
        $this->getJson('/api/public/gallery?category=skill')->assertOk()->assertJsonCount(4, 'data');
        $album = $this->getJson('/api/public/gallery/computer-class')->assertOk();
        $this->assertCount(3, $album->json('data.images'));
        $this->assertStringContainsString('/storage/gallery/', $album->json('data.images.0.url'));
        $this->assertArrayNotHasKey('path', $album->json('data.images.0'));
        $this->getJson('/api/public/gallery/does-not-exist')->assertNotFound();
        $this->getJson('/api/public/introductions/urdu')->assertOk()->assertJsonPath('data.direction', 'rtl');
        $this->getJson('/api/public/donate')->assertOk()->assertJsonCount(2, 'accounts');
        $this->getJson('/api/public/events')->assertOk()->assertJsonStructure(['live', 'upcoming', 'past']);
        $this->getJson('/api/public/magazines')->assertOk()->assertJsonPath('data.0.issue_no', 9);
    }

    public function test_public_forms_validate_and_store(): void
    {
        $this->postJson('/api/public/donations', [])->assertUnprocessable()
            ->assertJsonValidationErrors(['full_name', 'mobile', 'amount', 'purpose']);
        $this->postJson('/api/public/donations', ['full_name' => 'Ahmed', 'mobile' => '9898012345', 'amount' => 1100,
            'purpose' => 'Zakat', 'pan_number' => 'abcde1234f'])->assertCreated()->assertJsonPath('reference', 'DUHI-00001');
        $this->assertSame('ABCDE1234F', Donation::first()->pan_number);

        $course = Course::where('slug', 'hifz-e-quran')->first();
        $this->postJson('/api/public/admissions', ['student_name' => 'Yusuf', 'phone' => '+91 98980 12345',
            'course_id' => $course->id])->assertCreated();
        $this->assertDatabaseHas('admission_enquiries', ['course_name' => 'Hifz-e-Quran', 'status' => 'new']);

        $this->postJson('/api/public/contact', ['name' => 'X', 'message' => 'Hello there'])
            ->assertJsonValidationErrors(['email', 'phone']);
        // Honeypot: pretend success, store nothing
        $this->postJson('/api/public/contact', ['name' => 'Bot', 'email' => 'b@x.com', 'message' => 'spam spam',
            'website' => 'http://spam'])->assertCreated();
        $this->assertDatabaseCount('contact_messages', 0);
    }

    public function test_forms_are_rate_limited(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/public/contact', ['name' => 'A', 'email' => 'a@b.com', 'message' => 'Hello there']);
        }
        $this->postJson('/api/public/contact', ['name' => 'A', 'email' => 'a@b.com', 'message' => 'Hello there'])
            ->assertStatus(429);
    }

    public function test_admin_requires_auth_and_login_works(): void
    {
        $this->getJson('/api/admin/dashboard')->assertUnauthorized();
        $user = User::first();
        $user->update(['password' => 'Secret123']);
        $this->postJson('/api/admin/login', ['email' => $user->email, 'password' => 'wrong'])->assertUnprocessable();
        $token = $this->postJson('/api/admin/login', ['email' => strtoupper($user->email), 'password' => 'Secret123'])
            ->assertOk()->json('token');
        $this->withHeader('Authorization', "Bearer {$token}")->getJson('/api/admin/dashboard')->assertOk()
            ->assertJsonPath('counts.courses', 14)->assertJsonCount(6, 'chart');
    }

    public function test_course_crud_with_image_and_slug(): void
    {
        $res = $this->admin()->post('/api/admin/courses', [
            'category' => 'skill', 'title' => 'Computer Class', 'is_active' => 1,
            'image' => UploadedFile::fake()->image('class.jpg', 2400, 1600),
        ], ['Accept' => 'application/json'])->assertCreated();
        $this->assertSame('computer-class-2', $res->json('data.slug')); // unique slug
        $this->assertStringEndsWith('.webp', $res->json('data.image_url'));
        $id = $res->json('data.id');
        $path = Course::find($id)->getRawOriginal('image');
        Storage::disk('public')->assertExists($path);
        [$w] = getimagesizefromstring(Storage::disk('public')->get($path));
        $this->assertSame(1600, $w); // resized to the course max width

        // multipart update via _method=PUT, removing the image
        $this->admin()->post("/api/admin/courses/{$id}", ['_method' => 'PUT', 'category' => 'skill',
            'title' => 'Tally Accounting', 'remove_image' => 1], ['Accept' => 'application/json'])
            ->assertOk()->assertJsonPath('data.image_url', null);
        Storage::disk('public')->assertMissing($path);

        $this->admin()->getJson('/api/admin/courses?category=skill&search=tally')->assertOk()->assertJsonPath('total', 1);
        $ids = Course::where('category', 'deeni')->orderByDesc('sort_order')->pluck('id')->all();
        $this->admin()->postJson('/api/admin/courses/reorder', ['ids' => $ids])->assertOk();
        $this->assertSame($ids[0], $this->getJson('/api/public/courses?category=deeni')->json('data.0.id'));
        $this->admin()->deleteJson("/api/admin/courses/{$id}")->assertOk();
    }

    public function test_gallery_upload_cover_reorder_and_delete(): void
    {
        $album = $this->admin()->postJson('/api/admin/gallery-albums', ['title' => 'Annual Jalsa 2026',
            'category' => 'events', 'is_published' => true])->assertCreated()->json('data');
        $up = $this->admin()->post("/api/admin/gallery-albums/{$album['id']}/images", ['images' => [
            UploadedFile::fake()->image('a.jpg', 3000, 2000), UploadedFile::fake()->image('b.png', 800, 600),
        ]], ['Accept' => 'application/json'])->assertCreated();
        $imgs = $up->json('data');
        $this->assertCount(2, $imgs);
        $this->assertNotNull($imgs[0]['thumb_url']);
        $this->assertSame(1920, $imgs[0]['width']);

        $this->admin()->postJson("/api/admin/gallery-albums/{$album['id']}/images/reorder", ['ids' => [$imgs[1]['id'], $imgs[0]['id']]])->assertOk();
        $this->admin()->postJson("/api/admin/gallery-albums/{$album['id']}/cover", ['image_id' => $imgs[1]['id']])->assertOk();
        $pub = $this->getJson('/api/public/gallery/annual-jalsa-2026')->assertOk();
        $this->assertSame($imgs[1]['id'], $pub->json('data.images.0.id'));
        $this->assertStringContainsString('-thumb', $pub->json('data.cover_url'));

        $this->admin()->putJson("/api/admin/gallery-images/{$imgs[0]['id']}", ['caption' => 'Hifz graduation'])->assertOk();
        $this->admin()->deleteJson("/api/admin/gallery-albums/{$album['id']}")->assertOk();
        $this->assertDatabaseMissing('gallery_images', ['gallery_album_id' => $album['id']]);
        $this->assertSame([], Storage::disk('public')->allFiles("gallery/{$album['id']}"));
    }

    public function test_cover_from_photo_is_safe_to_replace_and_delete(): void
    {
        $album = GalleryAlbum::where('slug', 'computer-class')->first();
        $img = $album->images()->first();
        $thumb = $img->getRawOriginal('thumb_path');
        $this->admin()->postJson("/api/admin/gallery-albums/{$album->id}/cover", ['image_id' => $img->id])->assertOk();

        // Replacing the cover with an upload must not delete the photo's thumbnail
        $this->admin()->post("/api/admin/gallery-albums/{$album->id}", ['_method' => 'PUT', 'title' => $album->title,
            'category' => 'skill', 'cover_image' => UploadedFile::fake()->image('c.jpg', 800, 600)], ['Accept' => 'application/json'])->assertOk();
        Storage::disk('public')->assertExists($thumb);

        // Deleting the photo that is the cover resets the cover to the first remaining photo
        $this->admin()->postJson("/api/admin/gallery-albums/{$album->id}/cover", ['image_id' => $img->id])->assertOk();
        $this->admin()->deleteJson("/api/admin/gallery-images/{$img->id}")->assertOk();
        $this->assertNull($album->fresh()->getRawOriginal('cover_image'));
        $this->assertStringContainsString('-thumb', $this->getJson('/api/public/gallery/computer-class')->json('data.cover_url'));
    }

    public function test_upload_names_and_inputs_are_sanitised(): void
    {
        // Upload names can't smuggle in another file type; stored extension comes from the content
        $gif = base64_decode('R0lGODlhAQABAIAAAP///wAAACH5BAEAAAAALAAAAAABAAEAAAICRAEAOw==');
        $this->admin()->post('/api/admin/notices', ['title' => 'Gif',
            'image' => UploadedFile::fake()->createWithContent('evil.html', $gif)], ['Accept' => 'application/json'])
            ->assertJsonValidationErrors('image'); // rejected: name and content must both be an allowed type
        $res = $this->admin()->post('/api/admin/notices', ['title' => 'Gif',
            'image' => UploadedFile::fake()->createWithContent('Anim.GIF', $gif)], ['Accept' => 'application/json'])->assertCreated();
        $this->assertStringEndsWith('.gif', $res->json('data.image_url'));
        $res2 = $this->admin()->post('/api/admin/settings/upload', ['file' => UploadedFile::fake()->create('logo.svg', 2, 'image/svg+xml')], ['Accept' => 'application/json']);
        $res2->assertJsonValidationErrors('file');

        $this->admin()->postJson('/api/admin/notices', ['title' => 'x', 'link_url' => 'javascript:alert(1)'])->assertJsonValidationErrors('link_url');
        $this->admin()->postJson('/api/admin/notices', ['title' => 'x', 'link_url' => '/admission'])->assertCreated();
        $this->admin()->getJson('/api/admin/donations?from=abc')->assertJsonValidationErrors('from');
        $this->admin()->postJson('/api/admin/admissions', ['status' => 'new'])->assertStatus(405);
    }

    public function test_settings_events_and_export(): void
    {
        $this->admin()->putJson('/api/admin/settings/stats', ['items' => [['label' => 'Students', 'value' => 300]]])->assertOk();
        $this->assertSame(300, $this->getJson('/api/public/home')->json('stats.0.value')); // cache invalidated

        $this->admin()->putJson('/api/admin/settings/nope', [])->assertNotFound();

        $this->admin()->postJson('/api/admin/events', ['title' => 'Jalsa', 'youtube_url' => 'not a link'])
            ->assertJsonValidationErrors('youtube_url');
        $e = $this->admin()->postJson('/api/admin/events', ['title' => 'Jalsa', 'is_live' => true,
            'youtube_url' => 'https://www.youtube.com/live/abcdefghijk?si=x'])->assertCreated();
        $this->assertSame('abcdefghijk', $e->json('data.youtube_id'));
        $this->getJson('/api/public/events')->assertJsonPath('live.0.title', 'Jalsa');

        Donation::create(['full_name' => 'દાતા', 'mobile' => '1', 'amount' => 500, 'purpose' => 'Zakat', 'status' => 'received']);
        $csv = $this->admin()->get('/api/admin/donations/export?status=received')->assertOk()->streamedContent();
        $this->assertStringContainsString('દાતા', $csv);
        $this->admin()->getJson('/api/admin/donations-summary')->assertJsonPath('received_total', 500);
    }

    public function test_cors_allows_configured_origin_even_with_trailing_slash(): void
    {
        config(['cors.allowed_origins' => ['https://site.example']]);
        $this->call('OPTIONS', '/api/public/home', [], [], [], [
            'HTTP_ORIGIN' => 'https://site.example',
            'HTTP_ACCESS_CONTROL_REQUEST_METHOD' => 'GET',
        ])->assertHeader('Access-Control-Allow-Origin', 'https://site.example');

        $old = [$_ENV['FRONTEND_URL'] ?? null, $_SERVER['FRONTEND_URL'] ?? null];
        $_ENV['FRONTEND_URL'] = $_SERVER['FRONTEND_URL'] = 'https://a.example/ , https://b.example/';
        putenv('FRONTEND_URL=https://a.example/ , https://b.example/');
        $origins = (require config_path('cors.php'))['allowed_origins'];
        [$_ENV['FRONTEND_URL'], $_SERVER['FRONTEND_URL']] = $old;
        putenv('FRONTEND_URL');
        $this->assertContains('https://a.example', $origins);
        $this->assertContains('https://b.example', $origins);
    }
}
