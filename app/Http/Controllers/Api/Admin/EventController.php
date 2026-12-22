<?php

namespace App\Http\Controllers\Api\Admin;

use App\Models\Event;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class EventController extends CrudController
{
    protected string $model = Event::class;
    protected array $searchable = ['title', 'venue', 'description'];
    protected array $filterable = ['is_live', 'is_published'];
    protected array $sortable = ['event_date', 'title', 'id'];
    protected string $defaultSort = 'event_date';
    protected array $images = ['thumbnail' => ['events', 1280]];
    protected ?string $slugFrom = 'title';

    protected function baseQuery(Request $request): Builder
    {
        return Event::query()->with('album:id,title,slug');
    }

    protected function rules(Request $request, ?Model $item = null): array
    {
        return [
            'title' => 'required|string|max:190',
            'slug' => 'nullable|string|max:190',
            'description' => 'nullable|string|max:10000',
            'venue' => 'nullable|string|max:190',
            'event_date' => 'nullable|date',
            'youtube_url' => 'nullable|string|max:255',
            'is_live' => 'boolean',
            'is_published' => 'boolean',
            'gallery_album_id' => 'nullable|integer|exists:gallery_albums,id',
            'thumbnail' => self::imageRule(),
        ];
    }

    protected function prepare(array $data, Request $request, ?Model $item = null): array
    {
        $data['youtube_id'] = Event::extractYoutubeId($data['youtube_url'] ?? null);
        if (! empty($data['youtube_url']) && ! $data['youtube_id']) {
            throw ValidationException::withMessages(['youtube_url' => 'Please paste a valid YouTube video or live link.']);
        }

        return $data;
    }
}
