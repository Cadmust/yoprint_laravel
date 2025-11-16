<?php

namespace Database\Factories;

use App\Models\FileUpload;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\FileUpload>
 */
class FileUploadFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = FileUpload::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $statuses = FileUpload::getStatuses();
        $status = fake()->randomElement($statuses);

        // Generate realistic file metadata
        $filename = 'products_' . fake()->dateTimeBetween('-1 year')->format('Y-m-d_His') . '.csv';
        $filePath = 'uploads/csv/' . $filename;

        // Generate realistic row counts
        $totalRows = fake()->numberBetween(50, 5000);
        $processedRows = $status === FileUpload::STATUS_COMPLETED
            ? $totalRows - fake()->numberBetween(0, (int)($totalRows * 0.05)) // 0-5% failure rate
            : ($status === FileUpload::STATUS_FAILED ? 0 : null);
        $failedRows = $status === FileUpload::STATUS_COMPLETED
            ? $totalRows - $processedRows
            : ($status === FileUpload::STATUS_FAILED ? $totalRows : null);

        // Generate timestamps based on status
        $createdAt = fake()->dateTimeBetween('-6 months', 'now');
        $startedAt = in_array($status, [FileUpload::STATUS_PROCESSING, FileUpload::STATUS_COMPLETED, FileUpload::STATUS_FAILED])
            ? fake()->dateTimeBetween($createdAt, '+5 minutes')
            : null;
        $completedAt = in_array($status, [FileUpload::STATUS_COMPLETED, FileUpload::STATUS_FAILED])
            ? fake()->dateTimeBetween($startedAt ?: $createdAt, '+30 minutes')
            : null;

        return [
            'filename' => $filename,
            'file_path' => $filePath,
            'file_size' => fake()->numberBetween(10240, 5242880), // 10KB to 5MB
            'status' => $status,
            'error_message' => $status === FileUpload::STATUS_FAILED
                ? fake()->randomElement([
                    'Invalid CSV format: Missing required columns',
                    'Database connection timeout during processing',
                    'File corrupted: Unable to parse CSV data',
                    'Memory limit exceeded while processing large file',
                    'Invalid data type in row ' . fake()->numberBetween(1, $totalRows),
                ])
                : null,
            'total_rows' => $totalRows,
            'processed_rows' => $processedRows,
            'failed_rows' => $failedRows,
            'started_at' => $startedAt,
            'completed_at' => $completedAt,
            'created_at' => $createdAt,
            'updated_at' => $completedAt ?: ($startedAt ?: $createdAt),
        ];
    }

    /**
     * Indicate that the file upload is pending.
     *
     * @return static
     */
    public function pending(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => FileUpload::STATUS_PENDING,
            'error_message' => null,
            'total_rows' => null,
            'processed_rows' => null,
            'failed_rows' => null,
            'started_at' => null,
            'completed_at' => null,
            'updated_at' => $attributes['created_at'],
        ]);
    }

    /**
     * Indicate that the file upload is currently processing.
     *
     * @return static
     */
    public function processing(): static
    {
        return $this->state(function (array $attributes) {
            $startedAt = fake()->dateTimeBetween($attributes['created_at'], 'now');

            return [
                'status' => FileUpload::STATUS_PROCESSING,
                'error_message' => null,
                'total_rows' => $attributes['total_rows'] ?? fake()->numberBetween(50, 5000),
                'processed_rows' => null,
                'failed_rows' => null,
                'started_at' => $startedAt,
                'completed_at' => null,
                'updated_at' => $startedAt,
            ];
        });
    }

    /**
     * Indicate that the file upload completed successfully.
     *
     * @param int|null $totalRows
     * @param int $failureRate Percentage of failed rows (0-100)
     * @return static
     */
    public function completed(?int $totalRows = null, int $failureRate = 0): static
    {
        return $this->state(function (array $attributes) use ($totalRows, $failureRate) {
            $total = $totalRows ?? fake()->numberBetween(50, 5000);
            $failed = (int)($total * ($failureRate / 100));
            $processed = $total - $failed;

            $startedAt = fake()->dateTimeBetween($attributes['created_at'], '+5 minutes');
            $completedAt = fake()->dateTimeBetween($startedAt, '+30 minutes');

            return [
                'status' => FileUpload::STATUS_COMPLETED,
                'error_message' => null,
                'total_rows' => $total,
                'processed_rows' => $processed,
                'failed_rows' => $failed,
                'started_at' => $startedAt,
                'completed_at' => $completedAt,
                'updated_at' => $completedAt,
            ];
        });
    }

    /**
     * Indicate that the file upload failed.
     *
     * @param string|null $errorMessage
     * @return static
     */
    public function failed(?string $errorMessage = null): static
    {
        return $this->state(function (array $attributes) use ($errorMessage) {
            $startedAt = fake()->dateTimeBetween($attributes['created_at'], '+5 minutes');
            $completedAt = fake()->dateTimeBetween($startedAt, '+10 minutes');

            return [
                'status' => FileUpload::STATUS_FAILED,
                'error_message' => $errorMessage ?? fake()->randomElement([
                    'Invalid CSV format: Missing required columns',
                    'Database connection timeout during processing',
                    'File corrupted: Unable to parse CSV data',
                    'Memory limit exceeded while processing large file',
                ]),
                'total_rows' => fake()->numberBetween(50, 5000),
                'processed_rows' => 0,
                'failed_rows' => $attributes['total_rows'] ?? fake()->numberBetween(50, 5000),
                'started_at' => $startedAt,
                'completed_at' => $completedAt,
                'updated_at' => $completedAt,
            ];
        });
    }

    /**
     * Indicate a recent upload (within the last 24 hours).
     *
     * @return static
     */
    public function recent(): static
    {
        return $this->state(fn (array $attributes) => [
            'created_at' => fake()->dateTimeBetween('-24 hours', 'now'),
        ]);
    }

    /**
     * Indicate a large file upload.
     *
     * @return static
     */
    public function largeFile(): static
    {
        return $this->state(fn (array $attributes) => [
            'file_size' => fake()->numberBetween(5242880, 52428800), // 5MB to 50MB
            'total_rows' => fake()->numberBetween(5000, 50000),
        ]);
    }
}
