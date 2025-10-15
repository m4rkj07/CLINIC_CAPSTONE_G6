@extends('layouts.admin')

@section('content')
<div id="labresult-container" class="{{ request()->get('moduleLocked') ? 'blur-sm pointer-events-none' : '' }}"> 
    <div class="p-6 bg-white shadow rounded-lg">
        <div class="flex items-center justify-between mb-6">
            <h2 class="text-xl font-bold">Lab Result Requests</h2>
            <button 
                onclick="window.dispatchEvent(new CustomEvent('open-modal', { detail: 'createLabResultModal' }))"
                class="bg-blue-600 hover:bg-blue-700 text-white text-sm px-4 py-2 rounded-lg shadow-sm transition">
                + New Request
            </button>
        </div>

        {{-- Filters and Search --}}
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-4">
            <div class="flex flex-col sm:flex-row sm:items-center gap-3 w-full">
                {{-- Search --}}
                <input 
                    type="text" 
                    id="search-lab-requests" 
                    placeholder="Search patient or test name..." 
                    class="w-full sm:w-60 px-3 py-2 text-sm border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
                    oninput="filterLabRequests()"
                >

                {{-- Status Filter --}}
                <select 
                    id="filter-status" 
                    class="px-3 py-2 text-sm border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
                    onchange="filterLabRequests()"
                >
                    <option value="">All Status</option>
                    <option value="pending">Pending</option>
                    <option value="in_progress">In Progress</option>
                    <option value="completed">Completed</option>
                </select>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full text-sm border border-gray-200 shadow-sm rounded-lg overflow-hidden">
                <thead class="bg-gray-50 text-gray-700">
                    <tr>
                        <th class="px-4 py-2 text-left border-b">Patient</th>
                        <th class="px-4 py-2 text-left border-b">Test Name</th>
                        <th class="px-4 py-2 text-left border-b">Requested By</th>
                        <th class="px-4 py-2 text-left border-b">Status</th>
                        <th class="px-4 py-2 text-left border-b">Requested On</th>
                        <th class="px-4 py-2 text-left border-b">Actions</th>
                    </tr>
                </thead>
                <tbody class="bg-white">
                    @forelse($requests as $req)
                    <tr class="hover:bg-gray-50 lab-request-row">
                        <td class="px-4 py-2 border-b patient-name">
                            {{ ucfirst($req->user?->name ?? '') }} 
                            {{ ucfirst($req->user?->middle_name ?? '') }} 
                            {{ ucfirst($req->user?->last_name ?? '') }} 
                            {{ ucfirst($req->user?->suffix ?? '') }}
                            <span class="text-xs text-gray-500 block">
                                ({{ ucfirst($req->user?->role ?? 'unknown') }})
                            </span>
                        </td>

                        <td class="px-4 py-2 border-b test-name">{{ $req->test_name }}</td>

                        <td class="px-4 py-2 border-b">
                            {{ ucfirst($req->requester?->name ?? '') }}
                            {{ ucfirst($req->requester?->middle_name ?? '') }}
                            {{ ucfirst($req->requester?->last_name ?? '') }}
                            {{ ucfirst($req->requester?->suffix ?? '') }}
                            <span class="text-xs text-gray-500 block">
                                ({{ ucfirst($req->requester?->role ?? 'unknown') }})
                            </span>
                        </td>

                        <td class="px-4 py-2 border-b status-cell">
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

                        <td class="px-4 py-2 border-b">{{ $req->created_at->format('M d, Y') }}</td>

                        <td class="px-4 py-2 border-b text-sm text-gray-700 flex items-center space-x-3">
                            <button 
                                onclick="window.dispatchEvent(new CustomEvent('open-modal', { detail: 'editLabResultModal-{{ $req->id }}' }))"
                                class="text-blue-600 hover:text-blue-800 transition"
                                title="Edit"
                            >
                                <i class="fas fa-edit"></i>
                            </button>

                            <form action="{{ route('admin.labresults.archive', $req) }}" method="POST" class="inline">
                                @csrf @method('PUT')
                                <button 
                                    type="button" 
                                    class="text-yellow-600 hover:text-yellow-800 transition archive-btn"
                                    title="Archive"
                                >
                                    <i class="fas fa-archive"></i>
                                </button>
                            </form>

                            <!-- <form action="{{ route('admin.labresults.destroy', $req) }}" method="POST" class="inline">
                                @csrf @method('DELETE')
                                <button 
                                    type="button" 
                                    class="text-red-600 hover:text-red-800 transition delete-btn"
                                    title="Delete"
                                >
                                    <i class="fas fa-trash-alt"></i>
                                </button>
                            </form> -->
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="5" class="px-4 py-8 text-center text-gray-500">
                            <i class="fas fa-flask text-3xl text-gray-300 mb-2"></i>
                            <div>No lab requests found.</div>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>    

{{-- Edit Modals (moved outside the table) --}}
@foreach($requests as $req)
<x-modal name="editLabResultModal-{{ $req->id }}">
    <form method="POST" action="{{ route('admin.labresults.update', $req) }}" enctype="multipart/form-data" class="p-6"
    data-original-status="{{ $req->status }}"
    data-original-file="{{ $req->result_file }}">
        @csrf @method('PUT')
        <h2 class="text-lg font-semibold mb-4">Edit Lab Result</h2>
        <div class="mb-3">
            <label class="block text-sm">Status</label>
            <select name="status" class="w-full border rounded px-2 py-1">
                <option value="pending" @selected($req->status == 'pending')>Pending</option>
                <option value="in_progress" @selected($req->status == 'in_progress')>In Progress</option>
                <option value="completed" @selected($req->status == 'completed')>Completed</option>
            </select>
        </div>
        <div class="mb-3">
            <label class="block text-sm">Upload Result (PDF/JPG/PNG)</label>
            <input type="file" name="result_file" class="w-full border rounded px-2 py-1">
            @if($req->result_file)
                <a href="{{ asset('storage/' . $req->result_file) }}" target="_blank" class="text-blue-600 text-sm">View Current File</a>
            @endif
        </div>
        <div class="flex justify-end space-x-2 mt-4">
            <x-secondary-button type="button" x-on:click="$dispatch('close')">Cancel</x-secondary-button>
            <x-primary-button type="button" class="update-btn">Save</x-primary-button>
        </div>
    </form>
</x-modal>
@endforeach

{{-- Create Modal --}}
<x-modal name="createLabResultModal" class="max-w-3xl">
    <form method="POST" action="{{ route('admin.labresults.store') }}" class="p-8">
        @csrf
        <h2 class="text-xl font-semibold mb-4">New Lab Result Request</h2>
        <div class="mb-4">
            <label class="block text-sm font-medium mb-1">Patient</label>
            <select id="patient-select" name="user_id" class="w-full border rounded-lg text-base" required>
                <option value="" disabled selected>-- Select Patient --</option>
                @foreach($patients as $patient)
                    <option value="{{ $patient->id }}">
                        {{ ucfirst($patient->name) }}
                        @if($patient->middle_name) {{ ucfirst($patient->middle_name) }} @endif
                        {{ ucfirst($patient->last_name) }}
                        @if($patient->suffix) {{ ucfirst($patient->suffix) }} @endif
                    </option>
                @endforeach
            </select>
        </div>
        <div class="mb-4">
            <label class="block text-sm font-medium mb-1">Test Name</label>
            <select name="test_name" class="w-full border rounded-lg px-3 py-2 text-base" required>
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

{{-- Tom Select (CDN) --}}
<link href="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/css/tom-select.css" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/js/tom-select.complete.min.js"></script>

{{-- SweetAlert2 (CDN) --}}
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
    document.addEventListener("DOMContentLoaded", function () {
        new TomSelect("#patient-select", {
            create: false,
            sortField: {
                field: "text",
                direction: "asc"
            },
            placeholder: "Search patient..."
        });

        // Archive confirmation
        document.querySelectorAll(".archive-btn").forEach(btn => {
            btn.addEventListener("click", function () {
                let form = this.closest("form");
                Swal.fire({
                    text: "Are you sure you want to archive this request?",
                    showCancelButton: true,
                    confirmButtonColor: '#3b82f6',
                    cancelButtonColor: '#6b7280',
                    confirmButtonText: 'Yes'
                }).then((result) => {
                    if (result.isConfirmed) {
                        form.submit();
                    }
                });
            });
        });

        // Delete confirmation
        document.querySelectorAll(".delete-btn").forEach(btn => {
            btn.addEventListener("click", function () {
                let form = this.closest("form");
                Swal.fire({
                    text: "This action cannot be undone!",
                    showCancelButton: true,
                    confirmButtonColor: "#dc2626",
                    cancelButtonColor: "#6b7280",
                    confirmButtonText: "Yes"
                }).then((result) => {
                    if (result.isConfirmed) {
                        form.submit();
                    }
                });
            });
        });

        // Create confirmation
        document.querySelector('.create-btn').addEventListener('click', function(e) {
            let form = this.closest('form');
            if (form.checkValidity()) {
                Swal.fire({
                    text: "This will create a new request for the selected patient.",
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

        // Update confirmation
        document.querySelectorAll('.update-btn').forEach(btn => {
            btn.addEventListener('click', function(e) {
                let form = this.closest('form');
                let statusSelect = form.querySelector('[name="status"]');
                let fileInput = form.querySelector('[name="result_file"]');

                const originalStatus = form.dataset.originalStatus;
                const currentStatus = statusSelect.value;
                const fileHasChanged = fileInput.files.length > 0;

                // Check if any changes were made
                const isUnchanged = (currentStatus === originalStatus) && !fileHasChanged;

                if (isUnchanged) {
                    Swal.fire({
                        toast: true,
                        position: 'top-end',
                        icon: 'warning',
                        title: 'No changes detected',
                        showConfirmButton: false,
                        timer: 3000,
                        timerProgressBar: true
                    });
                    return; // Stop the function here
                }

                // Proceed with the update confirmation if changes were detected
                if (form.checkValidity()) {
                    Swal.fire({
                        text: "Are you sure you want to update this request?",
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
<script>
    function filterLabRequests() {
            const searchTerm = document.getElementById('search-lab-requests').value.toLowerCase().trim();
            const filterStatus = document.getElementById('filter-status').value.toLowerCase().trim();

            const rows = document.querySelectorAll('.lab-request-row');
            const tbody = document.querySelector('tbody');
            let visibleRows = 0;

            rows.forEach(row => {
                const patientName = row.querySelector('.patient-name')?.textContent.toLowerCase() || '';
                const testName = row.querySelector('.test-name')?.textContent.toLowerCase() || '';
                const statusText = row.querySelector('.status-cell')?.textContent.toLowerCase() || '';

                const matchesSearch = !searchTerm || patientName.includes(searchTerm) || testName.includes(searchTerm);
                const matchesStatus = !filterStatus || statusText.includes(filterStatus);

                const isVisible = matchesSearch && matchesStatus;
                row.style.display = isVisible ? '' : 'none';

                if (isVisible) visibleRows++;
            });

            // Show/hide "No results" row dynamically
            let noResultsRow = document.getElementById('no-search-results');
            if (visibleRows === 0 && rows.length > 0) {
                if (!noResultsRow) {
                    noResultsRow = document.createElement('tr');
                    noResultsRow.id = 'no-search-results';
                    noResultsRow.innerHTML = `
                        <td colspan="6" class="px-4 py-4 text-center text-gray-500">
                            No lab requests found matching your filters.
                        </td>`;
                    tbody.appendChild(noResultsRow);
                }
            } else if (noResultsRow) {
                noResultsRow.remove();
            }
        }
</script>
@if(request()->get('moduleLocked'))
<script>
document.addEventListener("DOMContentLoaded", function () {

   const reportContainer = document.getElementById("labresult-container");
    const moduleKey = '{{ request()->get("moduleKey", "admin.labresults") }}'; // Get the actual module name
    let inactivityTimer;

    function lockModule() {
        reportContainer.classList.add("blur-sm", "pointer-events-none");

        Swal.fire({
            title: "Enter Password to Access!",
            input: "password",
            inputPlaceholder: "Your account password",
            inputAttributes: { autocapitalize: "off", required: "true" },
            allowOutsideClick: false,
            allowEscapeKey: false,
            showCancelButton: true,
            confirmButtonColor: '#2563eb',
            confirmButtonText: "Unlock",
            cancelButtonText: "Cancel",
            preConfirm: (password) => {
                return fetch("{{ route('module.unlock', 'student') }}", {
                    method: "POST",
                    headers: {
                        "Content-Type": "application/json",
                        "X-CSRF-TOKEN": "{{ csrf_token() }}"
                    },
                    body: JSON.stringify({ password })
                })
                .then(response => {
                    if (!response.ok) throw new Error("Wrong password");
                    return response.json();
                })
                .catch(error => {
                    Swal.showValidationMessage("Invalid password");
                });
            }
        }).then((result) => {
            if (result.isConfirmed) {
                reportContainer.classList.remove("blur-sm", "pointer-events-none");
                sessionStorage.setItem(`unlocked_${moduleKey}`, 'true');
                resetInactivityTimer();
            } else if (result.isDismissed) {
                window.location.href = "{{ route('admin.dashboard') }}";
            }
        });
    }

    function resetInactivityTimer() {
        clearTimeout(inactivityTimer);
        inactivityTimer = setTimeout(() => {
            sessionStorage.removeItem(`unlocked_${moduleKey}`);
            lockModule();
        }, 5000); // lock after 5 sec inactivity
    }

    // If module is already unlocked in this session, skip password
    if (sessionStorage.getItem(`unlocked_${moduleKey}`) === 'true') {
        reportContainer.classList.remove("blur-sm", "pointer-events-none");
        resetInactivityTimer();
    } else {
        lockModule();
    }

    // Reset inactivity timer on user activity inside the module
    reportContainer.addEventListener("mousemove", resetInactivityTimer);
    reportContainer.addEventListener("click", resetInactivityTimer);
    reportContainer.addEventListener("keypress", resetInactivityTimer);

});
</script>
@endif
@endsection