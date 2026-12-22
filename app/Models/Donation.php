<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Donation extends Model
{
    public const STATUSES = ['pending', 'received', 'cancelled'];

    public const PURPOSES = ['General Donation', 'Zakat', 'Sadqa', 'Lillah', 'Student Sponsorship',
        'Masjid Construction', 'Madrasa Building', 'School & Hospital Project'];

    protected $fillable = ['full_name', 'mobile', 'email', 'amount', 'purpose', 'pan_number', 'city', 'message',
        'payment_method', 'reference_no', 'status', 'admin_note', 'ip'];

    protected $hidden = ['ip'];

    protected function casts(): array
    {
        return ['amount' => 'decimal:2'];
    }
}
