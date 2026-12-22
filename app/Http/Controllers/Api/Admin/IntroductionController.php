<?php

namespace App\Http\Controllers\Api\Admin;

use App\Models\Introduction;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class IntroductionController extends CrudController
{
    protected string $model = Introduction::class;
    protected array $searchable = ['language_name', 'title'];
    protected array $sortable = ['sort_order', 'language', 'id'];
    protected string $defaultSort = 'sort_order';
    protected string $defaultDir = 'asc';
    protected array $images = ['image' => ['introductions', 1600]];

    protected function rules(Request $request, ?Model $item = null): array
    {
        return [
            'language' => ['required', 'alpha_dash', 'max:20', Rule::unique('introductions')->ignore($item?->id)],
            'language_name' => 'required|string|max:60',
            'native_name' => 'nullable|string|max:60',
            'direction' => ['required', Rule::in(['ltr', 'rtl'])],
            'title' => 'required|string|max:255',
            'content' => 'nullable|string|max:100000',
            'is_visible' => 'boolean',
            'sort_order' => 'nullable|integer|min:0',
            'image' => self::imageRule(),
        ];
    }

    protected function prepare(array $data, Request $request, ?Model $item = null): array
    {
        $data['language'] = strtolower($data['language']);

        return $data;
    }
}
