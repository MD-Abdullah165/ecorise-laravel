<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Campaign extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'title',
        'location',
        'goal',
        'target_amount',
        'raised_amount',
        'image_url',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'target_amount' => 'decimal:2',
            'raised_amount' => 'decimal:2',
            'archived_at' => 'datetime',
        ];
    }

    #[Scope]
    protected function published(Builder $query): void
    {
        $query->whereNull('archived_at');
    }

    #[Scope]
    protected function search(Builder $query, string $search): void
    {
        if ($search === '') {
            return;
        }

        $pattern = '%'.$search.'%';

        $query->where(fn (Builder $campaigns) => $campaigns->whereLike('title', $pattern)
            ->orWhereLike('location', $pattern));
    }

    public function descriptionHtml(): string
    {
        return Str::markdown($this->goal, ['html_input' => 'strip', 'allow_unsafe_links' => false]);
    }

    public function summary(): string
    {
        $description = strip_tags($this->descriptionHtml());
        $text = html_entity_decode($description, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

        return Str::of($text)->squish()->limit(126)->toString();
    }

    public function supports(): HasMany
    {
        return $this->hasMany(Support::class);
    }

    /**
     * Funding progress as a percentage (0–100, capped).
     */
    public function getProgressAttribute(): float
    {
        $target = (float) $this->target_amount;

        if ($target <= 0) {
            return 0.0;
        }

        return min(100, round(((float) $this->raised_amount / $target) * 100, 2));
    }
}
