<?php

namespace App\Models;

use App\Models\Concerns\HasMediaUrls;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Course extends Model
{
    use HasMediaUrls;

    public const CATEGORIES = ['deeni', 'skill'];

    protected $fillable = ['category', 'title', 'title_local', 'slug', 'summary', 'description', 'icon', 'image',
        'duration', 'eligibility', 'audience', 'is_active', 'sort_order'];

    protected array $mediaFields = ['image' => 'image_url'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'sort_order' => 'integer'];
    }

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('is_active', true)->orderBy('sort_order')->orderBy('id');
    }
}
