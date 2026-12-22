<?php

namespace App\Models;

use App\Models\Concerns\HasMediaUrls;
use Illuminate\Database\Eloquent\Model;

class Magazine extends Model
{
    use HasMediaUrls;

    protected $fillable = ['title', 'issue_no', 'issue_month', 'language', 'description', 'thumbnail', 'pdf_path', 'is_published'];

    protected array $mediaFields = ['thumbnail' => 'thumbnail_url', 'pdf_path' => 'pdf_url'];

    protected function casts(): array
    {
        return ['issue_month' => 'date:Y-m', 'issue_no' => 'integer', 'is_published' => 'boolean'];
    }
}
