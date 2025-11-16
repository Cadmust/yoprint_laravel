<?php

namespace App\Jobs;

use App\Models\FileUpload;
use App\Models\Product;
use App\Services\CsvParserService;
use Exception;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class ProcessCsvUpload implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * The number of times the job may be attempted.
     *
     * @var int
     */
    public $tries = 3;

    /**
     * The number of seconds the job can run before timing out.
     *
     * @var int
     */
    public $timeout = 600; // 10 minutes

    /**
     * The FileUpload model instance
     *
     * @var FileUpload
     */
    protected $fileUpload;

    /**
     * Create a new job instance.
     *
     * @param FileUpload $fileUpload
     */
    public function __construct(FileUpload $fileUpload)
    {
        $this->fileUpload = $fileUpload;
    }

    /**
     * Execute the job.
     *
     * @param CsvParserService $csvParser
     * @return void
     */
    public function handle(CsvParserService $csvParser): void
    {
        try {
            Log::info("Starting CSV processing for FileUpload ID: {$this->fileUpload->id}");

            // Mark as processing
            $this->fileUpload->markAsProcessing();

            // Get full file path
            $filePath = Storage::path($this->fileUpload->file_path);

            // Validate CSV structure
            $validation = $csvParser->validate($filePath);

            if (!$validation['valid']) {
                $errorMessage = 'CSV validation failed: ' . implode(', ', $validation['errors']);
                $this->fileUpload->markAsFailed($errorMessage);
                Log::error($errorMessage);
                return;
            }

            // Count total rows
            $totalRows = $csvParser->countRows($filePath);
            Log::info("Total rows to process: {$totalRows}");

            // Parse CSV
            $products = $csvParser->parse($filePath);

            if (empty($products)) {
                $this->fileUpload->markAsFailed('No valid products found in CSV file');
                Log::warning("No valid products found in CSV file for FileUpload ID: {$this->fileUpload->id}");
                return;
            }

            // Process products in batches using UPSERT
            $batchSize = 100;
            $processedCount = 0;
            $failedCount = 0;

            $batches = array_chunk($products, $batchSize);

            foreach ($batches as $batchIndex => $batch) {
                try {
                    // Use transaction for each batch
                    DB::transaction(function () use ($batch, &$processedCount, $batchIndex) {
                        $result = Product::upsertProducts($batch, $this->fileUpload->id);
                        $processedCount += count($batch);

                        Log::info("Processed batch " . ($batchIndex + 1) . ": {$result['inserted']} inserted, {$result['updated']} updated");
                    });

                } catch (Exception $e) {
                    $failedCount += count($batch);
                    Log::error("Failed to process batch " . ($batchIndex + 1) . ": " . $e->getMessage());
                }
            }

            // Mark as completed
            $this->fileUpload->markAsCompleted($totalRows, $processedCount, $failedCount);

            Log::info("Completed CSV processing for FileUpload ID: {$this->fileUpload->id}. " .
                     "Processed: {$processedCount}, Failed: {$failedCount}");

        } catch (Exception $e) {
            // Mark as failed
            $errorMessage = "Failed to process CSV: " . $e->getMessage();
            $this->fileUpload->markAsFailed($errorMessage);

            Log::error("Error processing CSV for FileUpload ID: {$this->fileUpload->id}", [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            // Re-throw exception to trigger job retry if attempts remain
            throw $e;
        }
    }

    /**
     * Handle a job failure.
     *
     * @param Exception $exception
     * @return void
     */
    public function failed(Exception $exception): void
    {
        Log::error("Job permanently failed for FileUpload ID: {$this->fileUpload->id}", [
            'error' => $exception->getMessage()
        ]);

        // Ensure the upload is marked as failed
        if (!$this->fileUpload->isFailed()) {
            $this->fileUpload->markAsFailed(
                "Job failed after {$this->tries} attempts: " . $exception->getMessage()
            );
        }
    }
}
