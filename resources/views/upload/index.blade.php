@extends('layouts.app')

@section('title', 'CSV Upload - YoPrint')

@section('content')
<div class="px-4 sm:px-0">
    <div class="bg-white shadow rounded-lg p-6 mb-6">
        <h2 class="text-2xl font-bold text-gray-900 mb-4">Upload CSV File</h2>
        <p class="text-gray-600 mb-6">
            Upload a CSV file containing product data. The file will be processed in the background.
        </p>

        <!-- Upload Form -->
        <div class="border-2 border-dashed border-gray-300 rounded-lg p-8 text-center hover:border-blue-400 transition-colors"
             id="dropZone">
            <div id="uploadArea">
                <svg class="mx-auto h-12 w-12 text-gray-400" stroke="currentColor" fill="none" viewBox="0 0 48 48">
                    <path d="M28 8H12a4 4 0 00-4 4v20m32-12v8m0 0v8a4 4 0 01-4 4H12a4 4 0 01-4-4v-4m32-4l-3.172-3.172a4 4 0 00-5.656 0L28 28M8 32l9.172-9.172a4 4 0 015.656 0L28 28m0 0l4 4m4-24h8m-4-4v8m-12 4h.02" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                </svg>
                <div class="mt-4">
                    <label for="csv_file" class="cursor-pointer">
                        <span class="mt-2 block text-sm font-medium text-gray-900">
                            Click to upload or drag and drop
                        </span>
                        <span class="mt-1 block text-xs text-gray-500">
                            CSV file up to 50MB
                        </span>
                        <input id="csv_file" name="csv_file" type="file" accept=".csv,.txt" class="sr-only">
                    </label>
                </div>
            </div>

            <!-- Upload Progress -->
            <div id="uploadProgress" class="hidden">
                <div class="animate-spin rounded-full h-12 w-12 border-b-2 border-blue-600 mx-auto"></div>
                <p class="mt-4 text-sm text-gray-600">Uploading file...</p>
            </div>
        </div>

        <!-- Error Message -->
        <div id="errorMessage" class="mt-4 hidden">
            <div class="bg-red-50 border-l-4 border-red-400 p-4">
                <div class="flex">
                    <div class="flex-shrink-0">
                        <svg class="h-5 w-5 text-red-400" viewBox="0 0 20 20" fill="currentColor">
                            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd" />
                        </svg>
                    </div>
                    <div class="ml-3">
                        <p class="text-sm text-red-700" id="errorText"></p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Success Message -->
        <div id="successMessage" class="mt-4 hidden">
            <div class="bg-green-50 border-l-4 border-green-400 p-4">
                <div class="flex">
                    <div class="flex-shrink-0">
                        <svg class="h-5 w-5 text-green-400" viewBox="0 0 20 20" fill="currentColor">
                            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
                        </svg>
                    </div>
                    <div class="ml-3">
                        <p class="text-sm text-green-700" id="successText"></p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Recent Uploads -->
    <div class="bg-white shadow rounded-lg p-6">
        <div class="flex justify-between items-center mb-4">
            <h3 class="text-lg font-semibold text-gray-900">Recent Uploads</h3>
            <a href="{{ route('upload.history') }}" class="text-sm text-blue-600 hover:text-blue-800">
                View all &rarr;
            </a>
        </div>

        <div id="recentUploads" class="space-y-3">
            <div class="text-center py-8 text-gray-500">
                <p>Loading recent uploads...</p>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
// Global variables
let pollingIntervals = {};

// Initialize on page load
document.addEventListener('DOMContentLoaded', function() {
    loadRecentUploads();

    // File input change event
    const fileInput = document.getElementById('csv_file');
    const dropZone = document.getElementById('dropZone');

    fileInput.addEventListener('change', handleFileSelect);

    // Drag and drop events
    dropZone.addEventListener('dragover', (e) => {
        e.preventDefault();
        dropZone.classList.add('border-blue-500', 'bg-blue-50');
    });

    dropZone.addEventListener('dragleave', () => {
        dropZone.classList.remove('border-blue-500', 'bg-blue-50');
    });

    dropZone.addEventListener('drop', (e) => {
        e.preventDefault();
        dropZone.classList.remove('border-blue-500', 'bg-blue-50');

        const files = e.dataTransfer.files;
        if (files.length > 0) {
            fileInput.files = files;
            handleFileSelect();
        }
    });
});

function handleFileSelect() {
    const fileInput = document.getElementById('csv_file');
    const file = fileInput.files[0];

    if (!file) return;

    // Validate file type
    if (!file.name.endsWith('.csv') && !file.name.endsWith('.txt')) {
        showError('Please select a CSV file');
        return;
    }

    // Validate file size (50MB)
    if (file.size > 50 * 1024 * 1024) {
        showError('File size must be less than 50MB');
        return;
    }

    uploadFile(file);
}

function uploadFile(file) {
    const formData = new FormData();
    formData.append('csv_file', file);

    // Show progress
    document.getElementById('uploadArea').classList.add('hidden');
    document.getElementById('uploadProgress').classList.remove('hidden');
    document.getElementById('errorMessage').classList.add('hidden');
    document.getElementById('successMessage').classList.add('hidden');

    fetch('/api/uploads', {
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
        },
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showSuccess(`File "${file.name}" uploaded successfully. Processing started.`);
            loadRecentUploads();

            // Start polling for this upload
            startPolling(data.data.upload_id);
        } else {
            showError(data.message || 'Upload failed');
        }

        // Reset form
        document.getElementById('csv_file').value = '';
        document.getElementById('uploadArea').classList.remove('hidden');
        document.getElementById('uploadProgress').classList.add('hidden');
    })
    .catch(error => {
        showError('Upload failed: ' + error.message);
        document.getElementById('uploadArea').classList.remove('hidden');
        document.getElementById('uploadProgress').classList.add('hidden');
    });
}

function loadRecentUploads() {
    fetch('/api/uploads')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                displayRecentUploads(data.data.slice(0, 5));

                // Start polling for processing uploads
                data.data.forEach(upload => {
                    if (upload.status === 'processing' || upload.status === 'pending') {
                        startPolling(upload.id);
                    }
                });
            }
        })
        .catch(error => {
            console.error('Failed to load recent uploads:', error);
        });
}

function displayRecentUploads(uploads) {
    const container = document.getElementById('recentUploads');

    if (uploads.length === 0) {
        container.innerHTML = '<div class="text-center py-8 text-gray-500"><p>No uploads yet</p></div>';
        return;
    }

    container.innerHTML = uploads.map(upload => `
        <div class="border border-gray-200 rounded-lg p-4" id="upload-${upload.id}">
            <div class="flex items-center justify-between">
                <div class="flex-1 min-w-0">
                    <p class="text-sm font-medium text-gray-900 truncate">${upload.filename}</p>
                    <p class="text-xs text-gray-500 mt-1">
                        ${formatDate(upload.created_at)}
                        ${upload.file_size ? ' • ' + formatFileSize(upload.file_size) : ''}
                    </p>
                </div>
                <div class="ml-4 flex-shrink-0">
                    ${getStatusBadge(upload.status)}
                </div>
            </div>
            ${getProgressBar(upload)}
            ${getUploadStats(upload)}
        </div>
    `).join('');
}

function getStatusBadge(status) {
    const badges = {
        'pending': '<span class="px-2 py-1 text-xs font-semibold rounded-full bg-yellow-100 text-yellow-800">Pending</span>',
        'processing': '<span class="px-2 py-1 text-xs font-semibold rounded-full bg-blue-100 text-blue-800">Processing</span>',
        'completed': '<span class="px-2 py-1 text-xs font-semibold rounded-full bg-green-100 text-green-800">Completed</span>',
        'failed': '<span class="px-2 py-1 text-xs font-semibold rounded-full bg-red-100 text-red-800">Failed</span>'
    };
    return badges[status] || badges['pending'];
}

function getProgressBar(upload) {
    if (upload.status !== 'processing' && upload.status !== 'completed') {
        return '';
    }

    const percentage = upload.total_rows > 0
        ? Math.round((upload.processed_rows / upload.total_rows) * 100)
        : 0;

    return `
        <div class="mt-3">
            <div class="w-full bg-gray-200 rounded-full h-2">
                <div class="bg-blue-600 h-2 rounded-full transition-all duration-300" style="width: ${percentage}%"></div>
            </div>
            <p class="text-xs text-gray-500 mt-1">${upload.processed_rows || 0} / ${upload.total_rows || 0} rows processed</p>
        </div>
    `;
}

function getUploadStats(upload) {
    if (upload.status !== 'completed') {
        return '';
    }

    return `
        <div class="mt-2 flex gap-4 text-xs text-gray-600">
            ${upload.success_rate !== null ? `<span>Success: ${upload.success_rate}%</span>` : ''}
            ${upload.failed_rows > 0 ? `<span class="text-red-600">Failed: ${upload.failed_rows}</span>` : ''}
        </div>
    `;
}

function startPolling(uploadId) {
    // Clear existing interval if any
    if (pollingIntervals[uploadId]) {
        clearInterval(pollingIntervals[uploadId]);
    }

    // Poll every 2 seconds
    pollingIntervals[uploadId] = setInterval(() => {
        fetch(`/api/uploads/${uploadId}`)
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    const upload = data.data;

                    // Update the upload card
                    const uploadCard = document.getElementById(`upload-${uploadId}`);
                    if (uploadCard) {
                        const uploads = Array.from(document.querySelectorAll('[id^="upload-"]'))
                            .map(el => parseInt(el.id.replace('upload-', '')));

                        loadRecentUploads();
                    }

                    // Stop polling if completed or failed
                    if (upload.status === 'completed' || upload.status === 'failed') {
                        clearInterval(pollingIntervals[uploadId]);
                        delete pollingIntervals[uploadId];
                    }
                }
            })
            .catch(error => {
                console.error('Polling error:', error);
            });
    }, 2000);
}

function showError(message) {
    const errorDiv = document.getElementById('errorMessage');
    const errorText = document.getElementById('errorText');

    errorText.textContent = message;
    errorDiv.classList.remove('hidden');

    document.getElementById('successMessage').classList.add('hidden');

    setTimeout(() => {
        errorDiv.classList.add('hidden');
    }, 5000);
}

function showSuccess(message) {
    const successDiv = document.getElementById('successMessage');
    const successText = document.getElementById('successText');

    successText.textContent = message;
    successDiv.classList.remove('hidden');

    document.getElementById('errorMessage').classList.add('hidden');

    setTimeout(() => {
        successDiv.classList.add('hidden');
    }, 5000);
}

function formatDate(dateString) {
    const date = new Date(dateString);
    const now = new Date();
    const diffMs = now - date;
    const diffMins = Math.floor(diffMs / 60000);

    if (diffMins < 1) return 'Just now';
    if (diffMins < 60) return `${diffMins} minute${diffMins > 1 ? 's' : ''} ago`;

    const diffHours = Math.floor(diffMins / 60);
    if (diffHours < 24) return `${diffHours} hour${diffHours > 1 ? 's' : ''} ago`;

    return date.toLocaleDateString();
}

function formatFileSize(bytes) {
    if (bytes === 0) return '0 Bytes';

    const k = 1024;
    const sizes = ['Bytes', 'KB', 'MB', 'GB'];
    const i = Math.floor(Math.log(bytes) / Math.log(k));

    return Math.round(bytes / Math.pow(k, i) * 100) / 100 + ' ' + sizes[i];
}
</script>
@endpush
