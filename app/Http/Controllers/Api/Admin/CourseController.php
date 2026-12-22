<?php

namespace App\Http\Controllers\Api\Admin;

use App\Models\Course;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CourseController extends CrudController
{
    protected string $model = Course::class;
    protected array $searchable = ['title', 'title_local', 'summary'];
    protected array $filterable = ['category', 'is_active'];
    protected array $sortable = ['sort_order', 'title', 'created_at', 'id'];
    protected string $defaultSort = 'sort_order';
    protected string $defaultDir = 'asc';
    protected array $images = ['image' => ['courses', 1600]];
    protected ?string $slugFrom = 'title';

    /** Deeni courses first, then skill classes — matches the website. */
    protected function baseQuery(\Illuminate\Http\Request $request): \Illuminate\Database\Eloquent\Builder
    {
        return Course::query()->orderBy('category');
    }

    protected function rules(Request $request, ?Model $item = null): array
    {
        return [
            'category' => ['required', Rule::in(Course::CATEGORIES)],
            'title' => 'required|string|max:190',
            'title_local' => 'nullable|string|max:190',
            'slug' => 'nullable|string|max:190',
            'summary' => 'nullable|string|max:500',
            'description' => 'nullable|string|max:20000',
            'icon' => 'nullable|string|max:40',
            'duration' => 'nullable|string|max:120',
            'eligibility' => 'nullable|string|max:190',
            'audience' => 'nullable|string|max:120',
            'is_active' => 'boolean',
            'sort_order' => 'nullable|integer|min:0',
            'image' => self::imageRule(),
        ];
    }
}
