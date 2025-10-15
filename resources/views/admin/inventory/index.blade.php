<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inventory | Clinic</title>
</head>
<body>
@extends('layouts.admin')

@section('content')
<div id="inventory-container" class="{{ request()->get('moduleLocked') ? 'blur-sm pointer-events-none' : '' }}">
    <div class="p-6 bg-white shadow rounded-lg">
        <!-- Header -->
        <div class="flex items-center justify-between mb-6">
            <h2 class="text-xl font-bold">Inventory</h2>
            <button
                onclick="window.dispatchEvent(new CustomEvent('open-modal', { detail: 'create-inventory' }))"
                class="bg-blue-600 hover:bg-blue-700 text-white text-sm px-4 py-2 rounded-lg shadow-sm transition">
                + Add Item
            </button>
        </div>
        <!-- Filters + Export Buttons -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-4">

            {{-- Search + Category Filters --}}
            <div class="flex flex-col sm:flex-row sm:items-center gap-3 w-full sm:w-auto">
                <!-- Search Input -->
                <input 
                    type="text" 
                    id="search-input" 
                    placeholder="Search by name..."
                    class="w-full sm:w-60 px-3 py-2 text-sm border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
                    oninput="filterInventory()"
                >

                <!-- Category Filter Dropdown -->
                <div class="relative w-full sm:w-36">
                    <button 
                        onclick="toggleDropdown('category-options')" 
                        type="button" 
                        id="category-filter-button"
                        class="w-full flex justify-between items-center px-3 py-2 text-sm border border-gray-300 rounded-md bg-white text-gray-700 shadow-sm focus:ring-2 focus:ring-blue-500"
                    >
                        Category
                        <svg class="w-4 h-4 ml-2" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                        </svg>
                    </button>

                    <div 
                        id="category-options"
                        class="hidden absolute z-50 mt-1 w-full bg-white border border-gray-200 rounded shadow-lg p-2 space-y-1"
                    >
                        @foreach(['Medicine', 'Medical Supply', 'Equipment'] as $category)
                            <label class="flex items-center space-x-2 text-sm text-gray-700">
                                <input type="checkbox" class="category-checkbox" value="{{ $category }}" onchange="filterInventory()">
                                <span>{{ $category }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>
            </div>

            {{-- Export Buttons --}}
            <div class="flex flex-wrap gap-2">

                <a id="export-csv-btn"
                href="{{ route('admin.inventory.export.csv') }}"
                onclick="handleExport(event, 'CSV')"
                class="bg-blue-600 text-white px-3 py-2 rounded hover:bg-blue-700 transition">
                <i class="fas fa-file-csv"></i>
                </a>

                <a id="export-excel-btn"
                href="{{ route('admin.inventory.export.excel') }}"
                onclick="handleExport(event, 'Excel')"
                class="bg-green-600 text-white px-3 py-2 rounded hover:bg-green-700 transition">
                <i class="fas fa-file-excel"></i>
                </a>

                <a id="export-pdf-btn"
                href="{{ route('admin.inventory.export.pdf') }}"
                onclick="handleExport(event, 'PDF')"
                class="bg-red-600 text-white px-3 py-2 rounded hover:bg-red-700 transition">
                <i class="fas fa-file-pdf"></i>
                </a>
            </div>
        </div>
        <!-- Inventory Table -->
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm border border-gray-200 shadow-sm rounded-lg overflow-hidden">
                <thead class="bg-gray-50 text-gray-700">
                    <tr>
                        <th class="px-4 py-2 text-left border-b">Name</th>
                        <th class="px-4 py-2 text-left border-b cursor-pointer group" data-sort-key="category">
                            Category
                            <i class="fas fa-sort text-xs text-gray-400 group-hover:text-gray-600 ml-1"></i>
                        </th>
                        {{-- Quantity header is now sortable --}}
                        <th class="px-4 py-2 text-left border-b cursor-pointer group" data-sort-key="quantity">
                            Quantity
                            <i class="fas fa-sort text-xs text-gray-400 group-hover:text-gray-600 ml-1"></i>
                        </th>

                        @if($items->contains(fn($item) => $item->category === 'Equipment'))
                            <th class="px-4 py-2 text-left border-b cursor-pointer group" data-sort-key="status">
                            Status
                            <i class="fas fa-sort text-xs text-gray-400 group-hover:text-gray-600 ml-1"></i>
                            </th>
                        @endif

                        <th class="px-4 py-2 text-left border-b cursor-pointer group" data-sort-key="purchase-date">
                            Purchase Date
                            <i class="fas fa-sort text-xs text-gray-400 group-hover:text-gray-600 ml-1"></i>
                        </th>
                        <th class="px-4 py-2 text-left border-b cursor-pointer group" data-sort-key="expiration-date">
                            Expiration Date
                            <i class="fas fa-sort text-xs text-gray-400 group-hover:text-gray-600 ml-1"></i>
                        </th>
                        <th class="px-4 py-2 text-left border-b">Actions</th>
                    </tr>
                </thead>

                <tbody id="inventory-table-body" class="bg-white">
                    @foreach($items as $item)
                        <tr class="hover:bg-gray-50">
                            <td class="px-4 py-2 border-b">{{ ucfirst($item->name) }}</td>

                            <td class="px-4 py-2 border-b">
                                @php
                                    $categoryData = [
                                        'Medicine' => ['icon' => 'fas fa-capsules', 'class' => 'bg-blue-100 text-blue-800'],
                                        'Medical Supply' => ['icon' => 'fas fa-syringe', 'class' => 'bg-green-100 text-green-800'],
                                        'Equipment' => ['icon' => 'fas fa-stethoscope', 'class' => 'bg-yellow-100 text-yellow-800'],
                                    ];
                                    $data = $categoryData[$item->category] ?? ['icon' => 'fas fa-tag', 'class' => 'bg-gray-100 text-gray-800'];
                                @endphp
                                <span class="inline-flex items-center gap-1 px-2 py-1 text-xs font-semibold rounded-full {{ $data['class'] }}">
                                    <i class="{{ $data['icon'] }}"></i>
                                    {{ $item->category }}
                                </span>
                            </td>

                            {{-- Quantity cell --}}
                            <td class="px-4 py-2 border-b" data-sort-value="{{ $item->quantity }}">
                                @if($item->category === 'Equipment')
                                    x{{ $item->quantity }}
                                @else
                                    {{ $item->quantity }} {{ $item->unit }}
                                    @if(in_array($item->category, ['Medicine', 'Medical Supply']) && $item->isLowStock())
                                        <span class="ml-2 inline-block bg-red-100 text-red-700 text-xs font-semibold px-2 py-0.5 rounded-full">
                                            Low stock
                                        </span>
                                    @endif
                                @endif
                            </td>

                            @if($items->contains(fn($i) => $i->category === 'Equipment'))
                                @if($item->category === 'Equipment')
                                    <td class="px-4 py-2 border-b" data-sort-value="{{ strtolower($item->status) }}">
                                        @php
                                            $statusColor = match(strtolower($item->status)) {
                                                'working' => 'bg-green-100 text-green-700',
                                                'under maintenance' => 'bg-yellow-100 text-yellow-700',
                                                'damaged' => 'bg-red-100 text-red-700',
                                                default => 'bg-gray-100 text-gray-700',
                                            };
                                        @endphp
                                        <span class="inline-block {{ $statusColor }} text-xs font-semibold px-2 py-0.5 rounded-full">
                                            {{ ucfirst($item->status) }}
                                        </span>
                                    </td>
                                @else
                                    <td class="px-4 py-2 border-b text-gray-400 italic" data-sort-value="not-equipment">Not Equipment</td>
                                @endif
                            @endif

                            <td class="px-4 py-2 border-b" data-sort-value="{{ $item->purchase_date }}">
                                {{ \Carbon\Carbon::parse($item->purchase_date)->format('M j, Y') }}
                            </td>

                            <td class="px-4 py-2 border-b" data-sort-value="{{ $item->expiration_date }}">
                                {{ $item->expiration_date ? \Carbon\Carbon::parse($item->expiration_date)->format('M j, Y') : 'N/A' }}
                            </td>

                            <td class="px-4 py-2 border-b text-sm text-gray-700 flex items-center space-x-3">
                                {{-- Edit Button --}}
                                <button 
                                    onclick="openEditModal({{ json_encode($item) }})"
                                    class="text-blue-600 hover:text-blue-800 transition"
                                    title="Edit"
                                >
                                    <i class="fas fa-edit"></i>
                                </button>

                                {{-- Archive Button --}}
                                <form action="{{ route('admin.inventory.archive', $item->id) }}" method="POST" class="inline" id="archive-form-{{ $item->id }}">
                                    @csrf @method('PATCH')
                                    <button 
                                        type="button"
                                        onclick="confirmArchive({{ $item->id }}, '{{ $item->name }}')"
                                        class="text-yellow-600 hover:text-yellow-800 transition"
                                        title="Archive"
                                    >
                                        <i class="fas fa-archive"></i>
                                    </button>
                                </form>

                                <!-- {{-- Delete Button --}}
                                <form action="{{ route('admin.inventory.destroy', $item->id) }}" method="POST" class="inline" id="delete-form-{{ $item->id }}">
                                    @csrf @method('DELETE')
                                    <button 
                                        type="button"
                                        onclick="confirmDelete({{ $item->id }}, '{{ $item->name }}')"
                                        class="text-red-600 hover:text-red-800 transition"
                                        title="Delete"
                                    >
                                        <i class="fas fa-trash-alt"></i>
                                    </button>
                                </form> -->
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>    

{{-- CREATE MODAL --}}
<x-modal name="create-inventory" maxWidth="2xl">
    @if ($errors->any())
        <script>
            window.addEventListener('DOMContentLoaded', () => {
                window.dispatchEvent(new CustomEvent('open-modal', { detail: 'create-inventory' }));
                Swal.fire({
                    icon: 'error',
                    title: 'Validation Error',
                    html: '@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach',
                    confirmButtonColor: '#dc2626'
                });
            });
        </script>
    @endif

    <div class="p-6">
        <h2 class="text-lg font-semibold mb-4">Add Inventory Item</h2>
        <form method="POST" action="{{ route('admin.inventory.store') }}" id="createInventoryForm"
            onsubmit="handleCreateSubmit(event)"
            x-data="inventoryForm({
                name: '',
                category: '',
                quantity: '',
                reorder_level: '',
                unit: '',
                status: '',
                supplier: '',
                purchase_date: '',
                expiration_date: '',
                notes: ''
            })">
            @csrf
            @include('admin.inventory.form')
            <div class="mt-4 text-right">
                <button type="submit" class="bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700">Save</button>
            </div>
        </form>
    </div>
</x-modal>

{{-- EDIT MODAL --}}
<x-modal name="edit-inventory" maxWidth="2xl">
    <div class="p-6">
        <h2 class="text-lg font-semibold mb-4">Edit Inventory Item</h2>
        <form method="POST" id="editInventoryForm"
            x-data="inventoryForm()">
            @csrf
            @method('PUT')
            @include('admin.inventory.form')
            <div class="mt-4 text-right">
                <button type="button" 
                        @click="handleEditSubmit()" 
                        class="bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700">
                    Save Changes
                </button>
            </div>
        </form>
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
        @if(session('success'))
            Toast.fire({
                icon: 'success',
                title: '{{ session('success') }}'
            });
        @endif
    });

    // SweetAlert Functions
    function confirmDelete(id, name) {
        Swal.fire({
            text: `Do you want to delete "${name}"? This action cannot be undone!`,
            showCancelButton: true,
            confirmButtonColor: '#dc2626',
            cancelButtonColor: '#6b7280',
            confirmButtonText: 'Yes',
            cancelButtonText: 'Cancel'
        }).then((result) => {
            if (result.isConfirmed) {  
                document.getElementById(`delete-form-${id}`).submit();
            }
        });
    }

    function confirmArchive(id, name) {
        Swal.fire({
            text: `Do you want to archive "${name}"?`,
            showCancelButton: true,
            confirmButtonColor: '#3b82f6',
            cancelButtonColor: '#6b7280',
            confirmButtonText: 'Yes',
            cancelButtonText: 'Cancel'
        }).then((result) => {
            if (result.isConfirmed) {
                document.getElementById(`archive-form-${id}`).submit();
            }
        });
    }

    function handleCreateSubmit(event) {
        event.preventDefault();
        
        Swal.fire({
            text: "Are you sure you want to add this item?",
            showCancelButton: true,
            confirmButtonColor: '#3b82f6',
            cancelButtonColor: '#6b7280',
            confirmButtonText: 'Yes',
            cancelButtonText: 'Cancel'
        }).then((result) => {
            if (result.isConfirmed) {
                event.target.submit();
            }
        });
    }

    function openEditModal(item) {
        window.dispatchEvent(new CustomEvent('open-modal', { detail: 'edit-inventory' }));

        const form = document.getElementById('editInventoryForm');
        form.action = `/admin/inventory/${item.id}`;

        const formatDate = (dateStr) => {
            if (!dateStr) return '';
            const date = new Date(dateStr);
            const year = date.getFullYear();
            const month = String(date.getMonth() + 1).padStart(2, '0');
            const day = String(date.getDate()).padStart(2, '0');
            return `${year}-${month}-${day}`;
        };

        const alpine = Alpine.$data(form);

        alpine.form = {
            name: item.name ?? '',
            category: item.category ?? '',
            quantity: item.quantity ?? '',
            unit: item.unit ?? '',
            status: item.status ?? '',
            supplier: item.supplier ?? '',
            purchase_date: formatDate(item.purchase_date),
            expiration_date: formatDate(item.expiration_date),
            notes: item.notes ?? ''
        };

        alpine.originalForm = JSON.parse(JSON.stringify(alpine.form));
        alpine.errors = {};
    }

    window.addEventListener('modal-closed', function (e) {
        const formId = e.detail === 'edit-inventory' ? 'editInventoryForm' : 
                                 e.detail === 'create-inventory' ? 'createInventoryForm' : null;

        if (formId) {
            const form = document.getElementById(formId);
            const alpine = Alpine.$data(form);

            if (alpine) {
                alpine.resetForm();
                alpine.originalForm = JSON.parse(JSON.stringify(alpine.form));
                alpine.errors = {};
            }
        }
    });

    function inventoryForm() {
        return {
            form: {
                name: '',
                category: '',
                quantity: '',
                reorder_level: '',
                unit: '',
                status: '',
                supplier: '',
                purchase_date: '',
                expiration_date: '',
                notes: ''
            },
            originalForm: {},
            errors: {},
            resetForm() {
                this.form = {
                    name: '',
                    category: '',
                    quantity: '',
                    reorder_level: '',
                    unit: '',
                    status: '',
                    supplier: '',
                    purchase_date: '',
                    expiration_date: '',
                    notes: ''
                };
                this.errors = {};
            },
            handleCreateSubmit() {
                const formElement = document.getElementById('createInventoryForm');
                handleCreateSubmit(formElement);
            },
            handleEditSubmit() {
                // Check for changes
                if (JSON.stringify(this.form) === JSON.stringify(this.originalForm)) {
                    Toast.fire({
                        icon: 'warning',
                        title: 'No changes detected',
                    });
                    return;
                }

                // Show confirmation dialog
                Swal.fire({
                    text: 'Are you sure you want to save these changes?',
                    showCancelButton: true,
                    confirmButtonColor: '#3b82f6',
                    cancelButtonColor: '#6b7280',
                    confirmButtonText: 'Yes'
                }).then((result) => {
                    if (result.isConfirmed) {
                        const formElement = document.getElementById('editInventoryForm');
                        formElement.submit();
                    }
                });
            }
        }
    }
    
    let debounceTimeout;
    function filterInventory() {
        clearTimeout(debounceTimeout);
        debounceTimeout = setTimeout(() => {
            const search = document.getElementById('search-input')?.value.trim().toLowerCase() || "";
            const selectedCategories = Array.from(document.querySelectorAll('.category-checkbox:checked')).map(cb => cb.value.toLowerCase());
            const tbody = document.getElementById('inventory-table-body');
            const rows = tbody.querySelectorAll("tr");
            let hasResults = false;

            rows.forEach(row => {
                const name = row.children[0]?.textContent.toLowerCase() || "";
                const category = row.children[1]?.textContent.toLowerCase().trim() || "";
                const supplier = row.children[4]?.textContent.toLowerCase() || "";

                const matchesSearch =
                    name.includes(search) ||
                    category.includes(search);

                const matchesCategory =
                    selectedCategories.length === 0 || 
                    selectedCategories.includes(category);

                const shouldShow = matchesSearch && matchesCategory;
                row.style.display = shouldShow ? "" : "none";

                if (shouldShow) hasResults = true;
            });

            const noRow = document.getElementById('no-results');
            if (!hasResults && !noRow) {
                const tr = document.createElement('tr');
                tr.id = 'no-results';
                tr.innerHTML = `<td colspan="8" class="text-center p-4 text-sm text-gray-500">No matching items found.</td>`;
                tbody.appendChild(tr);
            } else if (hasResults && noRow) {
                noRow.remove();
            }
        }, 200);
    }

    function toggleDropdown(id) {
        document.querySelectorAll('.absolute.z-50').forEach(el => {
            if (el.id !== id) {
                el.classList.add('hidden');
            }
        });
        const dropdown = document.getElementById(id);
        dropdown.classList.toggle('hidden');
    }

    document.addEventListener('click', function (e) {
        const dropdowns = document.querySelectorAll('.relative');
        dropdowns.forEach(dropdown => {
            if (!dropdown.contains(e.target)) {
                const menu = dropdown.querySelector('.absolute.z-50');
                if (menu) menu.classList.add('hidden');
            }
        });
    });

    // export
    function updateExportLinks() {
        const basePdfUrl = "{{ route('admin.inventory.export.pdf') }}";
        const baseExcelUrl = "{{ route('admin.inventory.export.excel') }}";
        const baseCsvUrl = "{{ route('admin.inventory.export.csv') }}";
        
        const selectedCategories = Array.from(document.querySelectorAll('.category-checkbox:checked'))
            .map(cb => encodeURIComponent(cb.value));

        const query = selectedCategories.length > 0
            ? '?categories=' + selectedCategories.join(',')
            : '';

        document.getElementById('export-pdf-btn').href = basePdfUrl + query;
        document.getElementById('export-excel-btn').href = baseExcelUrl + query;
        document.getElementById('export-csv-btn').href = baseCsvUrl + query;
    }
    document.querySelectorAll('.category-checkbox').forEach(cb => {
        cb.addEventListener('change', updateExportLinks);
    });
    updateExportLinks(); 

    document.addEventListener('DOMContentLoaded', () => {
        const tbody = document.getElementById('inventory-table-body');
        const headers = document.querySelectorAll('th[data-sort-key]');
        
        // Define the custom order for status strings
        const statusOrder = ['working', 'under maintenance', 'damaged', 'not-equipment'];
        
        headers.forEach(header => {
            header.addEventListener('click', () => {
                const sortKey = header.dataset.sortKey;
                const rows = Array.from(tbody.querySelectorAll('tr'));
                const isAsc = header.classList.contains('asc');
                
                headers.forEach(h => h.classList.remove('asc', 'desc'));
                header.classList.add(isAsc ? 'desc' : 'asc');

                rows.sort((a, b) => {
                    let aValue, bValue;
                    
                    if (sortKey === 'quantity') {
                        // Extract numbers from the quantity string (e.g., "x5", "10 units")
                        aValue = parseInt(a.children[2].textContent.trim().replace(/[^0-9]/g, ''), 10) || 0;
                        bValue = parseInt(b.children[2].textContent.trim().replace(/[^0-9]/g, ''), 10) || 0;
                        // For quantity, we're sorting numerically
                        if (aValue < bValue) return isAsc ? -1 : 1;
                        if (aValue > bValue) return isAsc ? 1 : -1;
                        return 0;
                    }
                    
                    const getCellValue = (row, key) => {
                        let cell;
                        if (key === 'category') cell = row.children[1];
                        else if (key === 'status') cell = row.children[3];
                        else if (key === 'purchase-date') cell = row.children[4];
                        else if (key === 'expiration-date') cell = row.children[5];
                        else return '';
                        
                        return cell.dataset.sortValue || cell.textContent.trim().toLowerCase();
                    };

                    aValue = getCellValue(a, sortKey);
                    bValue = getCellValue(b, sortKey);
                    
                    if (sortKey === 'status') {
                        const aIndex = statusOrder.indexOf(aValue);
                        const bIndex = statusOrder.indexOf(bValue);
                        
                        if (aIndex < bIndex) return isAsc ? -1 : 1;
                        if (aIndex > bIndex) return isAsc ? 1 : -1;
                        return 0;
                    } 
                    
                    // Default sorting for other columns
                    if (aValue < bValue) return isAsc ? -1 : 1;
                    if (aValue > bValue) return isAsc ? 1 : -1;
                    return 0;
                });
                
                rows.forEach(row => tbody.appendChild(row));
            });
        });

        const lowStockItems = document.querySelectorAll('.bg-red-100.text-red-700');
        if (lowStockItems.length > 0) {
            const alertShown = localStorage.getItem('lowStockAlertShown');
            
            if (!alertShown) {
                setTimeout(() => {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Low Stock Alert',
                        text: `${lowStockItems.length} item(s) are running low on stock`,
                        toast: true,
                        position: 'top-end',
                        showConfirmButton: false,
                        timer: 5000,
                        timerProgressBar: true
                    });
                    localStorage.setItem('lowStockAlertShown', 'true');
                }, 1500);
            }
        }
        function handleLogout() {
            localStorage.removeItem('lowStockAlertShown');
        }
    });
</script>
@if(request()->get('moduleLocked'))
<script>
document.addEventListener("DOMContentLoaded", function () {

    const reportContainer = document.getElementById("inventory-container");
    const moduleKey = '{{ request()->get("moduleKey", "admin.inventory") }}'; // Get the actual module name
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