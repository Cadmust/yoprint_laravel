<?php

namespace Database\Factories;

use App\Models\FileUpload;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Product>
 */
class ProductFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = Product::class;

    /**
     * Realistic product data arrays for generating test data
     */
    protected static array $productTypes = [
        'T-Shirts', 'Hoodies', 'Polo Shirts', 'Tank Tops', 'Long Sleeve Shirts',
        'Sweatshirts', 'Jackets', 'Caps', 'Beanies', 'Tote Bags'
    ];

    protected static array $materials = [
        '100% Cotton', '50/50 Cotton/Poly', '100% Polyester', 'Tri-Blend',
        'Ringspun Cotton', 'Organic Cotton', 'Performance Fabric'
    ];

    protected static array $styles = [
        'Classic', 'Slim Fit', 'Relaxed', 'Athletic', 'Vintage',
        'Modern', 'Premium', 'Basic', 'Essential', 'Sport'
    ];

    protected static array $colors = [
        'Black', 'White', 'Navy', 'Heather Grey', 'Royal Blue',
        'Red', 'Forest Green', 'Maroon', 'Charcoal', 'Light Blue',
        'Orange', 'Purple', 'Yellow', 'Pink', 'Kelly Green'
    ];

    protected static array $sizes = ['XS', 'S', 'M', 'L', 'XL', '2XL', '3XL', '4XL'];

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $productType = fake()->randomElement(self::$productTypes);
        $style = fake()->randomElement(self::$styles);
        $material = fake()->randomElement(self::$materials);
        $colorName = fake()->randomElement(self::$colors);
        $size = fake()->randomElement(self::$sizes);

        // Generate realistic style number (e.g., "ST-1234", "PC-5678")
        $styleNumber = strtoupper(fake()->bothify('??-####'));

        // Generate unique key combining style, color, and size
        $uniqueKey = $this->generateUniqueKey($styleNumber, $colorName, $size);

        // Generate realistic product title
        $productTitle = "{$style} {$productType} - {$material}";

        // Generate detailed product description
        $productDescription = $this->generateProductDescription($productType, $material, $style);

        // Generate realistic price based on product type
        $piecePrice = $this->generateRealisticPrice($productType);

        // Sanmar mainframe color (simplified color code)
        $sanmarMainframeColor = strtoupper(substr($colorName, 0, 3));

        return [
            'file_upload_id' => null, // Will be set if needed
            'unique_key' => $uniqueKey,
            'product_title' => $productTitle,
            'product_description' => $productDescription,
            'style_number' => $styleNumber,
            'sanmar_mainframe_color' => $sanmarMainframeColor,
            'size' => $size,
            'color_name' => $colorName,
            'piece_price' => $piecePrice,
        ];
    }

    /**
     * Generate a unique key for the product.
     *
     * @param string $styleNumber
     * @param string $color
     * @param string $size
     * @return string
     */
    protected function generateUniqueKey(string $styleNumber, string $color, string $size): string
    {
        // Clean and standardize the components
        $cleanStyle = str_replace(['-', ' '], '', strtoupper($styleNumber));
        $cleanColor = str_replace(['-', ' '], '', strtoupper($color));
        $cleanSize = str_replace(['-', ' '], '', strtoupper($size));

        return "{$cleanStyle}_{$cleanColor}_{$cleanSize}";
    }

    /**
     * Generate a realistic product description.
     *
     * @param string $productType
     * @param string $material
     * @param string $style
     * @return string
     */
    protected function generateProductDescription(string $productType, string $material, string $style): string
    {
        $descriptions = [
            "Premium quality {$productType} made from {$material}. Features {$style} styling for maximum comfort and durability.",
            "High-performance {$productType} crafted with {$material}. Perfect for everyday wear with {$style} design.",
            "Professional-grade {$productType} featuring {$material} construction. {$style} cut for superior fit and comfort.",
            "Comfortable {$productType} in {$material}. {$style} design ideal for work or casual occasions.",
            "Durable {$productType} made with premium {$material}. {$style} styling ensures long-lasting wear.",
        ];

        return fake()->randomElement($descriptions);
    }

    /**
     * Generate realistic pricing based on product type.
     *
     * @param string $productType
     * @return float
     */
    protected function generateRealisticPrice(string $productType): float
    {
        $priceRanges = [
            'T-Shirts' => [8.99, 24.99],
            'Hoodies' => [24.99, 49.99],
            'Polo Shirts' => [15.99, 34.99],
            'Tank Tops' => [7.99, 19.99],
            'Long Sleeve Shirts' => [12.99, 29.99],
            'Sweatshirts' => [19.99, 39.99],
            'Jackets' => [34.99, 79.99],
            'Caps' => [9.99, 24.99],
            'Beanies' => [7.99, 19.99],
            'Tote Bags' => [5.99, 14.99],
        ];

        $range = $priceRanges[$productType] ?? [10.00, 30.00];

        return fake()->randomFloat(2, $range[0], $range[1]);
    }

    /**
     * Indicate that the product belongs to a specific file upload.
     *
     * @param FileUpload|int $fileUpload
     * @return static
     */
    public function forFileUpload(FileUpload|int $fileUpload): static
    {
        $fileUploadId = $fileUpload instanceof FileUpload ? $fileUpload->id : $fileUpload;

        return $this->state(fn (array $attributes) => [
            'file_upload_id' => $fileUploadId,
        ]);
    }

    /**
     * Create a product with a specific style number.
     *
     * @param string $styleNumber
     * @return static
     */
    public function withStyleNumber(string $styleNumber): static
    {
        return $this->state(function (array $attributes) use ($styleNumber) {
            $uniqueKey = $this->generateUniqueKey(
                $styleNumber,
                $attributes['color_name'],
                $attributes['size']
            );

            return [
                'style_number' => $styleNumber,
                'unique_key' => $uniqueKey,
            ];
        });
    }

    /**
     * Create a product with a specific size.
     *
     * @param string $size
     * @return static
     */
    public function withSize(string $size): static
    {
        return $this->state(function (array $attributes) use ($size) {
            $uniqueKey = $this->generateUniqueKey(
                $attributes['style_number'],
                $attributes['color_name'],
                $size
            );

            return [
                'size' => $size,
                'unique_key' => $uniqueKey,
            ];
        });
    }

    /**
     * Create a product with a specific color.
     *
     * @param string $color
     * @return static
     */
    public function withColor(string $color): static
    {
        return $this->state(function (array $attributes) use ($color) {
            $uniqueKey = $this->generateUniqueKey(
                $attributes['style_number'],
                $color,
                $attributes['size']
            );

            return [
                'color_name' => $color,
                'sanmar_mainframe_color' => strtoupper(substr($color, 0, 3)),
                'unique_key' => $uniqueKey,
            ];
        });
    }

    /**
     * Create a T-shirt product variant.
     *
     * @return static
     */
    public function tshirt(): static
    {
        return $this->state(function (array $attributes) {
            $style = fake()->randomElement(['Classic', 'Slim Fit', 'Relaxed']);
            $material = fake()->randomElement(['100% Cotton', '50/50 Cotton/Poly', 'Tri-Blend']);

            return [
                'product_title' => "{$style} T-Shirt - {$material}",
                'product_description' => $this->generateProductDescription('T-Shirts', $material, $style),
                'piece_price' => fake()->randomFloat(2, 8.99, 24.99),
            ];
        });
    }

    /**
     * Create a Hoodie product variant.
     *
     * @return static
     */
    public function hoodie(): static
    {
        return $this->state(function (array $attributes) {
            $style = fake()->randomElement(['Classic', 'Premium', 'Athletic']);
            $material = fake()->randomElement(['50/50 Cotton/Poly', '100% Cotton', 'Performance Fabric']);

            return [
                'product_title' => "{$style} Hoodie - {$material}",
                'product_description' => $this->generateProductDescription('Hoodies', $material, $style),
                'piece_price' => fake()->randomFloat(2, 24.99, 49.99),
            ];
        });
    }

    /**
     * Create an expensive/premium product.
     *
     * @return static
     */
    public function premium(): static
    {
        return $this->state(fn (array $attributes) => [
            'product_title' => 'Premium ' . $attributes['product_title'],
            'piece_price' => fake()->randomFloat(2, 40.00, 99.99),
        ]);
    }

    /**
     * Create a budget/discounted product.
     *
     * @return static
     */
    public function budget(): static
    {
        return $this->state(fn (array $attributes) => [
            'product_title' => 'Essential ' . $attributes['product_title'],
            'piece_price' => fake()->randomFloat(2, 5.99, 15.99),
        ]);
    }

    /**
     * Create a product set with multiple sizes of the same style and color.
     *
     * @param string|null $styleNumber
     * @param string|null $colorName
     * @param array|null $sizes
     * @return array<Product>
     */
    public function createSizeRun(?string $styleNumber = null, ?string $colorName = null, ?array $sizes = null): array
    {
        $style = $styleNumber ?? fake()->bothify('??-####');
        $color = $colorName ?? fake()->randomElement(self::$colors);
        $sizesToCreate = $sizes ?? ['S', 'M', 'L', 'XL'];

        $products = [];

        foreach ($sizesToCreate as $size) {
            $products[] = $this->withStyleNumber($style)
                ->withColor($color)
                ->withSize($size)
                ->create();
        }

        return $products;
    }
}
