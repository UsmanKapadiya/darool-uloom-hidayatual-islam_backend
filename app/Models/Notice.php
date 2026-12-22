<?php

namespace App\Models;

use App\Models\Concerns\HasMediaUrls;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Notice extends Model
{
    use HasMediaUrls;

    protected $fillable = ['title', 'body', 'image', 'link_url', 'starts_at', 'ends_at', 'is_pinned', 'is_active'];

    protected array $mediaFields = ['image' => 'image_url'];

    protected function casts(): array
    {
        return ['starts_at' => 'date:Y-m-d', 'ends_at' => 'date:Y-m-d', 'is_pinned' => 'boolean', 'is_active' => 'boolean'];
    }

    public function scopeCurrent(Builder $q): Builder
    {
        $today = now()->toDateString();

        return $q->where('is_active', true)
            ->where(fn ($w) => $w->whereNull('starts_at')->orWhere('starts_at', '<=', $today))
            ->where(fn ($w) => $w->whereNull('ends_at')->orWhere('ends_at', '>=', $today))
            ->orderByDesc('is_pinned')->orderByDesc('created_at');
    }
}
