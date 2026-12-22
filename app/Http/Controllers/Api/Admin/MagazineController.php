<?php

namespace App\Http\Controllers\Api\Admin;

use App\Models\Magazine;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class MagazineController extends CrudController
{
    protected string $model = Magazine::class;
    protected array $searchable = ['title', 'description'];
    protected array $filterable = ['language', 'is_published'];
    protected array $sortable = ['issue_month', 'issue_no', 'id'];
    protected string $defaultSort = 'issue_month';
    protected array $images = ['thumbnail' => ['magazines', 1000]];
    protected array $files = ['pdf_path' => 'magazines/pdf'];

    protected function rules(Request $request, ?Model $item = null): array
    {
        return [
            'title' => 'required|string|max:190',
            'issue_no' => 'nullable|integer|min:0',
            'issue_month' => 'nullable|date',
            'language' => 'nullable|string|max:20',
            'description' => 'nullable|string|max:500',
            'is_published' => 'boolean',
            'thumbnail' => self::imageRule(),
            'pdf_path' => 'nullable|file|mimes:pdf|max:51200',
        ];
    }

    protected function prepare(array $data, Request $request, ?Model $item = null): array
    {
        if (! empty($data['issue_month'])) {
            $data['issue_month'] = date('Y-m-01', strtotime($data['issue_month']));
        }

        return $data;
    }
}
