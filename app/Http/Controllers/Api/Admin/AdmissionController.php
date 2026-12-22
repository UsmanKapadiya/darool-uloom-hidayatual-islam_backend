<?php

namespace App\Http\Controllers\Api\Admin;

use App\Models\AdmissionEnquiry;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AdmissionController extends CrudController
{
    protected string $model = AdmissionEnquiry::class;
    protected array $searchable = ['student_name', 'guardian_name', 'phone', 'city', 'course_name'];
    protected array $filterable = ['status', 'course_id'];
    protected array $sortable = ['created_at', 'student_name', 'id'];
    protected string $defaultSort = 'created_at';
    protected array $exportColumns = [
        'id' => 'ID', 'created_at' => 'Date', 'student_name' => 'Student', 'guardian_name' => 'Guardian',
        'phone' => 'Phone', 'email' => 'Email', 'date_of_birth' => 'DOB', 'gender' => 'Gender', 'city' => 'City',
        'course_name' => 'Course', 'previous_education' => 'Previous Education', 'status' => 'Status', 'message' => 'Message',
    ];

    protected function baseQuery(Request $request): Builder
    {
        return AdmissionEnquiry::query()->with('course:id,title,category');
    }

    /** Admin only updates the follow-up status / note. */
    protected function rules(Request $request, ?Model $item = null): array
    {
        return [
            'status' => ['required', Rule::in(AdmissionEnquiry::STATUSES)],
            'admin_note' => 'nullable|string|max:2000',
        ];
    }
}
