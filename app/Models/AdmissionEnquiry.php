<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AdmissionEnquiry extends Model
{
    public const STATUSES = ['new', 'contacted', 'admitted', 'rejected'];

    protected $fillable = ['student_name', 'guardian_name', 'phone', 'email', 'date_of_birth', 'gender', 'city',
        'course_id', 'course_name', 'previous_education', 'message', 'status', 'admin_note', 'ip'];

    protected $hidden = ['ip'];

    protected function casts(): array
    {
        return ['date_of_birth' => 'date:Y-m-d'];
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }
}
