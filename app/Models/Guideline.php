<?php

namespace App\Models;

use App\Enums\GuidelineStatus;
use App\Observers\GuidelineObserver;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

#[ObservedBy([GuidelineObserver::class])]
class Guideline extends Model
{
    /** @use HasFactory<\Database\Factories\GuidelineFactory> */
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'title',
        'slug',
        'content',
        'category_id',
        'created_by_id',
        'updated_by_id',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'status' => GuidelineStatus::class,
        ];
    }

    /**
     * Automatically create slug based on title
     *
     * @return Attribute
     */
    protected function title(): Attribute
    {
        return Attribute::make(
            set: fn($value) => [
                'slug' => Str::slug($value), // add < . '-' . rand(000000, 999999) > create slug based on title and add random 6-digit to avoid duplicate conflict
                'title' => $value
            ]
        );
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_id');
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by_id');
    }
}
