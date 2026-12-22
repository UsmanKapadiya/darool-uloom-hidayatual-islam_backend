<?php

namespace App\Http\Controllers\Api\Admin;

use App\Models\Achievement;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class AchievementController extends CrudController
{
    protected string $model = Achievement::class;
    protected array $searchable = ['title', 'title_local'];
    protected array $sortable = ['sort_order', 'title', 'count', 'id'];
    protected string $defaultSort = 'sort_order';
    protected string $defaultDir = 'asc';

    protected function rules(Request $request, ?Model $item = null): array
    {
        return [
            'title' => 'required|string|max:190',
            'title_local' => 'nullable|string|max:190',
            'count' => 'nullable|integer|min:0|max:1000000',
            'description' => 'nullable|string|max:500',
            'icon' => 'nullable|string|max:40',
            'is_active' => 'boolean',
            'sort_order' => 'nullable|integer|min:0',
        ];
    }
}
