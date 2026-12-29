<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Program extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'title',
        'slug',
        'category',
        'short_description',
        'description',
        'image',
        'target_amount',
        'collected_amount',
        'beneficiaries_count',
        'is_featured',
        'is_active',
        'sort_order',
    ];

    protected $appends = ['target', 'collected', 'active'];

    protected static function booted(): void
    {
        static::saving(function (Program $program) {
            if (blank($program->slug)) {
                $baseSlug = Str::slug($program->title) ?: 'program';
                $candidate = $baseSlug;
                $counter = 2;

                while (
                    static::withTrashed()
                        ->where('slug', $candidate)
                        ->when($program->exists, fn ($q) => $q->whereKeyNot($program->getKey()))
                        ->exists()
                ) {
                    $candidate = "{$baseSlug}-{$counter}";
                    $counter++;
                }

                $program->slug = $candidate;
            }
        });
    }

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'is_featured' => 'boolean',
            'collected_amount' => 'integer',
            'target_amount' => 'integer',
            'beneficiaries_count' => 'integer',
            'sort_order' => 'integer',
        ];
    }

    protected function target(): Attribute
    {
        return Attribute::get(fn () => $this->target_amount);
    }

    protected function collected(): Attribute
    {
        return Attribute::get(fn () => $this->collected_amount);
    }

    protected function active(): Attribute
    {
        return Attribute::get(fn () => $this->is_active);
    }
}
