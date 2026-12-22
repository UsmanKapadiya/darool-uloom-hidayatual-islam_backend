<?php

namespace App\Http\Controllers\Api\Admin;

use App\Models\BankAccount;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class BankAccountController extends CrudController
{
    protected string $model = BankAccount::class;
    protected array $searchable = ['bank_name', 'account_number', 'ifsc'];
    protected array $sortable = ['sort_order', 'bank_name', 'id'];
    protected string $defaultSort = 'sort_order';
    protected string $defaultDir = 'asc';
    protected array $images = ['qr_image' => ['bank', 800]];

    protected function rules(Request $request, ?Model $item = null): array
    {
        return [
            'bank_name' => 'required|string|max:190',
            'branch' => 'nullable|string|max:190',
            'account_name' => 'required|string|max:190',
            'account_number' => 'required|string|max:40',
            'ifsc' => ['nullable', 'string', 'max:20', 'regex:/^[A-Za-z]{4}0[A-Za-z0-9]{6}$/'],
            'micr' => 'nullable|string|max:20',
            'swift' => 'nullable|string|max:20',
            'upi_id' => 'nullable|string|max:100',
            'note' => 'nullable|string|max:255',
            'is_active' => 'boolean',
            'sort_order' => 'nullable|integer|min:0',
            'qr_image' => self::imageRule(4096),
        ];
    }

    protected function prepare(array $data, Request $request, ?Model $item = null): array
    {
        foreach (['ifsc', 'swift'] as $k) {
            if (! empty($data[$k])) {
                $data[$k] = strtoupper($data[$k]);
            }
        }

        return $data;
    }
}
