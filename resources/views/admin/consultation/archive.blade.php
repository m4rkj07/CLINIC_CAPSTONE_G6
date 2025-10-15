<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Consultation Archive Logs | Clinic</title>
</head>
<body>
    @extends('layouts.admin')

@section('content')
<div class="p-6 bg-white shadow rounded-lg">
    {{-- Top bar: Title and Export Buttons --}}
    <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between mb-6 gap-4">
        <h2 class="text-xl font-semibold">Archived Consultations</h2>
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
                        class="px-4 py-2 text-left border-b cursor-pointer group select-none"
                        onclick="sortConsultations(this)"
                        data-sort-by="created-at"
                        data-sort-order="desc"
                        role="button"
                        aria-label="Sort by date"
                    >
                        Date 
                        <i class="fas fa-sort text-xs text-gray-600 ml-1"></i>
                    </th>
                    <th 
                        class="px-4 py-2 text-left border-b cursor-pointer group select-none"
                        onclick="sortConsultations(this)"
                        data-sort-by="updated-at"
                        role="button"
                        aria-label="Sort by archives date"
                    >
                        Archives Date 
                        <i class="fas fa-sort text-xs text-gray-400 group-hover:text-gray-600 ml-1"></i>
                    </th>
                    <th class="px-4 py-2 text-left border-b">Actions</th>
                </tr>
            </thead>
            <tbody id="consultation-table-body" class="bg-white">
                @forelse($archivedConsultations as $c)
                    <tr 
                        class="hover:bg-gray-50" 
                        data-created-at="{{ $c->created_at->format('Y-m-d H:i:s') }}"
                        data-updated-at="{{ $c->updated_at->format('Y-m-d H:i:s') }}"
                    >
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
                        <td class="px-4 py-2 border-b text-gray-500">{{ $c->updated_at->format('M j, Y - g:i A') }}</td>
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

                            {{-- Restore Button --}}
                            <button
                                type="button"
                                class="text-green-600 hover:text-green-800 transition"
                                onclick="confirmRestoreConsultation({{ $c->id }})"
                                title="Restore"
                            >
                                <i class="fas fa-undo"></i>
                            </button>

                            {{-- Hidden form for restore --}}
                            <form 
                                id="restore-form-{{ $c->id }}"
                                action="{{ route('admin.consultation.restore', $c->id) }}" 
                                method="POST" 
                                class="hidden"
                            >
                                @csrf 
                                @method('PATCH')
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center px-4 py-4 text-gray-500">
                            No archived consultations found.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<!-- View Modal -->
<x-modal name="view-consultation" maxWidth="2xl">
    <div class="p-6 space-y-6 text-sm text-gray-800" x-data="{ consultation: null }" x-init="
        window.addEventListener('show-consultation', e => {
            consultation = e.detail;
        })
    ">
        <template x-if="consultation">
            <div>
                <div class="flex justify-between items-center mb-4">
                    <h2 class="text-xl font-semibold text-gray-900">Consultation Details</h2>
                    <a 
                        class="inline-flex items-center bg-red-600 text-white px-3 py-2 rounded hover:bg-red-700 transition"
                        :href="`/admin/consultation/${consultation.id}/pdf`"
                        target="_blank"
                        title="Download PDF"
                    >
                        <i class="fas fa-file-pdf"></i>
                    </a>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
                    <!-- Left Column -->
                    <div>
                        <label class="font-semibold text-gray-700">Consultation ID:</label>
                        <div class="mt-1" x-text="10000 + consultation.id"></div>
                    </div>

                    <div>
                        <label class="font-semibold text-gray-700">Username:</label>
                        <div class="mt-1" x-text="consultation.user.username"></div>
                    </div>

                    <div>
                        <label class="font-semibold text-gray-700">Patient Name:</label>
                        <div class="mt-1" 
                            x-text="[consultation.user.name, consultation.user.middle_name, consultation.user.last_name, consultation.user.suffix]
                                .map(part => part ? part.charAt(0).toUpperCase() + part.slice(1).toLowerCase() : '')
                                .filter(Boolean)
                                .join(' ')"
                        ></div>
                    </div>

                    <div>
                        <label class="font-semibold text-gray-700">Date:</label>
                        <div class="mt-1"
                            x-text="new Date(consultation.created_at).toLocaleString('en-US', { month: 'long', day: 'numeric', year: 'numeric', hour: 'numeric', minute: '2-digit', hour12: true })"
                        ></div>
                    </div>

                    <!-- Full Width Notes -->
                    <div class="md:col-span-2">
                        <label class="font-semibold text-gray-700">Notes:</label>
                        <p class="mt-1 text-gray-700 whitespace-pre-line" x-text="consultation.notes || 'No notes provided.'"></p>
                    </div>

                    <!-- Full Width Items -->
                    <div class="md:col-span-2">
                        <label class="font-semibold text-gray-700">Items Given:</label>
                        <ul class="mt-1 list-disc list-inside space-y-1 text-gray-700">
                            <template x-if="consultation.inventories.length > 0">
                                <template x-for="item in consultation.inventories" :key="item.id">
                                    <li>
                                        <span x-text="item.pivot.quantity_given"></span>
                                        <span x-text="item.unit"></span> of 
                                        <span x-text="item.name"></span>
                                    </li>
                                </template>
                            </template>
                            <template x-if="consultation.inventories.length === 0">
                                <li>No items given.</li>
                            </template>
                        </ul>
                    </div>
                </div>
            </div>
        </template>
    </div>
</x-modal>

<script>
    const VIEW_PASSWORD = 'clinic123';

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
        
        updateExportLinks();
    });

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

    // Restore Consultation with SweetAlert
    function confirmRestoreConsultation(consultationId) {
        Swal.fire({
            text: "Are you sure you want to restore this consultation?",
            showCancelButton: true,
            confirmButtonColor: '#16a34a',
            cancelButtonColor: '#6b7280',
            confirmButtonText: 'Yes'
        }).then((result) => {
            if (result.isConfirmed) {
                document.getElementById(`restore-form-${consultationId}`).submit();
            }
        });
    }

    function showConsultation(data) {
        window.dispatchEvent(new CustomEvent('open-modal', { detail: 'view-consultation' }));
        window.dispatchEvent(new CustomEvent('show-consultation', { detail: data }));
    }

    let debounceTimeout;

    function filterConsultations() {
        clearTimeout(debounceTimeout);
        debounceTimeout = setTimeout(() => {
            const search = document.getElementById('search-input').value.trim().toLowerCase();
            const selectedMonth = document.getElementById('month-filter').value;
            const tbody = document.getElementById('consultation-table-body');
            const rows = tbody.querySelectorAll("tr");
            let hasResults = false;

            // Update export links every time filters change
            updateExportLinks();

            rows.forEach(row => {
                // Skip the no-results row if it exists
                if (row.id === 'no-results') return;
                
                // Make sure the row has enough columns
                if (row.children.length < 4) return;

                const consultationId = row.children[0]?.textContent.toLowerCase() || "";
                const username = row.children[1]?.textContent.toLowerCase() || "";
                const patientName = row.children[2]?.textContent.toLowerCase() || "";
                
                // Use the data-created-at attribute for more robust date parsing
                const rawDate = row.getAttribute('data-created-at');
                const date = rawDate ? new Date(rawDate) : null;
                const rowMonth = date ? date.getMonth() + 1 : null;
    
                // Combine all search fields
                const matchesSearch =
                    consultationId.includes(search) ||
                    username.includes(search) ||
                    patientName.includes(search);

                const matchesMonth = !selectedMonth || parseInt(selectedMonth) === rowMonth;

                const shouldShow = matchesSearch && matchesMonth;
                row.style.display = shouldShow ? "" : "none";

                if (shouldShow) hasResults = true;
            });

            // Handle no results row
            const noRow = document.getElementById('no-results');
            if (!hasResults && !noRow) {
                const tr = document.createElement('tr');
                tr.id = 'no-results';
                tr.innerHTML = `<td colspan="6" class="text-center p-4 text-sm text-gray-500">No matching archived consultations found.</td>`;
                tbody.appendChild(tr);
            } else if (hasResults && noRow) {
                noRow.remove();
            }
        }, 200);
    }
    
    // --- GENERIC SORT FUNCTION ---
    function sortConsultations(element) {
        const sortBy = element.dataset.sortBy;
        const currentOrder = element.dataset.sortOrder;
        const newOrder = currentOrder === 'desc' ? 'asc' : 'desc';

        const tbody = document.getElementById('consultation-table-body');
        const rows = Array.from(tbody.querySelectorAll('tr'));
        
        const noRow = document.getElementById('no-results');
        if (noRow) noRow.remove();

        rows.sort((a, b) => {
            const dateA = new Date(a.dataset[sortBy.replace(/-./g, x => x[1].toUpperCase())]);
            const dateB = new Date(b.dataset[sortBy.replace(/-./g, x => x[1].toUpperCase())]);

            if (newOrder === 'asc') {
                return dateA - dateB;
            } else {
                return dateB - dateA;
            }
        });

        // Update the table body
        rows.forEach(row => tbody.appendChild(row));

        // Update sorting indicators for all headers
        const sortableHeaders = document.querySelectorAll('th[data-sort-by]');
        sortableHeaders.forEach(th => {
            const icon = th.querySelector('.fas');
            if (th === element) {
                // Update the clicked header's icon and order
                th.dataset.sortOrder = newOrder;
                icon.classList.remove('fa-sort', 'fa-sort-up', 'fa-sort-down');
                if (newOrder === 'asc') {
                    icon.classList.add('fa-sort-up', 'text-gray-600');
                    icon.classList.remove('text-gray-400');
                } else {
                    icon.classList.add('fa-sort-down', 'text-gray-600');
                    icon.classList.remove('text-gray-400');
                }
            } else {
                // Reset other headers
                delete th.dataset.sortOrder;
                icon.classList.remove('fa-sort-up', 'fa-sort-down', 'text-gray-600');
                icon.classList.add('fa-sort', 'text-gray-400');
            }
        });

        // Update export links after sorting
        updateExportLinks();
    }
    
    // --- FUNCTION TO UPDATE EXPORT LINKS ---
    function updateExportLinks() {
        const month = document.getElementById('month-filter').value;
        const sortHeader = document.querySelector('th[data-sort-order]');
        const sortOrder = sortHeader ? sortHeader.dataset.sortOrder : 'desc';
        const sortBy = sortHeader ? sortHeader.dataset.sortBy : 'created-at';
        
        const params = new URLSearchParams();
        if (month) params.append('month', month);
        params.append('sort_by', sortBy);
        params.append('sort_order', sortOrder);

        const queryString = params.toString();

        document.getElementById('export-csv-link').href = "{{ route('admin.consultation.archive.export.csv') }}" + (queryString ? '?' + queryString : '');
        document.getElementById('export-xlsx-link').href = "{{ route('admin.consultation.archive.export.xlsx') }}" + (queryString ? '?' + queryString : '');
        document.getElementById('export-pdf-link').href = "{{ route('admin.consultation.archive.export.pdf') }}" + (queryString ? '?' + queryString : '');
    }
</script>
@endsection

</body>
</html>