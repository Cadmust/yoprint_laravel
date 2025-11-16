@extends('layouts.app')

@section('title', 'Upload History - YoPrint')

@section('content')
<div class="px-4 sm:px-0">
    <div class="bg-white shadow rounded-lg">
        <div class="px-6 py-4 border-b border-gray-200">
            <h2 class="text-2xl font-bold text-gray-900">Upload History</h2>
            <p class="mt-1 text-sm text-gray-600">
                View all CSV file uploads and their processing status
            </p>
        </div>

        <div class="divide-y divide-gray-200">
            @forelse($uploads as $upload)
            <div class="p-6">
                <div class="flex items-start justify-between">
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center gap-3">
                            <h3 class="text-lg font-medium text-gray-900">{{ $upload->filename }}</h3>
                            @if($upload->isPending())
                                <span class="px-2 py-1 text-xs font-semibold rounded-full bg-yellow-100 text-yellow-800">Pending</span>
                            @elseif($upload->isProcessing())
                                <span class="px-2 py-1 text-xs font-semibold rounded-full bg-blue-100 text-blue-800">Processing</span>
                            @elseif($upload->isCompleted())
                                <span class="px-2 py-1 text-xs font-semibold rounded-full bg-green-100 text-green-800">Completed</span>
                            @elseif($upload->isFailed())
                                <span class="px-2 py-1 text-xs font-semibold rounded-full bg-red-100 text-red-800">Failed</span>
                            @endif
                        </div>

                        <div class="mt-2 flex items-center gap-4 text-sm text-gray-500">
                            <span>Uploaded: {{ $upload->created_at->diffForHumans() }}</span>
                            @if($upload->file_size)
                                <span>Size: {{ number_format($upload->file_size / 1024, 2) }} KB</span>
                            @endif
                            @if($upload->completed_at)
                                <span>Completed: {{ $upload->completed_at->diffForHumans() }}</span>
                            @endif
                        </div>

                        @if($upload->isProcessing() || $upload->isCompleted())
                            <div class="mt-4">
                                <div class="flex items-center justify-between text-sm mb-1">
                                    <span class="text-gray-700">Progress</span>
                                    <span class="text-gray-900 font-medium">
                                        {{ $upload->processed_rows ?? 0 }} / {{ $upload->total_rows ?? 0 }} rows
                                    </span>
                                </div>
                                <div class="w-full bg-gray-200 rounded-full h-2">
                                    @php
                                        $percentage = $upload->total_rows > 0
                                            ? ($upload->processed_rows / $upload->total_rows) * 100
                                            : 0;
                                    @endphp
                                    <div class="bg-blue-600 h-2 rounded-full" style="width: {{ $percentage }}%"></div>
                                </div>
                            </div>
                        @endif

                        @if($upload->isCompleted())
                            <div class="mt-3 flex gap-6 text-sm">
                                <div class="text-green-600">
                                    <span class="font-medium">{{ $upload->processed_rows }}</span> processed
                                </div>
                                @if($upload->failed_rows > 0)
                                    <div class="text-red-600">
                                        <span class="font-medium">{{ $upload->failed_rows }}</span> failed
                                    </div>
                                @endif
                                @if($upload->success_rate !== null)
                                    <div class="text-blue-600">
                                        Success rate: <span class="font-medium">{{ $upload->success_rate }}%</span>
                                    </div>
                                @endif
                                @if($upload->processing_duration)
                                    <div class="text-gray-600">
                                        Duration: <span class="font-medium">{{ $upload->processing_duration }}</span>
                                    </div>
                                @endif
                            </div>
                        @endif

                        @if($upload->isFailed() && $upload->error_message)
                            <div class="mt-3 text-sm text-red-600">
                                <span class="font-medium">Error:</span> {{ $upload->error_message }}
                            </div>
                        @endif
                    </div>
                </div>
            </div>
            @empty
            <div class="p-12 text-center">
                <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                </svg>
                <h3 class="mt-2 text-sm font-medium text-gray-900">No uploads yet</h3>
                <p class="mt-1 text-sm text-gray-500">Get started by uploading a CSV file</p>
                <div class="mt-6">
                    <a href="{{ route('upload.index') }}" class="inline-flex items-center px-4 py-2 border border-transparent shadow-sm text-sm font-medium rounded-md text-white bg-blue-600 hover:bg-blue-700">
                        Upload CSV
                    </a>
                </div>
            </div>
            @endforelse
        </div>

        @if($uploads->hasPages())
        <div class="px-6 py-4 border-t border-gray-200">
            {{ $uploads->links() }}
        </div>
        @endif
    </div>
</div>
@endsection
