<?php

namespace App\Http\Controllers;

use App\Jobs\ProcessCsvUpload;
use App\Models\FileUpload;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

class FileUploadController extends Controller
{
    /**
     * Display the upload page
     *
     * @return View
     */
    public function index(): View
    {
        return view('upload.index');
    }

    /**
     * Display upload history
     *
     * @return View
     */
    public function history(): View
    {
        $uploads = FileUpload::with('products')
            ->recent()
            ->paginate(20);

        return view('upload.history', compact('uploads'));
    }

    /**
     * Handle CSV file upload
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function upload(Request $request): JsonResponse
    {
        // Validate request
        $validator = Validator::make($request->all(), [
            'csv_file' => [
                'required',
                'file',
                'mimes:csv,txt',
                'max:51200', // 50MB max
            ]
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $file = $request->file('csv_file');
            $originalFilename = $file->getClientOriginalName();
            $fileSize = $file->getSize();

            // Store file in storage/app/uploads directory
            $filePath = $file->store('uploads');

            // Create FileUpload record
            $fileUpload = FileUpload::create([
                'filename' => $originalFilename,
                'file_path' => $filePath,
                'file_size' => $fileSize,
                'status' => FileUpload::STATUS_PENDING,
            ]);

            // Dispatch job to process CSV
            ProcessCsvUpload::dispatch($fileUpload);

            return response()->json([
                'success' => true,
                'message' => 'File uploaded successfully. Processing started.',
                'data' => [
                    'upload_id' => $fileUpload->id,
                    'filename' => $fileUpload->filename,
                    'status' => $fileUpload->status,
                ]
            ], 201);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to upload file: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get upload status
     *
     * @param int $id
     * @return JsonResponse
     */
    public function status(int $id): JsonResponse
    {
        $fileUpload = FileUpload::find($id);

        if (!$fileUpload) {
            return response()->json([
                'success' => false,
                'message' => 'Upload not found'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $fileUpload->id,
                'filename' => $fileUpload->filename,
                'file_size' => $fileUpload->file_size,
                'status' => $fileUpload->status,
                'total_rows' => $fileUpload->total_rows,
                'processed_rows' => $fileUpload->processed_rows,
                'failed_rows' => $fileUpload->failed_rows,
                'error_message' => $fileUpload->error_message,
                'success_rate' => $fileUpload->success_rate,
                'processing_duration' => $fileUpload->processing_duration,
                'created_at' => $fileUpload->created_at->toISOString(),
                'started_at' => $fileUpload->started_at?->toISOString(),
                'completed_at' => $fileUpload->completed_at?->toISOString(),
            ]
        ]);
    }

    /**
     * Get all uploads (for history page)
     *
     * @return JsonResponse
     */
    public function list(): JsonResponse
    {
        $uploads = FileUpload::recent()
            ->limit(50)
            ->get()
            ->map(function ($upload) {
                return [
                    'id' => $upload->id,
                    'filename' => $upload->filename,
                    'file_size' => $upload->file_size,
                    'status' => $upload->status,
                    'total_rows' => $upload->total_rows,
                    'processed_rows' => $upload->processed_rows,
                    'failed_rows' => $upload->failed_rows,
                    'error_message' => $upload->error_message,
                    'success_rate' => $upload->success_rate,
                    'created_at' => $upload->created_at->toISOString(),
                    'completed_at' => $upload->completed_at?->toISOString(),
                ];
            });

        return response()->json([
            'success' => true,
            'data' => $uploads
        ]);
    }

    /**
     * Delete an upload record
     *
     * @param int $id
     * @return JsonResponse
     */
    public function destroy(int $id): JsonResponse
    {
        $fileUpload = FileUpload::find($id);

        if (!$fileUpload) {
            return response()->json([
                'success' => false,
                'message' => 'Upload not found'
            ], 404);
        }

        // Delete file from storage
        if (Storage::exists($fileUpload->file_path)) {
            Storage::delete($fileUpload->file_path);
        }

        // Delete record (will cascade delete related products)
        $fileUpload->delete();

        return response()->json([
            'success' => true,
            'message' => 'Upload deleted successfully'
        ]);
    }
}
