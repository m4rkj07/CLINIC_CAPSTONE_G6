@extends('layouts.admin')

@section('content')
<div id="appointment-container" class="{{ request()->get('moduleLocked') ? 'blur-sm pointer-events-none' : '' }}"> 
    <div class="p-6 bg-white shadow rounded-lg">
        {{-- Top bar: Title + New Appointment Button --}}
        <div class="flex items-center justify-between mb-6">
            <h2 class="text-xl font-semibold">Appointments</h2>
            <button 
                onclick="window.dispatchEvent(new CustomEvent('open-modal', { detail: 'new-appointment' }))"
                class="bg-blue-600 hover:bg-blue-700 text-white text-sm px-4 py-2 rounded-lg shadow-sm transition">
                + New Appointment
            </button>
        </div>

        {{-- Filters and Search --}}
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-4">
            <div class="flex flex-col sm:flex-row sm:items-center gap-3 w-full">
                {{-- Search --}}
                <input 
                    type="text" 
                    id="search-appointments" 
                    placeholder="Search patient..." 
                    class="w-full sm:w-60 px-3 py-2 text-sm border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
                    oninput="filterAppointments()"
                >

                {{-- Type Filter --}}
                <select id="filter-type" 
                    class="px-3 py-2 text-sm border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <option value="">All Types</option>
                    <option value="consultation">Consultation</option>
                    <option value="follow_up">Follow-up</option>
                    <option value="others">Others</option>
                </select>

                {{-- Status Filter --}}
                <select id="filter-status" 
                    class="px-3 py-2 text-sm border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <option value="">All Status</option>
                    <option value="pending">Pending</option>
                    <option value="confirmed">Confirmed</option>
                    <option value="completed">Completed</option>
                    <option value="cancelled">Cancelled</option>
                </select>
            </div>
        </div>

        {{-- Appointments Table --}}
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm border border-gray-200 shadow-sm rounded-lg overflow-hidden">
                <thead class="bg-gray-50 text-gray-700">
                    <tr>
                        <th class="px-4 py-2 text-left border-b">Patient</th>
                        <th class="px-4 py-2 text-left border-b">Doctor</th>
                        <th class="px-4 py-2 text-left border-b">Schedule</th>
                        <th class="px-4 py-2 text-left border-b">Type</th>
                        <th class="px-4 py-2 text-left border-b">Status</th>
                        <th class="px-4 py-2 text-left border-b">Notes</th>
                        <th class="px-4 py-2 text-left border-b">Actions</th>
                    </tr>
                </thead>
                <tbody id="appointment-table-body" class="bg-white">
                    @forelse ($appointments as $appointment)
                    <tr class="appointment-row hover:bg-gray-50">
                        <td class="px-4 py-2 border-b">
                            <span class="text-blue-600 font-semibold patient-name">
                                {{ 
                                    strtoupper(
                                        trim(
                                            implode(' ', array_filter([
                                                $appointment->user->name ?? null,
                                                $appointment->user->middle_name ?? null,
                                                $appointment->user->last_name ?? null,
                                                $appointment->user->suffix ?? null,
                                            ]))
                                        )
                                    )
                                }}
                            </span>
                        </td>
                        <td class="px-4 py-2 border-b">
                            @if($appointment->staff)
                                {{ strtoupper($appointment->staff->name ?? '') }} {{ strtoupper($appointment->staff->last_name ?? '') }}
                            @else
                                <span class="text-gray-500 italic">Unassigned</span>
                            @endif
                        </td>
                        <td class="px-4 py-2 border-b">
                            <div class="flex flex-col">
                                <span class="text-gray-800">{{ \Carbon\Carbon::parse($appointment->appointment_date)->format('M d, Y') }}</span>
                                <span class="text-gray-500 text-xs">{{ \Carbon\Carbon::parse($appointment->appointment_time)->format('h:i A') }}</span>
                            </div>
                        </td>
                        <td class="px-4 py-2 border-b">{{ ucfirst($appointment->type) ?? '-' }}</td>
                        <td class="px-4 py-2 border-b">
                            <span class="px-3 py-1 text-xs rounded-full font-semibold
                                @if($appointment->status == 'pending') bg-yellow-100 text-yellow-800
                                @elseif($appointment->status == 'confirmed') bg-green-100 text-green-800
                                @elseif($appointment->status == 'completed') bg-blue-100 text-blue-800
                                @else bg-red-100 text-red-800 @endif">
                                {{ ucfirst($appointment->status) }}
                            </span>
                        </td>
                        <td class="px-4 py-2 border-b">{{ Str::limit($appointment->notes, 50, '...') ?? '-' }}</td>
                        <td class="px-4 py-2 border-b text-sm text-gray-700 flex items-center space-x-3">
                            {{-- View Button --}}
                            <button 
                                type="button"
                                class="text-green-600 hover:text-green-800 transition"
                                onclick="window.dispatchEvent(new CustomEvent('open-modal', { detail: 'view-appointment-{{ $appointment->id }}' }))"
                                title="View"
                            >
                                <i class="fas fa-eye"></i>
                            </button>
                            
                            {{-- Edit Button --}}
                            <button 
                                type="button"
                                class="text-blue-600 hover:text-blue-800 transition"
                                onclick="window.dispatchEvent(new CustomEvent('open-modal', { detail: 'edit-appointment-{{ $appointment->id }}' }))"
                                title="Edit"
                            >
                                <i class="fas fa-edit"></i>
                            </button>

                            {{-- Archive Button --}}
                            <form method="POST" action="{{ route('admin.appointments.archive', $appointment) }}" id="archive-form-{{ $appointment->id }}" class="hidden">
                                @csrf @method('PATCH')
                            </form>
                            <button type="button" onclick="confirmArchive({{ $appointment->id }})" 
                                class="text-yellow-600 hover:text-yellow-800 transition" title="Archive">
                                <i class="fas fa-box-archive"></i>
                            </button>

                            <!-- {{-- Delete Button --}}
                            <form method="POST" action="{{ route('admin.appointments.destroy', $appointment) }}" id="delete-form-{{ $appointment->id }}" class="hidden">
                                @csrf @method('DELETE')
                            </form>
                            <button type="button" onclick="confirmDelete({{ $appointment->id }})" 
                                class="text-red-600 hover:text-red-800 transition" title="Delete">
                                <i class="fas fa-trash-alt"></i>
                            </button> -->
                        </td>
                    </tr>

                    {{-- Edit Modal --}}
                    <x-modal name="edit-appointment-{{ $appointment->id }}">
                        <div class="p-6 max-w-xl mx-auto">
                            <h2 class="text-xl font-bold text-gray-800 border-b-2 pb-2">Edit Appointment</h2>
                            <form method="POST" action="{{ route('admin.appointments.update', $appointment) }}" id="edit-form-{{ $appointment->id }}">
                                @csrf
                                @method('PUT')

                                <div class="grid grid-cols-1 md:grid-cols-2 gap-y-6 gap-x-8 text-lg">
                                    {{-- Patient --}}
                                    <div class="md:col-span-2">
                                        <label class="block mb-2 font-semibold text-gray-700">Patient</label>
                                        <div class="w-full border border-gray-300 rounded-md p-3 bg-gray-100 text-gray-800">
                                        {{ 
                                            ucwords(
                                                trim(
                                                    implode(' ', array_filter([
                                                        $appointment->user->name ?? null,
                                                        $appointment->user->middle_name ?? null,
                                                        $appointment->user->last_name ?? null,
                                                        $appointment->user->suffix ?? null,
                                                    ]))
                                                ) ?: 'N/A'
                                            )
                                        }}
                                    </div>
                                        <input type="hidden" name="user_id" value="{{ $appointment->user_id }}">
                                    </div>

                                    {{-- Staff --}}
                                    <div class="md:col-span-2">
                                        <label class="block mb-2 font-semibold text-gray-700">Staff</label>
                                        <select name="staff_id" class="w-full border border-gray-300 rounded-md p-3 focus:ring focus:ring-blue-200 focus:border-blue-500">
                                            <option value="">Unassigned</option>
                                            @foreach(App\Models\User::where('role', 'doctor')->get() as $doctor)
                                                <option value="{{ $doctor->id }}" 
                                                    {{ $appointment->staff_id == $doctor->id ? 'selected' : '' }}>
                                                    {{ 
                                                        ucwords(
                                                            trim(
                                                                implode(' ', array_filter([
                                                                    $doctor->name ?? null,
                                                                    $doctor->middle_name ?? null,
                                                                    $doctor->last_name ?? null,
                                                                    $doctor->suffix ?? null,
                                                                ]))
                                                            )
                                                        )
                                                    }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>

                                    {{-- Appointment Date --}}
                                    <div>
                                        <label class="block mb-2 font-semibold text-gray-700">Date</label>
                                        <input type="date" name="appointment_date" 
                                            class="w-full border border-gray-300 rounded-md p-3 focus:ring focus:ring-blue-200 focus:border-blue-500" 
                                            value="{{ $appointment->appointment_date }}" required>
                                    </div>

                                    {{-- Appointment Time --}}
                                    <div>
                                        <label class="block mb-2 font-semibold text-gray-700">Time</label>
                                        <input type="time" name="appointment_time" 
                                            class="w-full border border-gray-300 rounded-md p-3 focus:ring focus:ring-blue-200 focus:border-blue-500" 
                                            value="{{ $appointment->appointment_time }}" required>
                                    </div>

                                    {{-- Type --}}
                                    <div class="md:col-span-2">
                                        <label class="block mb-2 font-semibold text-gray-700">Type</label>
                                        <input type="text" name="type" 
                                            class="w-full border border-gray-300 rounded-md p-3 focus:ring focus:ring-blue-200 focus:border-blue-500" 
                                            value="{{ $appointment->type }}" placeholder="Consultation, Lab Test, etc.">
                                    </div>

                                    {{-- Status --}}
                                    <div class="md:col-span-2">
                                        <label class="block mb-2 font-semibold text-gray-700">Status</label>
                                        <select name="status" class="w-full border border-gray-300 rounded-md p-3 focus:ring focus:ring-blue-200 focus:border-blue-500" required>
                                            <option value="pending" {{ $appointment->status == 'pending' ? 'selected' : '' }}>Pending</option>
                                            <option value="confirmed" {{ $appointment->status == 'confirmed' ? 'selected' : '' }}>Confirmed</option>
                                            <option value="completed" {{ $appointment->status == 'completed' ? 'selected' : '' }}>Completed</option>
                                            <option value="cancelled" {{ $appointment->status == 'cancelled' ? 'selected' : '' }}>Cancelled</option>
                                        </select>
                                    </div>

                                    {{-- Notes --}}
                                    <div class="md:col-span-2">
                                        <label class="block mb-2 font-semibold text-gray-700">Notes</label>
                                        <textarea name="notes" class="w-full border border-gray-300 rounded-md p-3 focus:ring focus:ring-blue-200 focus:border-blue-500" rows="4">{{ $appointment->notes }}</textarea>
                                    </div>
                                </div>

                                {{-- Actions --}}
                                <div class="flex justify-end gap-3 mt-10">
                                    <button type="button" onclick="window.dispatchEvent(new CustomEvent('close-modal',{detail:'edit-appointment-{{ $appointment->id }}'}))"
                                        class="px-6 py-3 bg-gray-200 text-gray-700 rounded-lg font-semibold hover:bg-gray-300 transition-colors">
                                        Cancel
                                    </button>
                                    <button type="button" onclick="confirmEdit({{ $appointment->id }})" 
                                        class="px-6 py-3 bg-blue-600 text-white rounded-lg font-semibold hover:bg-blue-700 transition-colors">
                                        Update
                                    </button>
                                </div>
                            </form>
                        </div>
                    </x-modal>

                    {{-- View Modal --}}
                    <x-modal name="view-appointment-{{ $appointment->id }}">
                        <div class="p-8 max-w-xl mx-auto">
                            <h2 class="text-3xl font-bold text-gray-800 mb-8 border-b-2 pb-4 text-center">Appointment Details</h2>

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-y-6 gap-x-8 text-lg">
                                <div>
                                    <strong class="text-gray-600">Patient:</strong>
                                    <p class="text-gray-900 mt-2">
                                        {{ 
                                            ucwords(
                                                trim(
                                                    implode(' ', array_filter([
                                                        $appointment->user->name ?? null,
                                                        $appointment->user->middle_name ?? null,
                                                        $appointment->user->last_name ?? null,
                                                        $appointment->user->suffix ?? null,
                                                    ]))
                                                ) ?: 'N/A'
                                            )
                                        }}
                                    </p>
                                </div>

                                {{-- Doctor --}}
                                <div>
                                    <strong class="text-gray-600">Doctor:</strong>
                                    <p class="text-gray-900 mt-2">
                                        @if($appointment->staff)
                                            {{ 
                                                ucwords(
                                                    trim(
                                                        implode(' ', array_filter([
                                                            $appointment->staff->name ?? null,
                                                            $appointment->staff->middle_name ?? null,
                                                            $appointment->staff->last_name ?? null,
                                                            $appointment->staff->suffix ?? null,
                                                        ]))
                                                    )
                                                )
                                            }}
                                        @else
                                            Unassigned
                                        @endif
                                    </p>
                                </div>

                                {{-- Date --}}
                                <div>
                                    <strong class="text-gray-600">Date:</strong>
                                    <p class="text-gray-900 mt-2">{{ \Carbon\Carbon::parse($appointment->appointment_date)->format('M d, Y') }}</p>
                                </div>

                                {{-- Time --}}
                                <div>
                                    <strong class="text-gray-600">Time:</strong>
                                    <p class="text-gray-900 mt-2">{{ \Carbon\Carbon::parse($appointment->appointment_time)->format('h:i A') }}</p>
                                </div>

                                {{-- Type --}}
                                <div>
                                    <strong class="text-gray-600">Type:</strong>
                                    <p class="text-gray-900 mt-2">{{ $appointment->type ?? '-' }}</p>
                                </div>

                                {{-- Status --}}
                                <div>
                                    <strong class="text-gray-600">Status:</strong>
                                    <p class="text-gray-900 mt-2">{{ ucfirst($appointment->status) }}</p>
                                </div>

                                {{-- Notes --}}
                                <div class="col-span-1 md:col-span-2">
                                    <strong class="text-gray-600">Notes:</strong>
                                    <p class="text-gray-900 mt-2">{{ $appointment->notes ?? '-' }}</p>
                                </div>
                            </div>

                            <div class="flex justify-end mt-10">
                                <button type="button" 
                                    onclick="window.dispatchEvent(new CustomEvent('close-modal',{detail:'view-appointment-{{ $appointment->id }}'}))"
                                    class="px-8 py-3 bg-gray-200 text-gray-700 rounded-lg font-semibold hover:bg-gray-300 transition-colors text-base">
                                    Close
                                </button>
                            </div>
                        </div>
                    </x-modal>
                    @empty
                    <tr id="no-appointments-row">
                        <td colspan="7" class="px-4 py-4 text-center text-gray-500">
                            No appointments found.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

{{-- New Appointment Modal --}}
<x-modal name="new-appointment">
    <form method="POST" action="{{ route('admin.appointments.store') }}" class="p-6" id="new-appointment-form">
        @csrf

        {{-- Patient --}}
        <div class="mb-4">
            <label class="block mb-1 font-semibold">Patient</label>
            <select id="patient-select" name="user_id" class="w-full border" required>
                <option value="">Select Patient</option>
                @foreach(App\Models\User::where('role', 'student')->get() as $student)
                    <option value="{{ $student->id }}">
                        {{ 
                            strtoupper(
                                trim(
                                    implode(' ', array_filter([
                                        $student->name ?? null,
                                        $student->middle_name ?? null,
                                        $student->last_name ?? null,
                                        $student->suffix ?? null,
                                    ]))
                                )
                            )
                        }}
                    </option>
                @endforeach
            </select>
        </div>

        {{-- Staff --}}
        <div class="mb-4">
            <label class="block mb-1 font-semibold">Staff</label>
            <select name="staff_id" class="w-full border rounded p-2">
                <option value=""disabled selected>Staff Assign</option>
                @foreach(App\Models\User::where('role', 'doctor')->get() as $doctor)
                    <option value="{{ $doctor->id }}">
                        {{ 
                            strtoupper(
                            trim(
                                implode(' ', array_filter([
                                    $doctor->name ?? null,
                                    $doctor->middle_name ?? null,
                                    $doctor->last_name ?? null,
                                    $doctor->suffix ?? null,
                                ]))
                            )
                            )
                        }}
                    </option>
                @endforeach
            </select>
        </div>

        {{-- Appointment Date --}}
        <div class="mb-4">
            <label class="block mb-1 font-semibold">Date</label>
            <input type="date" name="appointment_date" class="w-full border rounded p-2" required>
        </div>

        {{-- Appointment Time --}}
        <div class="mb-4">
            <label class="block mb-1 font-semibold">Time</label>
            <input type="time" name="appointment_time" class="w-full border rounded p-2" required>
        </div>

        {{-- Type --}}
        <div class="mb-4">
            <label class="block mb-1 font-semibold">Type</label>
            <select name="type" class="w-full border rounded p-2">
                <option value="">Select Type</option>
                <option value="consultation">Consultation</option>
                <option value="follow_up">Follow Up</option>
                <option value="others">Others</option>
            </select>
        </div>

        {{-- Status --}}
        <div class="mb-4">
            <label class="block mb-1 font-semibold">Status</label>
            <select name="status" class="w-full border rounded p-2" required>
                <option value="pending">Pending</option>
                <option value="confirmed">Confirmed</option>
                <option value="completed">Completed</option>
                <option value="cancelled">Cancelled</option>
            </select>
        </div>

        {{-- Notes --}}
        <div class="mb-4">
            <label class="block mb-1 font-semibold">Notes</label>
            <textarea name="notes" class="w-full border rounded p-2" rows="3"></textarea>
        </div>

        {{-- Actions --}}
        <div class="flex justify-end gap-2">
            <button type="button" onclick="window.dispatchEvent(new CustomEvent('close-modal',{detail:'new-appointment'}))"
                class="px-4 py-2 bg-gray-200 rounded">Cancel</button>
            <button type="button" onclick="confirmCreate()" class="px-4 py-2 bg-blue-600 text-white rounded">Save</button>
        </div>
    </form>
</x-modal>

{{-- SweetAlert2 Scripts --}}
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="https://cdn.jsdelivr.net/npm/tom-select/dist/js/tom-select.complete.min.js"></script>
<link href="https://cdn.jsdelivr.net/npm/tom-select/dist/css/tom-select.css" rel="stylesheet">

<script>
    // Initialize Tom Select for patient dropdown
    document.addEventListener('DOMContentLoaded', function() {
        if (document.getElementById('patient-select')) {
            new TomSelect("#patient-select", {
                create: false,
                sortField: {
                    field: "text",
                    direction: "asc"
                }
            });
        }
    });

    // Search functionality
    function filterAppointments() {
    const searchTerm = document.getElementById('search-appointments').value.toLowerCase().trim();
    const filterType = document.getElementById('filter-type').value.toLowerCase().trim();
    const filterStatus = document.getElementById('filter-status').value.toLowerCase().trim();

    const rows = document.querySelectorAll('.appointment-row');
    const noAppointmentsRow = document.getElementById('no-appointments-row');
    const tbody = document.getElementById('appointment-table-body');
    let visibleRows = 0;

    rows.forEach(row => {
        const patientName = row.querySelector('.patient-name')?.textContent.toLowerCase() || '';
        const typeText = row.querySelector('td:nth-child(4)')?.textContent.toLowerCase().trim() || '';
        const statusText = row.querySelector('td:nth-child(5)')?.textContent.toLowerCase().trim() || '';

        const matchesSearch = !searchTerm || patientName.includes(searchTerm);
        const matchesType = !filterType || typeText === filterType;
        const matchesStatus = !filterStatus || statusText === filterStatus;

        const isVisible = matchesSearch && matchesType && matchesStatus;
        row.style.display = isVisible ? '' : 'none';

        if (isVisible) visibleRows++;
    });

    // Show/hide "No results found" row dynamically
    let noResultsRow = document.getElementById('no-search-results');
    if (visibleRows === 0 && rows.length > 0) {
        if (!noResultsRow) {
            noResultsRow = document.createElement('tr');
            noResultsRow.id = 'no-search-results';
            noResultsRow.innerHTML = `
                <td colspan="7" class="px-4 py-4 text-center text-gray-500">
                    No appointments found matching your filters.
                </td>`;
            tbody.appendChild(noResultsRow);
        }
    } else if (noResultsRow) {
        noResultsRow.remove();
    }

    // Hide default "no appointments" message when filters are active
    if (noAppointmentsRow) {
        const hasActiveFilter = searchTerm || filterType || filterStatus;
        noAppointmentsRow.style.display = hasActiveFilter ? 'none' : '';
    }
}

// Trigger filtering whenever filters or search input change
document.getElementById('filter-type').addEventListener('change', filterAppointments);
document.getElementById('filter-status').addEventListener('change', filterAppointments);
document.getElementById('search-appointments').addEventListener('input', filterAppointments);

    // Create confirmation
    function confirmCreate() {
        const form = document.getElementById('new-appointment-form');

        if (form.checkValidity()) {
            Swal.fire({
                text: 'Are you sure you want to create this appointment?',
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
    }

    // Store initial form values for edit forms
    document.addEventListener("DOMContentLoaded", () => {
        document.querySelectorAll("form[id^='edit-form-']").forEach(form => {
            Array.from(form.elements).forEach(el => {
                if (el.name) {
                    el.setAttribute("data-initial", el.value);
                }
            });
        });
    });

    // Edit confirmation
    function confirmEdit(appointmentId) {
        let form = document.getElementById("edit-form-" + appointmentId);
        let hasChanged = false;

        Array.from(form.elements).forEach(el => {
            if (el.name && el.value !== el.getAttribute("data-initial")) {
                hasChanged = true;
            }
        });

        if (!hasChanged) {
            Swal.fire({
                toast: true,
                position: 'top-end',
                icon: 'warning',
                title: 'No changes detected',
                showConfirmButton: false,
                timer: 3000,
                timerProgressBar: true
            });
            return;
        }

        Swal.fire({
            text: 'Are you sure you want to update this appointment?',
            showCancelButton: true,
            confirmButtonColor: '#3b82f6',
            cancelButtonColor: '#6b7280',
            confirmButtonText: 'Yes'
        }).then((result) => {
            if (result.isConfirmed) {
                form.submit();
            }
        });
    }

    // Archive confirmation
    function confirmArchive(appointmentId) {
        Swal.fire({
            text: 'This appointment will be archived but can be restored later.',
            showCancelButton: true,
            confirmButtonColor: '#3b82f6',
            cancelButtonColor: '#6b7280',
            confirmButtonText: 'Yes'
        }).then((result) => {
            if (result.isConfirmed) {
                document.getElementById('archive-form-' + appointmentId).submit();
            }
        });
    }

    // Delete confirmation
    function confirmDelete(appointmentId) {
        Swal.fire({
            text: 'This action cannot be undone! The appointment will be permanently deleted.',
            showCancelButton: true,
            confirmButtonColor: '#ef4444',
            cancelButtonColor: '#6b7280',
            confirmButtonText: 'Yes'
        }).then((result) => {
            if (result.isConfirmed) {
                document.getElementById('delete-form-' + appointmentId).submit();
            }
        });
    }

    // Success message handling
    @if(session('success'))
        Swal.fire({
            toast: true,
            position: 'top-end',
            icon: 'success', 
            title: '{{ session('success') }}', 
            showConfirmButton: false,
            timer: 2000,
            timerProgressBar: true
        });
    @endif
</script>

@if(request()->get('moduleLocked'))
<script>
document.addEventListener("DOMContentLoaded", function () {

    const reportContainer = document.getElementById("appointment-container");
    const moduleKey = '{{ request()->get("moduleKey", "admin.appointment") }}'; // Get the actual module name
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