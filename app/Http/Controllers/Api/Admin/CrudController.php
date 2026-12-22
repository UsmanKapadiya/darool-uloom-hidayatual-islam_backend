<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Support\Media;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Generic admin CRUD: search, filters, sorting, pagination, image/PDF uploads,
 * drag-and-drop reordering, bulk delete and CSV export.
 * Subclasses only declare the model, rules and a few options.
 */
abstract class CrudController extends Controller
{
    /** @var class-string<Model> */
    protected string $model;

    protected array $searchable = ['title'];

    /** Query params that filter by exact match, e.g. ?category=skill */
    protected array $filterable = [];

    protected array $sortable = ['id', 'created_at'];

    protected string $defaultSort = 'id';

    protected string $defaultDir = 'desc';

    /** column => [folder, maxWidth] — stored resized as WebP */
    protected array $images = [];

    /** column => folder — stored as-is (PDF etc.) */
    protected array $files = [];

    /** Generate a unique slug from this column when "slug" is empty */
    protected ?string $slugFrom = null;

    /** column => header for CSV export; empty disables export */
    protected array $exportColumns = [];

    abstract protected function rules(Request $request, ?Model $item = null): array;

    /** Hook to adjust validated data before saving. */
    protected function prepare(array $data, Request $request, ?Model $item = null): array
    {
        return $data;
    }

    /** Hook for eager loads / counts. */
    protected function baseQuery(Request $request): Builder
    {
        return ($this->model)::query();
    }

    public function index(Request $request): JsonResponse
    {
        $query = $this->filteredQuery($request);

        if ($request->boolean('all')) {
            return response()->json(['data' => $query->limit(500)->get()]);
        }

        $perPage = min(max((int) $request->input('per_page', 15), 1), 100);

        return response()->json($query->paginate($perPage)->withQueryString());
    }

    public function show(int $id): JsonResponse
    {
        return response()->json(['data' => $this->find($id)]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate($this->rules($request));
        $data = $this->prepare($this->applySlug($data, null), $request);
        $data = $this->handleUploads($data, $request);
        $item = ($this->model)::create($data);

        return response()->json(['data' => $this->find($item->getKey()), 'message' => 'Created successfully'], 201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $item = $this->find($id);
        $data = $request->validate($this->rules($request, $item));
        $data = $this->prepare($this->applySlug($data, $item), $request, $item);
        $data = $this->handleUploads($data, $request, $item);
        $item->update($data);

        return response()->json(['data' => $this->find($id), 'message' => 'Saved successfully']);
    }

    public function destroy(int $id): JsonResponse
    {
        $this->find($id)->delete();

        return response()->json(['message' => 'Deleted successfully']);
    }

    public function bulkDestroy(Request $request): JsonResponse
    {
        $ids = $request->validate(['ids' => 'required|array|max:200', 'ids.*' => 'integer'])['ids'];
        // Delete one by one so model events remove files
        ($this->model)::query()->whereIn('id', $ids)->get()->each->delete();

        return response()->json(['message' => count($ids).' item(s) deleted']);
    }

    public function reorder(Request $request): JsonResponse
    {
        $ids = $request->validate(['ids' => 'required|array|max:500', 'ids.*' => 'integer'])['ids'];
        DB::transaction(function () use ($ids) {
            foreach (array_values($ids) as $i => $id) {
                ($this->model)::query()->whereKey($id)->update(['sort_order' => $i + 1]);
            }
        });
        \App\Support\PublicCache::flush();

        return response()->json(['message' => 'Order saved']);
    }

    public function export(Request $request): StreamedResponse
    {
        abort_if(! $this->exportColumns, 404);
        $query = $this->filteredQuery($request);
        $cols = $this->exportColumns;
        $name = Str::slug(class_basename($this->model)).'-'.now()->format('Y-m-d').'.csv';

        return response()->streamDownload(function () use ($query, $cols) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // UTF-8 BOM so Excel shows Gujarati/Urdu correctly
            fputcsv($out, array_values($cols));
            $query->chunk(500, function ($rows) use ($out, $cols) {
                foreach ($rows as $row) {
                    fputcsv($out, array_map(fn ($c) => data_get($row, $c), array_keys($cols)));
                }
            });
            fclose($out);
        }, $name, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    // ---------------------------------------------------------------- helpers

    protected function find(int $id): Model
    {
        return $this->baseQuery(request())->findOrFail($id);
    }

    protected function filteredQuery(Request $request): Builder
    {
        $query = $this->baseQuery($request);

        if ($term = trim((string) $request->input('search'))) {
            $query->where(function (Builder $q) use ($term) {
                foreach ($this->searchable as $col) {
                    $q->orWhere($col, 'like', '%'.addcslashes($term, '%_').'%');
                }
            });
        }

        foreach ($this->filterable as $col) {
            if ($request->filled($col)) {
                $query->where($col, $request->input($col));
            }
        }

        $request->validate(['from' => 'nullable|date', 'to' => 'nullable|date']);
        if ($request->filled('from')) {
            $query->whereDate('created_at', '>=', $request->date('from'));
        }
        if ($request->filled('to')) {
            $query->whereDate('created_at', '<=', $request->date('to'));
        }

        $sort = in_array($request->input('sort'), $this->sortable, true) ? $request->input('sort') : $this->defaultSort;
        $dir = in_array(strtolower((string) $request->input('dir')), ['asc', 'desc'], true) ? $request->input('dir') : $this->defaultDir;

        return $query->orderBy($sort, $dir)->orderBy('id', 'desc');
    }

    protected function applySlug(array $data, ?Model $item): array
    {
        if (! $this->slugFrom || ! array_key_exists($this->slugFrom, $data)) {
            return $data;
        }
        $base = Str::slug($data['slug'] ?? '') ?: Str::slug($data[$this->slugFrom]) ?: Str::lower(Str::random(8));
        $slug = $base;
        $i = 2;
        while (($this->model)::query()->where('slug', $slug)->when($item, fn ($q) => $q->whereKeyNot($item->getKey()))->exists()) {
            $slug = $base.'-'.$i++;
        }
        $data['slug'] = $slug;

        return $data;
    }

    /** Hook: return false when an old file is still referenced elsewhere and must be kept. */
    protected function canDeleteFile(?string $path): bool
    {
        return (bool) $path;
    }

    protected function handleUploads(array $data, Request $request, ?Model $item = null): array
    {
        foreach ($this->images as $col => [$folder, $maxWidth]) {
            unset($data[$col]);
            if ($request->hasFile($col)) {
                $data[$col] = Media::storeImage($request->file($col), $folder, $maxWidth)['path'];
                $item && $this->canDeleteFile($old = $item->getRawOriginal($col)) && Media::delete($old);
            } elseif ($item && $request->boolean("remove_{$col}")) {
                $this->canDeleteFile($old = $item->getRawOriginal($col)) && Media::delete($old);
                $data[$col] = null;
            }
        }
        foreach ($this->files as $col => $folder) {
            unset($data[$col]);
            if ($request->hasFile($col)) {
                $data[$col] = Media::storeFile($request->file($col), $folder);
                $item && $this->canDeleteFile($old = $item->getRawOriginal($col)) && Media::delete($old);
            } elseif ($item && $request->boolean("remove_{$col}")) {
                $this->canDeleteFile($old = $item->getRawOriginal($col)) && Media::delete($old);
                $data[$col] = null;
            }
        }

        return $data;
    }

    protected static function imageRule(int $maxKb = 10240): array
    {
        return ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,gif', 'max:'.$maxKb];
    }
}
