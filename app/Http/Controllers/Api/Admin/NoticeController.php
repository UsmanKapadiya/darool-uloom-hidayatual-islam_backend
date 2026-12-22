<?php

namespace App\Http\Controllers\Api\Admin;

use App\Models\Notice;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class NoticeController extends CrudController
{
    protected string $model = Notice::class;
    protected array $searchable = ['title', 'body'];
    protected array $filterable = ['is_active'];
    protected array $sortable = ['created_at', 'starts_at', 'title', 'id'];
    protected string $defaultSort = 'created_at';
    protected array $images = ['image' => ['notices', 1400]];

    protected function rules(Request $request, ?Model $item = null): array
    {
        return [
            'title' => 'required|string|max:190',
            'body' => 'nullable|string|max:5000',
            'link_url' => ['nullable', 'string', 'max:255', 'regex:/^(\/(?!\/)|https?:\/\/)/'],
            'starts_at' => 'nullable|date',
            'ends_at' => 'nullable|date|after_or_equal:starts_at',
            'is_pinned' => 'boolean',
            'is_active' => 'boolean',
            'image' => self::imageRule(),
        ];
    }
}
