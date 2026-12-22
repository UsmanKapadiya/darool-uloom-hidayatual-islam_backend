<?php

namespace App\Http\Controllers\Api\Admin;

use App\Models\GalleryAlbum;
use App\Models\GalleryImage;
use App\Support\Media;
use App\Support\PublicCache;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class GalleryAlbumController extends CrudController
{
    protected string $model = GalleryAlbum::class;
    protected array $searchable = ['title', 'description'];
    protected array $filterable = ['category', 'is_published', 'is_featured'];
    protected array $sortable = ['sort_order', 'event_date', 'title', 'created_at', 'id'];
    protected string $defaultSort = 'sort_order';
    protected string $defaultDir = 'asc';
    protected array $images = ['cover_image' => ['gallery/covers', 1200]];
    protected ?string $slugFrom = 'title';

    protected function baseQuery(Request $request): Builder
    {
        return GalleryAlbum::query()->withCount('images')->with('firstImage');
    }

    protected function rules(Request $request, ?Model $item = null): array
    {
        return [
            'title' => 'required|string|max:190',
            'slug' => 'nullable|string|max:190',
            'category' => ['required', Rule::in(array_keys(GalleryAlbum::CATEGORIES))],
            'description' => 'nullable|string|max:5000',
            'event_date' => 'nullable|date',
            'is_published' => 'boolean',
            'is_featured' => 'boolean',
            'sort_order' => 'nullable|integer|min:0',
            'cover_image' => self::imageRule(),
        ];
    }

    protected function canDeleteFile(?string $path): bool
    {
        return $path && ! GalleryImage::where('path', $path)->orWhere('thumb_path', $path)->exists();
    }

    public function categories(): JsonResponse
    {
        return response()->json(['data' => collect(GalleryAlbum::CATEGORIES)
            ->map(fn ($label, $value) => compact('value', 'label'))->values()]);
    }

    public function images(int $album): JsonResponse
    {
        return response()->json(['data' => GalleryAlbum::findOrFail($album)->images]);
    }

    /** Upload up to 30 photos at once; each is resized + thumbnailed. */
    public function upload(Request $request, int $album): JsonResponse
    {
        $albumModel = GalleryAlbum::findOrFail($album);
        $request->validate([
            'images' => 'required|array|min:1|max:30',
            'images.*' => 'file|mimes:jpg,jpeg,png,webp|max:15360',
        ]);

        $next = (int) $albumModel->images()->max('sort_order');
        $created = [];
        foreach ($request->file('images') as $file) {
            $stored = Media::storeImage($file, "gallery/{$albumModel->id}", 1920, 640);
            $created[] = $albumModel->images()->create($stored + [
                'caption' => null,
                'sort_order' => ++$next,
            ]);
        }

        return response()->json(['data' => $created, 'message' => count($created).' photo(s) uploaded'], 201);
    }

    public function updateImage(Request $request, int $image): JsonResponse
    {
        $img = GalleryImage::findOrFail($image);
        $img->update($request->validate(['caption' => 'nullable|string|max:255']));

        return response()->json(['data' => $img, 'message' => 'Caption saved']);
    }

    public function destroyImage(int $image): JsonResponse
    {
        GalleryImage::findOrFail($image)->delete();

        return response()->json(['message' => 'Photo deleted']);
    }

    public function bulkDestroyImages(Request $request): JsonResponse
    {
        $ids = $request->validate(['ids' => 'required|array|max:500', 'ids.*' => 'integer'])['ids'];
        GalleryImage::whereIn('id', $ids)->get()->each->delete();

        return response()->json(['message' => count($ids).' photo(s) deleted']);
    }

    public function reorderImages(Request $request, int $album): JsonResponse
    {
        $ids = $request->validate(['ids' => 'required|array', 'ids.*' => 'integer'])['ids'];
        DB::transaction(function () use ($ids, $album) {
            foreach (array_values($ids) as $i => $id) {
                GalleryImage::where('gallery_album_id', $album)->whereKey($id)->update(['sort_order' => $i + 1]);
            }
        });
        PublicCache::flush();

        return response()->json(['message' => 'Order saved']);
    }

    /** Use one of the album's photos as its cover (copies the thumbnail path). */
    public function setCover(Request $request, int $album): JsonResponse
    {
        $albumModel = GalleryAlbum::findOrFail($album);
        $img = $albumModel->images()->findOrFail($request->validate(['image_id' => 'required|integer'])['image_id']);
        $old = $albumModel->getRawOriginal('cover_image');
        // Only delete an old cover if it was a dedicated upload (not a photo path)
        if ($this->canDeleteFile($old)) {
            Media::delete($old);
        }
        $albumModel->update(['cover_image' => $img->getRawOriginal('thumb_path') ?: $img->getRawOriginal('path')]);

        return response()->json(['data' => $this->find($album), 'message' => 'Cover updated']);
    }
}
