<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="{{ asset('logo/bcplogin.png') }}">
    <title>Consultation | Clinic</title>
</head>
<body>
@extends('layouts.admin')

@section('content')
<div id="consultation-container" class="{{ request()->get('moduleLocked') ? 'blur-sm pointer-events-none' : '' }}"> 
    <div class="p-6 bg-white shadow rounded-lg">
        {{-- Top bar: Title + New Consultation Button --}}
        <div class="flex items-center justify-between mb-6">
            <h2 class="text-xl font-semibold">Consultations</h2>
            @if(auth()->user()->role !== 'nurse')
                <button 
                    onclick="window.dispatchEvent(new CustomEvent('open-modal', { detail: 'create-consultation' }))"
                    class="bg-blue-600 hover:bg-blue-700 text-white text-sm px-4 py-2 rounded-lg shadow-sm transition">
                    + New Consultation
                </button>
            @endif

        </div>

        {{-- Filters and Export --}}
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-4">
            <div class="flex flex-col sm:flex-row sm:items-center gap-3 w-full">
                {{-- Search --}}
                <input 
                    type="text" 
                    id="search-input" 
                    placeholder="Search patient..." 
                    class="w-full sm:w-60 px-3 py-2 text-sm border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
                    oninput="filterConsultations()"
                >

                {{-- Month Filter --}}
                <select 
                    id="month-filter" 
                    onchange="filterConsultations()" 
                    class="w-full sm:w-40 px-3 py-2 text-sm text-gray-700 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
                >
                    <option value="">Months</option>
                    @foreach(range(1, 12) as $m)
                        <option value="{{ $m }}">{{ \Carbon\Carbon::create()->month($m)->format('F') }}</option>
                    @endforeach
                </select>
            </div>

            {{-- Export Buttons --}}
            <div class="flex gap-2">
                <a href="#" id="export-csv-link" class="bg-blue-600 text-white px-3 py-2 rounded hover:bg-blue-700 transition" title="Export as CSV">
                    <i class="fas fa-file-csv"></i>
                </a>
                <a href="#" id="export-xlsx-link" class="bg-green-600 text-white px-3 py-2 rounded hover:bg-green-700 transition" title="Export as Excel">
                    <i class="fas fa-file-excel"></i>
                </a>
                <a href="#" id="export-pdf-link" class="bg-red-600 text-white px-3 py-2 rounded hover:bg-red-700 transition" title="Export as PDF">
                    <i class="fas fa-file-pdf"></i>
                </a>
            </div>
        </div>

        <!-- Consultation Table -->
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm border border-gray-200 shadow-sm rounded-lg overflow-hidden">
                <thead class="bg-gray-50 text-gray-700">
                    <tr>
                        <th class="px-4 py-2 text-left border-b">Consultation ID</th>
                        <th class="px-4 py-2 text-left border-b">Student No.</th>
                        <th class="px-4 py-2 text-left border-b">Patient</th>
                        <th 
                            class="px-4 py-2 text-left border-b cursor-pointer select-none"
                            onclick="sortTableByDate()"
                        >
                            Date 
                            <i id="sort-arrow" class="fas fa-sort text-xs text-gray-400 group-hover:text-gray-600 ml-1"></i>
                        </th>

                        <th class="px-4 py-2 text-left border-b">Actions</th>
                    </tr>
                </thead>
                <tbody id="consultation-table-body" class="bg-white">
                    @forelse($consultations as $c)
                        <tr class="hover:bg-gray-50">
                            <td class="px-4 py-2 border-b">{{ 10000 + $c->id }}</td>
                            <td class="px-4 py-2 border-b">
                                <span class="inline-block bg-gray-200 text-gray-800 text-xs font-semibold px-3 py-1 rounded-full">
                                    {{ $c->user->username }}
                                </span>
                            </td>

                            <td class="px-4 py-2 border-b">
                                <span class="text-blue-600 font-semibold">
                                    {{
                                        trim(
                                            implode(' ', array_filter([
                                                $c->user->name ? ucwords(strtolower($c->user->name)) : null,
                                                $c->user->middle_name ? ucwords(strtolower($c->user->middle_name)) : null,
                                                $c->user->last_name ? ucwords(strtolower($c->user->last_name)) : null,
                                                $c->user->suffix ? ucwords(strtolower($c->user->suffix)) : null,
                                            ]))
                                        )
                                    }}
                                </span>
                            </td>

                            <td class="px-4 py-2 border-b">{{ $c->created_at->format('M j, Y - g:i A') }}</td>
                            <td class="px-4 py-2 border-b text-sm text-gray-700 flex items-center space-x-3">

                                {{-- View Button --}}
                                <button 
                                    type="button"
                                    class="text-blue-600 hover:text-blue-800 transition"
                                    onclick="verifyPasswordThenShow({{ $c->toJson() }})"
                                    title="View"
                                >
                                    <i class="fas fa-eye"></i>
                                </button>

                                {{-- Archive Button --}}
                                <button
                                    type="button"
                                    class="text-yellow-600 hover:text-yellow-800 transition"
                                    onclick="confirmArchiveConsultation({{ $c->id }})"
                                    title="Archive"
                                >
                                    <i class="fas fa-box-archive"></i>
                                </button>

                                <!-- {{-- Delete Button --}}
                                <button
                                    type="button"
                                    class="text-red-600 hover:text-red-800 transition"
                                    onclick="confirmDeleteConsultation({{ $c->id }})"
                                    title="Delete"
                                >
                                    <i class="fas fa-trash-alt"></i>
                                </button> -->

                                {{-- Hidden forms for archive and delete --}}
                                <form 
                                    id="archive-form-{{ $c->id }}"
                                    action="{{ route('admin.consultation.archive', $c->id) }}" 
                                    method="POST" 
                                    class="hidden"
                                >
                                    @csrf 
                                    @method('PATCH')
                                </form>

                                <form 
                                    id="delete-form-{{ $c->id }}"
                                    action="{{ route('admin.consultation.destroy', $c->id) }}" 
                                    method="POST" 
                                    class="hidden"
                                >
                                    @csrf 
                                    @method('DELETE')
                                </form>

                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center px-4 py-4 text-gray-500">
                                No consultations found.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>    

{{-- Modal for creating consultation --}}
<x-modal name="create-consultation" maxWidth="2xl">
    <div class="p-6">
        <h2 class="text-lg font-semibold mb-4">New Consultation</h2>
        <form method="POST" action="{{ route('admin.consultation.store') }}" id="create-consultation-form">
            @csrf

            <div class="mb-4"
                x-data="{
                    username: '',
                    userData: {
                        id: '',
                        name: '',
                        middle_name: '',
                        last_name: '',
                        suffix: ''
                    },

                    async fetchUser() {
                        if (this.username.length >= 3) {
                            try {
                                const res = await fetch(`/admin/patient-lookup?username=${this.username}`);
                                const data = await res.json();

                                if (data && data.id) {
                                    this.userData = data;
                                } else {
                                    this.clearUserData();
                                }
                            } catch (err) {
                                console.error('Error:', err);
                                this.clearUserData();
                            }
                        } else {
                            this.clearUserData();
                        }
                    },

                    clearUserData() {
                        this.userData = {
                            id: '',
                            name: '',
                            middle_name: '',
                            last_name: '',
                            suffix: ''
                        };
                    },

                    capitalize(str) {
                        return str ? str
                            .toLowerCase()
                            .replace(/\b\w/g, char => char.toUpperCase()) : '—';
                    }
                }"
            >
                <label class="block text-sm font-medium mb-1">Patient Username</label>

                <input
                    type="text"
                    x-model="username"
                    @input.debounce.500ms="fetchUser"
                    class="w-full border rounded p-2"
                    placeholder="Enter username..."
                    autocomplete="off"
                >

                <input type="hidden" name="user_id" :value="userData.id">

                <!-- Always visible labels, populated when data is fetched -->
                <div class="mt-3 bg-gray-100 border p-3 rounded text-sm space-y-1">
                    <div><strong>Name:</strong> <span x-text="capitalize(userData.name)"></span></div>
                    <div><strong>Middle Name:</strong> <span x-text="capitalize(userData.middle_name)"></span></div>
                    <div><strong>Last Name:</strong> <span x-text="capitalize(userData.last_name)"></span></div>
                    <div><strong>Suffix:</strong> <span x-text="capitalize(userData.suffix)"></span></div>
                </div>

                <!-- Message if no match -->
                <template x-if="!userData.id && username.length >= 3">
                    <div class="mt-2 text-sm text-red-500">No user found with that username.</div>
                </template>
            </div>

            {{-- Items Given --}}
            <div class="mb-4">
                <label class="block text-sm font-medium">Items Given</label>
                <div class="space-y-2">
                    @foreach($inventories->whereIn('category', ['Medicine', 'Medical Supply']) as $item)
                        <div class="flex items-center space-x-2">
                            <input type="checkbox" name="items[{{ $item->id }}][selected]" value="1" class="mr-2">
                            <span>{{ $item->name }} ({{ $item->quantity }} {{ $item->unit }})</span>
                            <input type="number" name="items[{{ $item->id }}][quantity_given]" class="border rounded p-1 w-24" placeholder="Qty" min="1">
                        </div>
                    @endforeach
                </div>
            </div>

            {{-- Notes --}}
            <div class="mb-4">
                <label class="block text-sm font-medium">Remarks</label>
                <textarea name="notes" class="w-full border rounded p-2"></textarea>
            </div>

            <div class="text-right">
                <button type="button" onclick="confirmSaveConsultation()" class="bg-blue-600 text-white px-4 py-2 rounded">Save</button>
            </div>
        </form>
    </div>
</x-modal>

<!-- View Modal -->
<x-modal name="view-consultation" maxWidth="2xl">
    <div class="p-6 space-y-6 text-sm text-gray-800" x-data="{ data: null }" x-init="
        window.addEventListener('show-consultation', e => {
            data = e.detail;
        })
    ">
        <template x-if="data">
            <div>
                <div class="flex justify-between items-center mb-4">
                    <h2 class="text-xl font-semibold text-gray-900">Consultation Details</h2>
                    <a 
                        class="inline-flex items-center bg-red-600 text-white px-3 py-2 rounded hover:bg-red-700 transition"
                        :href="`/admin/consultation/${data.id}/pdf`"
                        target="_blank"
                    >
                        <i class="fas fa-file-pdf"></i>
                    </a>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
                    <!-- Left Column -->
                    <div>
                        <label class="font-semibold text-gray-700">Consultation ID:</label>
                        <div class="mt-1" x-text="10000 + data.id"></div>
                    </div>

                    <div>
                        <label class="font-semibold text-gray-700">Username:</label>
                        <div class="mt-1" x-text="data.user.username"></div>
                    </div>

                    <div>
                        <label class="font-semibold text-gray-700">Patient Name:</label>
                        <div class="mt-1" 
                            x-text="[data.user.name, data.user.middle_name, data.user.last_name, data.user.suffix]
                                .map(part => part 
                                    ? part
                                        .toLowerCase()
                                        .split(' ')
                                        .map(word => word.charAt(0).toUpperCase() + word.slice(1))
                                        .join(' ') 
                                    : ''
                                )
                                .join(' ')
                                .trim()"
                        ></div>
                    </div>

                    <div>
                        <label class="font-semibold text-gray-700">Date:</label>
                        <div class="mt-1"
                            x-text="(() => {
                                const date = new Date(data.created_at);
                                const datePart = date.toLocaleDateString('en-US', { month: 'long', day: 'numeric', year: 'numeric' });
                                const timePart = date.toLocaleTimeString('en-US', { hour: 'numeric', minute: '2-digit', hour12: true });
                                return `${datePart} at ${timePart}`;
                            })()"
                        ></div>
                    </div>

                    <!-- Full Width Notes -->
                    <div class="md:col-span-2">
                        <label class="font-semibold text-gray-700">Remarks:</label>
                        <p class="mt-1 text-gray-700" x-text="data.notes || 'No notes provided.'"></p>
                    </div>

                    <!-- Full Width Items -->
                    <div class="md:col-span-2">
                        <label class="font-semibold text-gray-700">Items Given:</label>
                        <ul class="mt-1 list-disc list-inside space-y-1 text-gray-700">
                            <template x-for="item in data.inventories" :key="item.id">
                                <li>
                                    <span x-text="item.pivot.quantity_given"></span>
                                    <span x-text="item.unit"></span> of 
                                    <span x-text="item.name"></span>
                                </li>
                            </template>
                        </ul>
                    </div>
                </div>
            </div>
        </template>
    </div>
</x-modal>

<script>
    const Toast = Swal.mixin({
        toast: true,
        position: 'top-end',
        showConfirmButton: false,
        timer: 2000,
        timerProgressBar: true,
        showClass: {
            popup: 'animate__animated animate__fadeInDown animate__faster'
        },
        hideClass: {
            popup: 'animate__animated animate__fadeOutUp animate__faster'
        }
    });

    document.addEventListener('DOMContentLoaded', () => {
        // Show success message if exists
        @if(session('success'))
                Toast.fire({
                    icon: 'success',
                    title: '{{ session('success') }}'
                });
            @endif
    });

    const VIEW_PASSWORD = 'clinic123';

    // View Consultation with SweetAlert
    function verifyPasswordThenShow(consultation) {
        Swal.fire({
            title: 'Enter Password',
            input: 'password',
            inputPlaceholder: '••••••••',
            showCancelButton: true,
            confirmButtonText: 'View',
            cancelButtonText: 'Cancel',
            confirmButtonColor: '#3b82f6', 
            cancelButtonColor: '#9ca3af',
            allowOutsideClick: false,
            inputAttributes: {
                autocomplete: 'off',
                style: 'text-align:center;'
            },
            customClass: {
                popup: 'swal2-rounded',
            },
            inputValidator: (value) => {
                if (!value) return 'Please enter a password!';
            },
            preConfirm: (password) => {
                if (password !== VIEW_PASSWORD) {
                    Swal.showValidationMessage('Incorrect password!');
                    return false;
                }
                return true;
            }
        }).then((result) => {
            if (result.isConfirmed) {
                showConsultation(consultation);
                Toast.fire({
                    icon: 'success',
                    title: 'Access Granted'
                });
            }
        });
    }


    // Archive Consultation with SweetAlert
    function confirmArchiveConsultation(consultationId) {
        Swal.fire({
            text: "Are you sure you want to archive this consultation?",
            showCancelButton: true,
            confirmButtonColor: '#3b82f6',
            cancelButtonColor: '#6b7280',
            confirmButtonText: 'Yes'
        }).then((result) => {
            if (result.isConfirmed) {
                document.getElementById(`archive-form-${consultationId}`).submit();
            }
        });
    }

    // Delete Consultation with SweetAlert
    function confirmDeleteConsultation(consultationId) {
        Swal.fire({
            text: "Are you sure you want to delete this consultation?",
            showCancelButton: true,
            confirmButtonColor: '#ef4444',
            cancelButtonColor: '#6b7280',
            confirmButtonText: 'Yes'
        }).then((result) => {
            if (result.isConfirmed) {
                document.getElementById(`delete-form-${consultationId}`).submit();
            }
        });
    }

    // Save New Consultation with SweetAlert
    function confirmSaveConsultation() {
        // Check if patient is selected
        const userIdInput = document.querySelector('input[name="user_id"]');
        if (!userIdInput || !userIdInput.value) {
            Swal.fire({
                toast: true,
                position: 'top-end', // top-right corner
                icon: 'warning',
                title: 'No Patient Selected',
                showConfirmButton: false,
                timer: 3000,
                timerProgressBar: true
            });

            return;
        }

        Swal.fire({
            text: "Are you sure you want to save this new consultation?",
            showCancelButton: true,
            confirmButtonColor: '#3b82f6',
            cancelButtonColor: '#6b7280',
            confirmButtonText: 'Yes'
        }).then((result) => {
            if (result.isConfirmed) {
                document.getElementById('create-consultation-form').submit();
            }
        });
    }

    // Original showConsultation function remains unchanged
    function showConsultation(data) {
        window.dispatchEvent(new CustomEvent('open-modal', { detail: 'view-consultation' }));
        window.dispatchEvent(new CustomEvent('show-consultation', { detail: data }));
    }

    // Original filter function remains unchanged
    let debounceTimeout;

    function filterConsultations() {
        clearTimeout(debounceTimeout);
        debounceTimeout = setTimeout(() => {
            const search = document.getElementById('search-input').value.trim().toLowerCase();
            const selectedMonth = document.getElementById('month-filter').value;
            const tbody = document.getElementById('consultation-table-body');
            const rows = tbody.querySelectorAll("tr");
            let hasResults = false;

            rows.forEach(row => {
                // Make sure the row has enough columns
                if (row.children.length < 4) return;

                const consultationId = row.children[0]?.textContent.toLowerCase() || "";
                const username = row.children[1]?.textContent.toLowerCase() || "";
                const patientName = row.children[2]?.textContent.toLowerCase() || "";
                const dateText = row.children[3]?.textContent || "";

                // Extract month from date
                const month = new Date(dateText.replace(/ - /, ' ')).getMonth() + 1;

                // Combine all search fields
                const matchesSearch =
                    consultationId.includes(search) ||
                    username.includes(search) ||
                    patientName.includes(search);

                const matchesMonth = !selectedMonth || parseInt(selectedMonth) === month;

                const shouldShow = matchesSearch && matchesMonth;
                row.style.display = shouldShow ? "" : "none";

                if (shouldShow) hasResults = true;
            });

            // Handle no results row
            const noRow = document.getElementById('no-results');
            if (!hasResults && !noRow) {
                const tr = document.createElement('tr');
                tr.id = 'no-results';
                tr.innerHTML = `<td colspan="5" class="text-center p-4 text-sm text-gray-500">No matching consultations found.</td>`;
                tbody.appendChild(tr);
            } else if (hasResults && noRow) {
                noRow.remove();
            }
        }, 200);
    }

    let dateSortAsc = true;

    function sortTableByDate() {
        const tbody = document.getElementById('consultation-table-body');
        const rows = Array.from(tbody.querySelectorAll('tr'));

        const noRow = document.getElementById('no-results');
        if (noRow) noRow.remove();

        rows.sort((a, b) => {
            const dateA = new Date(a.children[3]?.textContent.replace(/ - /, ' '));
            const dateB = new Date(b.children[3]?.textContent.replace(/ - /, ' '));
            return dateSortAsc ? dateA - dateB : dateB - dateA;
        });

        dateSortAsc = !dateSortAsc;
        rows.forEach(row => tbody.appendChild(row));
        const sortIcon = document.getElementById('sort-arrow');
        sortIcon.className = dateSortAsc 
            ? 'fas fa-sort-up text-xs text-gray-400 group-hover:text-gray-600 ml-1'
            : 'fas fa-sort-down text-xs text-gray-400 group-hover:text-gray-600 ml-1';

        updateExportUrl();
    }

    function updateExportUrl() {
        const month = document.getElementById('month-filter').value;
        const sort = dateSortAsc ? 'desc' : 'asc';

        const base = '/admin/consultation';

        document.getElementById('export-pdf-link').href = `${base}/export/pdf?${month ? 'month=' + month + '&' : ''}sort=${sort}`;
        document.getElementById('export-csv-link').href = `${base}/export/csv?${month ? 'month=' + month + '&' : ''}sort=${sort}`;
        document.getElementById('export-xlsx-link').href = `${base}/export/xlsx?${month ? 'month=' + month + '&' : ''}sort=${sort}`;
    }

    updateExportUrl();
    document.getElementById('month-filter').addEventListener('change', updateExportUrl);
</script>
@if(request()->get('moduleLocked'))
<script>
document.addEventListener("DOMContentLoaded", function () {

    const reportContainer = document.getElementById("consultation-container");
    const moduleKey = '{{ request()->get("moduleKey", "admin.consultation") }}'; // Get the actual module name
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
</body>
</html>