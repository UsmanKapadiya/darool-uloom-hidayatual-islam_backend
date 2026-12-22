<?php

namespace App\Models;

use App\Models\Concerns\HasMediaUrls;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Project extends Model
{
    use HasMediaUrls;

    public const STATUSES = ['planned', 'ongoing', 'completed'];

    protected $fillable = ['title', 'title_local', 'description', 'progress', 'status', 'image', 'is_active', 'sort_order'];

    protected array $mediaFields = ['image' => 'image_url'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'progress' => 'integer', 'sort_order' => 'integer'];
    }

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('is_active', true)->orderBy('sort_order')->orderBy('id');
    }
}
