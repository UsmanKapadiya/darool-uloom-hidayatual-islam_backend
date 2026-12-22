<?php

namespace App\Models;

use App\Models\Concerns\HasMediaUrls;
use Illuminate\Database\Eloquent\Model;

class BankAccount extends Model
{
    use HasMediaUrls;

    protected $fillable = ['bank_name', 'branch', 'account_name', 'account_number', 'ifsc', 'micr', 'swift',
        'upi_id', 'qr_image', 'note', 'is_active', 'sort_order'];

    protected array $mediaFields = ['qr_image' => 'qr_url'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'sort_order' => 'integer'];
    }
}
