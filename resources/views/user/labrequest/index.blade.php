@extends('layouts.user') {{-- Use your user-specific layout file, not student --}}

@section('content')
<div class="p-6 bg-white shadow rounded-lg">
    <div class="flex items-center justify-between mb-6">
        <h2 class="text-xl font-bold">My Lab Result Requests</h2>
        <button 
            onclick="window.dispatchEvent(new CustomEvent('open-modal', { detail: 'createLabResultModal' }))"
            class="bg-blue-600 hover:bg-blue-700 text-white text-sm px-4 py-2 rounded-lg shadow-sm transition">
            + New Request
        </button>
    </div>

    {{-- Lab Requests Table --}}
    <div class="overflow-x-auto">
        <table class="min-w-full text-sm border border-gray-200 shadow-sm rounded-lg overflow-hidden">
            <thead class="bg-gray-50 text-gray-700">
                <tr>
                    <th class="px-4 py-2 text-left border-b">Test Name</th>
                    <th class="px-4 py-2 text-left border-b">Requested On</th>
                    <th class="px-4 py-2 text-left border-b">Status</th>
                    <th class="px-4 py-2 text-left border-b">Actions</th>
                </tr>
            </thead>
            <tbody class="bg-white">
                @forelse($requests as $req)
                <tr class="hover:bg-gray-50">
                    <td class="px-4 py-2 border-b">{{ $req->test_name }}</td>
                    <td class="px-4 py-2 border-b">{{ $req->created_at->format('M d, Y') }}</td>
                    <td class="px-4 py-2 border-b">
                        @php
                            $statusData = [
                                'pending' => ['class' => 'bg-yellow-100 text-yellow-800', 'icon' => 'fas fa-clock'],
                                'in_progress' => ['class' => 'bg-blue-100 text-blue-800', 'icon' => 'fas fa-spinner'],
                                'completed' => ['class' => 'bg-green-100 text-green-800', 'icon' => 'fas fa-check-circle'],
                            ];
                            $data = $statusData[$req->status] ?? ['class' => 'bg-gray-100 text-gray-800', 'icon' => 'fas fa-question-circle'];
                        @endphp
                        <span class="inline-flex items-center gap-1 px-2 py-1 text-xs font-semibold rounded-full {{ $data['class'] }}">
                            <i class="{{ $data['icon'] }}"></i>
                            {{ ucfirst(str_replace('_', ' ', $req->status)) }}
                        </span>
                    </td>
                    <td class="px-4 py-2 border-b">
                        @if($req->status == 'completed' && $req->result_file)
                            <a href="{{ asset('storage/' . $req->result_file) }}" target="_blank" class="text-blue-600 hover:underline">
                                View Result
                            </a>
                        @else
                            <span class="text-gray-500">N/A</span>
                        @endif
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="4" class="px-4 py-8 text-center text-gray-500">
                        <i class="fas fa-flask text-3xl text-gray-300 mb-2"></i>
                        <div>No lab requests found.</div>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

{{-- Create Modal --}}
<x-modal name="createLabResultModal" class="max-w-3xl">
    <form method="POST" action="{{ route('user.labrequest.store') }}" class="p-8">
        @csrf
        <h2 class="text-xl font-semibold mb-4">New Lab Result Request</h2>
        <div class="mb-4">
            <label class="block text-sm font-medium mb-1">Test Name</label>
            <select name="test_name" 
                class="w-full border rounded-lg px-3 py-2 text-base" required>
                <option value="" disabled selected>Select Test</option>
                <option value="Medical Result">Medical Result</option>
                <option value="Blood Test">Blood Test</option>
                <option value="Urine Test">Urine Test</option>
                <option value="X-Ray">X-Ray</option>
            </select>
        </div>
        <div class="mb-4">
            <label class="block text-sm font-medium mb-1">Notes</label>
            <textarea name="notes" class="w-full border rounded-lg px-3 py-2 text-base" rows="4"></textarea>
        </div>
        <div class="flex justify-end space-x-2 mt-4">
            <x-secondary-button type="button" x-on:click="$dispatch('close')">Cancel</x-secondary-button>
            <x-primary-button type="button" class="create-btn">Create</x-primary-button>
        </div>
    </form>
</x-modal>

{{-- SweetAlert2 (CDN) --}}
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
    document.addEventListener("DOMContentLoaded", function () {
        // Create confirmation
        document.querySelector('.create-btn').addEventListener('click', function(e) {
            let form = this.closest('form');
            if (form.checkValidity()) {
                Swal.fire({
                    text: "You are about to submit a new lab request.",
                    showCancelButton: true,
                    confirmButtonColor: '#3b82f6',
                    cancelButtonColor: '#6b7280',
                    confirmButtonText: 'Yes'
                }).then((result) => {
                    if (result.isConfirmed) {
                        form.submit();
                    }
                });
            } else {
                form.reportValidity();
            }
        });

        // Show toast alerts from Laravel sessions
        const Toast = Swal.mixin({
            toast: true,
            position: 'top-end',
            showConfirmButton: false,
            timer: 3000,
            timerProgressBar: true,
            didOpen: (toast) => {
                toast.addEventListener('mouseenter', Swal.stopTimer);
                toast.addEventListener('mouseleave', Swal.resumeTimer);
            }
        });

        @if(session('success'))
            Toast.fire({
                icon: 'success',
                title: '{{ session('success') }}'
            });
        @endif

        @if(session('error'))
            Toast.fire({
                icon: 'error',
                title: '{{ session('error') }}'
            });
        @endif
    });
</script>
@endsection