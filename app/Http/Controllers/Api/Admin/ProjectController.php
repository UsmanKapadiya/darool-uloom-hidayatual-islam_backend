<?php

namespace App\Http\Controllers\Api\Admin;

use App\Models\Project;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ProjectController extends CrudController
{
    protected string $model = Project::class;
    protected array $searchable = ['title', 'title_local', 'description'];
    protected array $filterable = ['status'];
    protected array $sortable = ['sort_order', 'title', 'progress', 'id'];
    protected string $defaultSort = 'sort_order';
    protected string $defaultDir = 'asc';
    protected array $images = ['image' => ['projects', 1600]];

    protected function rules(Request $request, ?Model $item = null): array
    {
        return [
            'title' => 'required|string|max:190',
            'title_local' => 'nullable|string|max:190',
            'description' => 'nullable|string|max:5000',
            'progress' => 'required|integer|min:0|max:100',
            'status' => ['required', Rule::in(Project::STATUSES)],
            'is_active' => 'boolean',
            'sort_order' => 'nullable|integer|min:0',
            'image' => self::imageRule(),
        ];
    }
}
