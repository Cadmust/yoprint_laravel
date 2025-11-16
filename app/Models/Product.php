<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Product Model
 *
 * Represents a product imported from CSV files.
 * Uses unique_key as the natural key for UPSERT operations.
 *
 * @property int $id
 * @property int|null $file_upload_id
 * @property string $unique_key
 * @property string $product_title
 * @property string|null $product_description
 * @property string|null $style_number
 * @property string|null $sanmar_mainframe_color
 * @property string|null $size
 * @property string|null $color_name
 * @property float|null $piece_price
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 */
class Product extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'file_upload_id',
        'unique_key',
        'product_title',
        'product_description',
        'style_number',
        'sanmar_mainframe_color',
        'size',
        'color_name',
        'piece_price',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'piece_price' => 'decimal:2',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Get the file upload that last modified this product.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function fileUpload(): BelongsTo
    {
        return $this->belongsTo(FileUpload::class);
    }

    /**
     * Scope a query to search products by title.
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @param string $search
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeSearchByTitle($query, string $search)
    {
        return $query->where('product_title', 'like', "%{$search}%");
    }

    /**
     * Scope a query to filter by style number.
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @param string $styleNumber
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeByStyleNumber($query, string $styleNumber)
    {
        return $query->where('style_number', $styleNumber);
    }

    /**
     * Scope a query to filter by size.
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @param string $size
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeBySize($query, string $size)
    {
        return $query->where('size', $size);
    }

    /**
     * Scope a query to filter by color name.
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @param string $colorName
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeByColorName($query, string $colorName)
    {
        return $query->where('color_name', $colorName);
    }

    /**
     * Scope a query to filter by price range.
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @param float $minPrice
     * @param float|null $maxPrice
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeByPriceRange($query, float $minPrice, ?float $maxPrice = null)
    {
        $query->where('piece_price', '>=', $minPrice);

        if ($maxPrice !== null) {
            $query->where('piece_price', '<=', $maxPrice);
        }

        return $query;
    }

    /**
     * Scope a query to order by most recently updated first.
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeRecent($query)
    {
        return $query->orderBy('updated_at', 'desc');
    }

    /**
     * Scope a query to order by most recently created first.
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeLatest($query)
    {
        return $query->orderBy('created_at', 'desc');
    }

    /**
     * Get the formatted price with currency symbol.
     *
     * @param string $currency
     * @return string
     */
    public function getFormattedPrice(string $currency = '$'): string
    {
        if ($this->piece_price === null) {
            return 'N/A';
        }

        return $currency . number_format($this->piece_price, 2);
    }

    /**
     * Get the full product name including style, size, and color.
     *
     * @return string
     */
    public function getFullNameAttribute(): string
    {
        $parts = [$this->product_title];

        if ($this->style_number) {
            $parts[] = "Style: {$this->style_number}";
        }

        if ($this->size) {
            $parts[] = "Size: {$this->size}";
        }

        if ($this->color_name) {
            $parts[] = "Color: {$this->color_name}";
        }

        return implode(' | ', $parts);
    }

    /**
     * Check if the product has been updated since creation.
     *
     * @return bool
     */
    public function wasUpdated(): bool
    {
        return $this->created_at->notEqualTo($this->updated_at);
    }

    /**
     * Upsert products from an array of data.
     * Uses unique_key as the identifier for UPSERT operations.
     *
     * @param array $products Array of product data
     * @param int|null $fileUploadId Optional file upload ID to track the source
     * @return array ['inserted' => int, 'updated' => int, 'total' => int]
     */
    public static function upsertProducts(array $products, ?int $fileUploadId = null): array
    {
        // Get existing unique keys to determine what will be updated vs inserted
        $uniqueKeys = array_column($products, 'unique_key');
        $existingKeys = self::whereIn('unique_key', $uniqueKeys)->pluck('unique_key')->toArray();

        $toUpdate = 0;
        $toInsert = 0;

        foreach ($uniqueKeys as $key) {
            if (in_array($key, $existingKeys)) {
                $toUpdate++;
            } else {
                $toInsert++;
            }
        }

        // Add file_upload_id to each product if provided
        if ($fileUploadId !== null) {
            $products = array_map(function ($product) use ($fileUploadId) {
                $product['file_upload_id'] = $fileUploadId;
                return $product;
            }, $products);
        }

        // Add timestamps
        $now = now();
        $products = array_map(function ($product) use ($now) {
            $product['updated_at'] = $now;
            // Only set created_at if not already set (for new records)
            if (!isset($product['created_at'])) {
                $product['created_at'] = $now;
            }
            return $product;
        }, $products);

        // Perform upsert using unique_key as the unique identifier
        $affectedRows = self::upsert(
            $products,
            ['unique_key'], // Unique column(s) to check
            [
                'file_upload_id',
                'product_title',
                'product_description',
                'style_number',
                'sanmar_mainframe_color',
                'size',
                'color_name',
                'piece_price',
                'updated_at',
            ] // Columns to update
        );

        return [
            'inserted' => $toInsert,
            'updated' => $toUpdate,
            'total' => $affectedRows
        ];
    }
}
