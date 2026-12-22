<?php

namespace App\Models;

use App\Models\Concerns\HasMediaUrls;
use Illuminate\Database\Eloquent\Model;

class Introduction extends Model
{
    use HasMediaUrls;

    protected $fillable = ['language', 'language_name', 'native_name', 'direction', 'title', 'content', 'image',
        'is_visible', 'sort_order'];

    protected array $mediaFields = ['image' => 'image_url'];

    protected function casts(): array
    {
        return ['is_visible' => 'boolean', 'sort_order' => 'integer'];
    }
}
