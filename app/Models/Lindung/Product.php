<?php

namespace App\Models\Lindung;

use App\Enums\Lindung\ProductStatus;
use App\Models\User;
use Database\Factories\Lindung\ProductFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Product information as approved by the agency and the takaful operator.
 * Nothing here is written by Neekah: a product is shown publicly only once it
 * is Published, and every word of it came from an approved source.
 */
#[Table('lindung_products')]
#[Fillable([
    'category_id', 'name', 'slug', 'operator_name', 'product_code', 'description', 'benefits',
    'exclusions', 'eligibility', 'contribution_information', 'approval_status', 'approved_by',
    'approved_at', 'published_at',
])]
class Product extends Model
{
    /** @use HasFactory<ProductFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'benefits' => 'array',
            'exclusions' => 'array',
            'eligibility' => 'array',
            'approval_status' => ProductStatus::class,
            'approved_at' => 'datetime',
            'published_at' => 'datetime',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    #[Scope]
    protected function published(Builder $query): Builder
    {
        return $query->where('approval_status', ProductStatus::Published)->whereNotNull('published_at');
    }
}
