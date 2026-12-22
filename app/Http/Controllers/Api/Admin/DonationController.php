<?php

namespace App\Http\Controllers\Api\Admin;

use App\Models\Donation;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class DonationController extends CrudController
{
    protected string $model = Donation::class;
    protected array $searchable = ['full_name', 'mobile', 'email', 'reference_no', 'city'];
    protected array $filterable = ['status', 'purpose'];
    protected array $sortable = ['created_at', 'amount', 'full_name', 'id'];
    protected string $defaultSort = 'created_at';
    protected array $exportColumns = [
        'id' => 'ID', 'created_at' => 'Date', 'full_name' => 'Name', 'mobile' => 'Mobile', 'email' => 'Email',
        'city' => 'City', 'amount' => 'Amount', 'purpose' => 'Purpose', 'pan_number' => 'PAN',
        'payment_method' => 'Payment Method', 'reference_no' => 'Reference', 'status' => 'Status', 'message' => 'Message',
    ];

    /** Admin can also record offline (cash / cheque) donations manually. */
    protected function rules(Request $request, ?Model $item = null): array
    {
        return [
            'full_name' => 'required|string|max:190',
            'mobile' => 'required|string|max:20',
            'email' => 'nullable|email|max:190',
            'amount' => 'required|numeric|min:1|max:100000000',
            'purpose' => 'required|string|max:60',
            'pan_number' => ['nullable', 'regex:/^[A-Za-z]{5}[0-9]{4}[A-Za-z]$/'],
            'city' => 'nullable|string|max:120',
            'message' => 'nullable|string|max:2000',
            'payment_method' => 'nullable|string|max:30',
            'reference_no' => 'nullable|string|max:120',
            'status' => ['required', Rule::in(Donation::STATUSES)],
            'admin_note' => 'nullable|string|max:2000',
        ];
    }

    public function summary()
    {
        return response()->json([
            'received_total' => (float) Donation::where('status', 'received')->sum('amount'),
            'pending_total' => (float) Donation::where('status', 'pending')->sum('amount'),
            'pending_count' => Donation::where('status', 'pending')->count(),
            'by_purpose' => Donation::where('status', 'received')->selectRaw('purpose, SUM(amount) as total, COUNT(*) as count')
                ->groupBy('purpose')->orderByDesc('total')->get(),
        ]);
    }
}
