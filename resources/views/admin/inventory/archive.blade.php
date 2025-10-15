<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inventory Archive Logs | Clinic</title>
</head>
<body>
    @extends('layouts.admin')

@section('content')
<div class="p-6 bg-white shadow rounded-lg">
    <div class="flex items-center justify-between mb-6">
        <h2 class="text-xl font-bold">Archived Inventory</h2>
        {{-- The create button is removed as requested --}}
    </div>

    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-4">
        {{-- Search + Category Filters --}}
        <div class="flex flex-col sm:flex-row sm:items-center gap-3 w-full sm:w-auto">
            <input 
                type="text" 
                id="search-input" 
                placeholder="Search by name..."
                class="w-full sm:w-60 px-3 py-2 text-sm border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
                oninput="filterArchivedInventory()"
            >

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
                            <input type="checkbox" class="category-checkbox" value="{{ $category }}" onchange="filterArchivedInventory()">
                            <span>{{ $category }}</span>
                        </label>
                    @endforeach
                </div>
            </div>
        </div>
        {{-- Export Buttons for Archives --}}
        <div class="flex flex-wrap gap-2">

            <a id="export-csv-btn"
            href="{{ route('admin.inventory.archives.export.csv') }}"
            onclick="handleExport(event, 'CSV')"
            class="bg-blue-600 text-white px-3 py-2 rounded hover:bg-blue-700 transition">
            <i class="fas fa-file-csv"></i>
            </a>

            <a id="export-excel-btn"
            href="{{ route('admin.inventory.archives.export.excel') }}"
            onclick="handleExport(event, 'Excel')"
            class="bg-green-600 text-white px-3 py-2 rounded hover:bg-green-700 transition">
            <i class="fas fa-file-excel"></i>
            </a>

            <a id="export-pdf-btn"
            href="{{ route('admin.inventory.archives.export.pdf') }}"
            onclick="handleExport(event, 'PDF')"
            class="bg-red-600 text-white px-3 py-2 rounded hover:bg-red-700 transition">
            <i class="fas fa-file-pdf"></i>
            </a>
        </div>
    </div>
    
    <div class="overflow-x-auto">
        @if($archivedInventories->count())
            <table class="min-w-full text-sm border border-gray-200 shadow-sm rounded-lg overflow-hidden">
                <thead class="bg-gray-50 text-gray-700">
                    <tr>
                        <th class="px-4 py-2 text-left border-b">Name</th>
                        <th class="px-4 py-2 text-left border-b cursor-pointer group" data-sort-index="1">
                            Category
                            <i class="fas fa-sort text-xs text-gray-400 group-hover:text-gray-600 ml-1"></i>
                        </th>
                        <th class="px-4 py-2 text-left border-b">Quantity</th>
                        @if($archivedInventories->contains(fn($item) => $item->category === 'Equipment'))
                            <th class="px-4 py-2 text-left border-b">Status</th>
                        @endif
                        <th class="px-4 py-2 text-left border-b cursor-pointer group" data-sort-index="4">
                            Purchase Date
                            <i class="fas fa-sort text-xs text-gray-400 group-hover:text-gray-600 ml-1"></i>
                        </th>
                        <th class="px-4 py-2 text-left border-b cursor-pointer group" data-sort-index="5">
                            Expiration Date
                            <i class="fas fa-sort text-xs text-gray-400 group-hover:text-gray-600 ml-1"></i>
                        </th>
                        <th class="px-4 py-2 text-left border-b cursor-pointer group" data-sort-index="5">
                            Archives Date
                            <i class="fas fa-sort text-xs text-gray-400 group-hover:text-gray-600 ml-1"></i>
                        </th>
                        <th class="px-4 py-2 text-left border-b">Actions</th>
                    </tr>
                </thead>
                <tbody id="archived-inventory-table-body" class="bg-white">
                    @foreach($archivedInventories as $item)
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

                            <td class="px-4 py-2 border-b">
                                @if($item->category === 'Equipment')
                                    x{{ $item->quantity }}
                                @else
                                    {{ $item->quantity }} {{ $item->unit }}
                                @endif
                            </td>

                            @if($archivedInventories->contains(fn($i) => $i->category === 'Equipment'))
                                @if($item->category === 'Equipment')
                                    <td class="px-4 py-2 border-b">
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
                                    <td class="px-4 py-2 border-b text-gray-400 italic">Not Equipment</td>
                                @endif
                            @endif

                            <td class="px-4 py-2 border-b">
                                {{ \Carbon\Carbon::parse($item->purchase_date)->format('M j, Y') }}
                            </td>

                            <td class="px-4 py-2 border-b">
                                {{ $item->expiration_date ? \Carbon\Carbon::parse($item->expiration_date)->format('M j, Y') : 'N/A' }}
                            </td>
                            <td class="px-4 py-2 border-b text-sm text-gray-500">{{ $item->updated_at->format('M j, Y') }}</td>
                            <td class="px-4 py-2 border-b text-sm text-gray-700">
                                {{-- Restore Button --}}
                                <form action="{{ route('admin.inventory.restore', $item->id) }}" method="POST" class="inline" id="restore-form-{{ $item->id }}">
                                    @csrf 
                                    @method('PATCH')
                                    <button 
                                        type="button"
                                        onclick="confirmRestore({{ $item->id }}, '{{ $item->name }}')"
                                        class="text-green-600 hover:text-green-800 transition"
                                        title="Restore"
                                    >
                                        <i class="fas fa-undo"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @else
            <p class="text-gray-500 text-center py-4">No archived inventory items found.</p>
        @endif
    </div>
</div>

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

    function confirmRestore(id, name) {
        Swal.fire({
            text: `Do you want to restore "${name}"?`,
            showCancelButton: true,
            confirmButtonColor: '#10b981', // green-600
            cancelButtonColor: '#6b7280',
            confirmButtonText: 'Yes',
            cancelButtonText: 'Cancel'
        }).then((result) => {
            if (result.isConfirmed) { 
                document.getElementById(`restore-form-${id}`).submit();
            }
        });
    }

    let debounceTimeout;

    function filterArchivedInventory() {
        clearTimeout(debounceTimeout);
        debounceTimeout = setTimeout(() => {
            const search = document.getElementById('search-input')?.value.trim().toLowerCase() || "";
            const selectedCategories = Array.from(document.querySelectorAll('.category-checkbox:checked')).map(cb => cb.value.toLowerCase());
            const tbody = document.getElementById('archived-inventory-table-body');
            const rows = tbody.querySelectorAll("tr");
            let hasResults = false;

            rows.forEach(row => {
                const name = row.children[0]?.textContent.toLowerCase() || "";
                const category = row.children[1]?.textContent.toLowerCase().trim() || "";
                const matchesSearch = name.includes(search) || category.includes(search);
                const matchesCategory = selectedCategories.length === 0 || selectedCategories.includes(category);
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
        const basePdfUrl = "{{ route('admin.inventory.archives.export.pdf') }}";
        const baseExcelUrl = "{{ route('admin.inventory.archives.export.excel') }}";
        const baseCsvUrl = "{{ route('admin.inventory.archives.export.csv') }}";
        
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

    // Sorting
    document.addEventListener('DOMContentLoaded', () => {
        const tbody = document.getElementById('archived-inventory-table-body');
        const headers = document.querySelectorAll('th[data-sort-index]');
        
        headers.forEach(header => {
            header.addEventListener('click', () => {
                const index = parseInt(header.dataset.sortIndex);
                const rows = Array.from(tbody.querySelectorAll('tr'));
                const isAsc = header.classList.contains('asc');
                
                headers.forEach(h => h.classList.remove('asc', 'desc'));
                header.classList.add(isAsc ? 'desc' : 'asc');
                
                rows.sort((a, b) => {
                    const aText = a.children[index]?.textContent.trim();
                    const bText = b.children[index]?.textContent.trim();
                    
                    const aValue = Date.parse(aText) || aText.toLowerCase();
                    const bValue = Date.parse(bText) || bText.toLowerCase();
                    
                    if (aValue < bValue) return isAsc ? 1 : -1;
                    if (aValue > bValue) return isAsc ? -1 : 1;
                    return 0;
                });
                rows.forEach(row => tbody.appendChild(row));
            });
        });
    });
</script>
@endsection
</body>
</html>