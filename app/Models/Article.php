<?php

namespace App\Models;

use Illuminate\Support\Str;
use App\Enums\ArticleStatus;
use App\Enums\VerificationLimit;
use App\Enums\VerificationStatus;
use App\Observers\ArticleObserver;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Factories\HasFactory;

#[ObservedBy([ArticleObserver::class])]
class Article extends Model
{
    /** @use HasFactory<\Database\Factories\ArticleFactory> */
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'title',
        'slug',
        'content',
        'excerpt',
        'category_id',
        'author_id',
        'updated_by_id',
        'status',
        'verification_status',
        'verified_at',
        'verified_by_type',
        'verified_by_id',
        'verification_limit',
        'verification_expires_at',
        'requested_verifier_type',
        'requested_verifier_id',
    ];

    protected function casts(): array
    {
        return [
            'verified_at' => 'datetime',
            'verification_expires_at' => 'datetime',
            'status' => ArticleStatus::class,
            'verification_status' => VerificationStatus::class,
            'verification_limit' => VerificationLimit::class,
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
    
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function verifiedBy(): MorphTo
    {
        return $this->morphTo('verified_by');
    }

    public function requestedVerifier(): MorphTo
    {
        return $this->morphTo('requested_verifier');
    }
}
