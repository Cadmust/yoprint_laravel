<?php

namespace App\Services;

use Exception;
use Illuminate\Support\Facades\Log;

class CsvParserService
{
    /**
     * Remove UTF-8 BOM from string
     *
     * @param string $text
     * @return string
     */
    protected function removeBOM(string $text): string
    {
        $bom = pack('H*','EFBBBF');
        return preg_replace("/^$bom/", '', $text);
    }

    /**
     * Parse CSV file and return array of products
     *
     * @param string $filePath Absolute path to CSV file
     * @return array
     * @throws Exception
     */
    public function parse(string $filePath): array
    {
        if (!file_exists($filePath)) {
            throw new Exception("CSV file not found: {$filePath}");
        }

        $products = [];
        $handle = fopen($filePath, 'r');

        if ($handle === false) {
            throw new Exception("Failed to open CSV file: {$filePath}");
        }

        try {
            // Read header row
            $header = fgetcsv($handle);

            if ($header === false) {
                throw new Exception("CSV file is empty or invalid");
            }

            // Normalize header keys (trim, remove BOM, and uppercase for case-insensitive matching)
            $header = array_map(function($column) {
                $column = $this->removeBOM($column);
                return strtoupper(trim($column));
            }, $header);

            $rowNumber = 1; // Start at 1 (header is row 0)

            // Read data rows
            while (($row = fgetcsv($handle)) !== false) {
                $rowNumber++;

                // Skip empty rows
                if (empty(array_filter($row))) {
                    continue;
                }

                // Combine header with row data
                if (count($header) !== count($row)) {
                    Log::warning("CSV row {$rowNumber} column count mismatch. Expected " . count($header) . ", got " . count($row));
                    continue;
                }

                $rowData = array_combine($header, $row);

                // Sanitize UTF-8 (remove invalid characters)
                $rowData = $this->sanitizeUtf8($rowData);

                // Map CSV columns to product structure
                $product = $this->mapCsvRowToProduct($rowData, $rowNumber);

                if ($product !== null) {
                    $products[] = $product;
                }
            }

            return $products;

        } finally {
            fclose($handle);
        }
    }

    /**
     * Sanitize array values to ensure valid UTF-8 encoding
     *
     * @param array $data
     * @return array
     */
    protected function sanitizeUtf8(array $data): array
    {
        return array_map(function($value) {
            if (!is_string($value)) {
                return $value;
            }

            // Remove invalid UTF-8 characters
            $clean = mb_convert_encoding($value, 'UTF-8', 'UTF-8');

            // Remove any remaining non-printable characters except newlines and tabs
            $clean = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $clean);

            return trim($clean);
        }, $data);
    }

    /**
     * Map CSV row to product array structure
     *
     * Expected CSV columns:
     * - UNIQUE_KEY
     * - PRODUCT_TITLE
     * - PRODUCT_DESCRIPTION
     * - STYLE# (maps to style_number)
     * - SANMAR_MAINFRAME_COLOR
     * - SIZE
     * - COLOR_NAME
     * - PIECE_PRICE
     *
     * @param array $rowData
     * @param int $rowNumber
     * @return array|null
     */
    protected function mapCsvRowToProduct(array $rowData, int $rowNumber): ?array
    {
        // Check for required fields
        $requiredFields = ['UNIQUE_KEY', 'PRODUCT_TITLE'];

        foreach ($requiredFields as $field) {
            if (empty($rowData[$field])) {
                Log::warning("CSV row {$rowNumber} missing required field: {$field}");
                return null;
            }
        }

        // Parse price (handle various formats)
        $price = $this->parsePrice($rowData['PIECE_PRICE'] ?? '0');

        // Map CSV columns to database columns
        return [
            'unique_key' => $rowData['UNIQUE_KEY'],
            'product_title' => $rowData['PRODUCT_TITLE'] ?? '',
            'product_description' => $rowData['PRODUCT_DESCRIPTION'] ?? '',
            'style_number' => $rowData['STYLE#'] ?? $rowData['STYLE'] ?? '', // Support both formats
            'sanmar_mainframe_color' => $rowData['SANMAR_MAINFRAME_COLOR'] ?? '',
            'size' => $rowData['SIZE'] ?? '',
            'color_name' => $rowData['COLOR_NAME'] ?? '',
            'piece_price' => $price,
        ];
    }

    /**
     * Parse price string to decimal
     * Handles formats like: $10.99, 10.99, 10,99, $1,234.56
     *
     * @param string $priceString
     * @return float
     */
    protected function parsePrice(string $priceString): float
    {
        // Remove currency symbols and whitespace
        $priceString = preg_replace('/[$£€¥\s]/u', '', $priceString);

        // Replace comma with period if it's used as decimal separator
        // Detect if comma is decimal separator (no period present, or comma is after period)
        if (strpos($priceString, ',') !== false && strpos($priceString, '.') === false) {
            $priceString = str_replace(',', '.', $priceString);
        } else {
            // Remove comma if it's a thousands separator
            $priceString = str_replace(',', '', $priceString);
        }

        return (float) $priceString;
    }

    /**
     * Validate CSV file structure
     *
     * @param string $filePath
     * @return array ['valid' => bool, 'errors' => array]
     */
    public function validate(string $filePath): array
    {
        $errors = [];

        if (!file_exists($filePath)) {
            return [
                'valid' => false,
                'errors' => ['File does not exist']
            ];
        }

        $handle = fopen($filePath, 'r');

        if ($handle === false) {
            return [
                'valid' => false,
                'errors' => ['Failed to open file']
            ];
        }

        try {
            // Check header
            $header = fgetcsv($handle);

            if ($header === false) {
                return [
                    'valid' => false,
                    'errors' => ['CSV file is empty']
                ];
            }

            // Normalize header (remove BOM, trim, uppercase)
            $header = array_map(function($column) {
                $column = $this->removeBOM($column);
                return strtoupper(trim($column));
            }, $header);

            // Check for required columns
            $requiredColumns = ['UNIQUE_KEY', 'PRODUCT_TITLE'];

            $missingColumns = [];
            foreach ($requiredColumns as $column) {
                if (!in_array($column, $header)) {
                    $missingColumns[] = $column;
                }
            }

            if (!empty($missingColumns)) {
                $errors[] = "Missing required column(s): " . implode(', ', $missingColumns);
                $errors[] = "Found columns: " . implode(', ', array_slice($header, 0, 10)) . (count($header) > 10 ? '...' : '');
            }

            // Check if file has data rows
            $firstRow = fgetcsv($handle);
            if ($firstRow === false) {
                $errors[] = 'CSV file contains no data rows';
            }

        } finally {
            fclose($handle);
        }

        return [
            'valid' => empty($errors),
            'errors' => $errors
        ];
    }

    /**
     * Count total rows in CSV file (excluding header)
     *
     * @param string $filePath
     * @return int
     */
    public function countRows(string $filePath): int
    {
        if (!file_exists($filePath)) {
            return 0;
        }

        $handle = fopen($filePath, 'r');

        if ($handle === false) {
            return 0;
        }

        $count = 0;

        try {
            // Skip header
            fgetcsv($handle);

            // Count data rows
            while (($row = fgetcsv($handle)) !== false) {
                // Skip empty rows
                if (!empty(array_filter($row))) {
                    $count++;
                }
            }
        } finally {
            fclose($handle);
        }

        return $count;
    }
}
