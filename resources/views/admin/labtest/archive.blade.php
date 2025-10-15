<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lab Test Archive Logs | Clinic</title>
</head>
<body>
@extends('layouts.admin')

@section('content')

<div class="p-6 bg-white shadow rounded-lg">
    {{-- Top bar: Title --}}
    <div class="flex items-center justify-between mb-6">
        <h2 class="text-xl font-semibold">Archived Lab Tests</h2>
    </div>

    {{-- Filters/Search --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-4">
        <div class="flex flex-col sm:flex-row sm:items-center gap-3 w-full">
            {{-- Search --}}
            <input
                type="text"
                id="archived-labtest-search-input"
                placeholder="Search archived test..."
                oninput="filterArchivedLabTests()"
                class="w-full sm:w-60 px-3 py-2 text-sm border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
            >

            {{-- Month Filter --}}
            <select
                id="archived-month-filter"
                onchange="filterArchivedLabTests()"
                class="w-full sm:w-40 px-3 py-2 text-sm text-gray-700 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
            >
                <option value="">Months</option>
                @foreach(range(1, 12) as $m)
                    <option value="{{ $m }}">{{ \Carbon\Carbon::create()->month($m)->format('F') }}</option>
                @endforeach
            </select>
        </div>
    </div>

    <!-- Archived Lab Tests Table -->
    <div class="overflow-x-auto">
        <table class="min-w-full text-sm border border-gray-200 shadow-sm rounded-lg overflow-hidden">
            <thead class="bg-gray-50 text-gray-700">
                <tr>
                    <th class="px-4 py-2 text-left border-b">Test Code</th>
                    <th class="px-4 py-2 text-left border-b">Student Name</th>

                    <th class="px-4 py-2 text-left border-b cursor-pointer group" data-sort-index="2" data-sortable>
                        Status
                        <i class="fas fa-sort text-xs text-gray-400 group-hover:text-gray-600 ml-1"></i>
                    </th>

                    <th class="px-4 py-2 text-left border-b cursor-pointer group" data-sort-index="3" data-sortable>
                        Date
                        <i class="fas fa-sort text-xs text-gray-400 group-hover:text-gray-600 ml-1"></i>
                    </th>

                    <th class="px-4 py-2 text-left border-b cursor-pointer group" data-sort-index="4" data-sortable>
                        Archived Date
                        <i class="fas fa-sort text-xs text-gray-400 group-hover:text-gray-600 ml-1"></i>
                    </th>

                    <th class="px-4 py-2 text-center border-b">Actions</th>
                </tr>
            </thead>
            <tbody id="archived-labtest-table-body" class="bg-white">
                @forelse($archivedLabTests as $test)
                    <tr class="hover:bg-gray-50">
                        <td class="px-4 py-2 border-b">{{ $test->test_code }}</td>
                        <td class="px-4 py-2 border-b text-blue-600 font-semibold uppercase">
                            {{ $test->student_name }}
                        </td>
                         <td class="px-4 py-2 border-b">
                            <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium
                                {{-- Use a nested ternary operator to apply a color class based on the status --}}
                                {{ $test->status == 'completed' ? 'bg-green-100 text-green-800' : ($test->status == 'in-progress' ? 'bg-blue-100 text-blue-800' : 'bg-yellow-100 text-yellow-800') }}">
                                {{ ucfirst($test->status) }}
                            </span>
                        </td>
                        <td class="px-4 py-2 border-b" data-date="{{ $test->created_at->format('Y-m-d') }}">
                            {{ $test->created_at->format('M j, Y - g:i A') }}
                        </td>
                        <td class="px-4 py-2 border-b text-gray-500">
                            {{ $test->updated_at->format('M j, Y - g:i A') }}
                        </td>
                        <td class="px-4 py-2 border-b text-center space-x-3 text-gray-700">
                            <div class="flex justify-center space-x-2">
                                
                                <button
                                    type="button"
                                    class="text-blue-600 hover:text-blue-800 transition"
                                    onclick="loadLabTest('{{ $test->test_code }}')"
                                    title="View"
                                >
                                    <i class="fas fa-eye"></i>
                                </button>
                                {{-- Restore Button --}}
                                <button
                                    type="button"
                                    class="text-green-600 hover:text-green-800 transition"
                                    onclick="confirmRestoreLabTest('{{ $test->test_code }}')"
                                    title="Restore"
                                >
                                    <i class="fas fa-undo"></i>
                                </button>
                                <form
                                    id="restore-form-{{ $test->test_code }}"
                                    action="{{ route('admin.labtests.restore', $test->test_code) }}"
                                    method="POST"
                                    class="hidden"
                                >
                                    @csrf
                                    @method('PUT')
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr id="no-archived-results">
                        <td colspan="5" class="text-center px-4 py-4 text-gray-500">
                            No archived lab tests found.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

{{-- Lab Result Modal --}}
<div id="resultModal" class="fixed inset-0 bg-black bg-opacity-50 z-50 hidden flex items-center justify-center">
    <div class="bg-white rounded-lg w-11/12 md:w-3/4 p-6 shadow-lg relative">
        <!-- Close Button -->
        <button onclick="closeResultModal()" class="absolute top-3 right-4 text-2xl font-bold text-gray-600 hover:text-black">&times;</button>

        <!-- Header -->
        <h3 class="text-center text-xl font-semibold text-cyan-600 mb-4 border-b pb-2">Laboratory Result</h3>

        <!-- Student Info -->
        <div class="mb-4 grid grid-cols-1 sm:grid-cols-2 gap-x-6 gap-y-2 text-sm">
            <p><strong>Test Code:</strong> <span id="modalTestCode" class="text-gray-800"></span></p>
            <p><strong>Student Name:</strong> <span id="modalStudentName" class="text-gray-800"></span></p>
            <p><strong>Sex:</strong> <span id="modalSex" class="text-gray-800"></span></p>
            <p><strong>Age:</strong> <span id="modalAge" class="text-gray-800"></span></p>
            <p><strong>Blood Type:</strong> <span id="modalBloodType" class="text-gray-800"></span></p>
        </div>

        <!-- Flex Layout: Tables + Image -->
        <div class="flex flex-col md:flex-row gap-6">
            <!-- Left: Tables -->
            <div class="md:w-2/3">

                <!-- Hematology Section -->
                <h4 class="text-lg font-bold mb-2 text-gray-700">Hematology</h4>
                <table class="w-full border text-sm mb-4">
                    <thead>
                        <tr class="bg-cyan-500 text-white">
                            <th class="py-2 px-3">Test</th>
                            <th class="py-2 px-3">Result</th>
                            <th class="py-2 px-3">Normal Values</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr><td class="border px-3 py-1">Hemoglobin</td><td id="modalHemoglobin" class="border px-3 py-1"></td><td class="border px-3 py-1">M: 140–180 / F: 120–160 g/L</td></tr>
                        <tr><td class="border px-3 py-1">Hematocrit</td><td id="modalHematocrit" class="border px-3 py-1"></td><td class="border px-3 py-1">M: 0.40–0.54 / F: 0.37–0.47</td></tr>
                        <tr><td class="border px-3 py-1">RBC</td><td id="modalRBC" class="border px-3 py-1"></td><td class="border px-3 py-1">M: 4.5–5.0 / F: 4.0–4.5 ×10¹²/L</td></tr>
                        <tr><td class="border px-3 py-1">WBC</td><td id="modalWBC" class="border px-3 py-1"></td><td class="border px-3 py-1">4.0–10 ×10⁹/L</td></tr>
                        <tr><td class="border px-3 py-1">Platelet Count</td><td id="modalPlatelet" class="border px-3 py-1"></td><td class="border px-3 py-1">150–450 ×10⁹/L</td></tr>
                        <tr><td class="border px-3 py-1">Neutrophils</td><td id="modalNeutrophils" class="border px-3 py-1"></td><td class="border px-3 py-1">50–70%</td></tr>
                        <tr><td class="border px-3 py-1">Lymphocytes</td><td id="modalLymphocytes" class="border px-3 py-1"></td><td class="border px-3 py-1">20–40%</td></tr>
                        <tr><td class="border px-3 py-1">Monocytes</td><td id="modalMonocytes" class="border px-3 py-1"></td><td class="border px-3 py-1">2–6%</td></tr>
                        <tr><td class="border px-3 py-1">Eosinophils</td><td id="modalEosinophils" class="border px-3 py-1"></td><td class="border px-3 py-1">1–4%</td></tr>
                        <tr><td class="border px-3 py-1">Basophils</td><td id="modalBasophils" class="border px-3 py-1"></td><td class="border px-3 py-1">0–0.5%</td></tr>
                    </tbody>
                </table>

                <!-- Urinalysis Section -->
                <h4 class="text-lg font-bold mb-2 text-gray-700">Urinalysis</h4>
                <table class="w-full border text-sm">
                    <thead>
                        <tr class="bg-cyan-500 text-white">
                            <th class="py-2 px-3">Test</th>
                            <th class="py-2 px-3">Result</th>
                            <th class="py-2 px-3">Normal Values</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr><td class="border px-3 py-1">Color</td><td id="modalColor" class="border px-3 py-1"></td><td class="border px-3 py-1">Yellow</td></tr>
                        <tr><td class="border px-3 py-1">Transparency</td><td id="modalTransparency" class="border px-3 py-1"></td><td class="border px-3 py-1">Clear</td></tr>
                        <tr><td class="border px-3 py-1">Protein</td><td id="modalProtein" class="border px-3 py-1"></td><td class="border px-3 py-1">Negative</td></tr>
                        <tr><td class="border px-3 py-1">Specific Gravity</td><td id="modalSpecificGravity" class="border px-3 py-1"></td><td class="border px-3 py-1">1.005–1.030</td></tr>
                        <tr><td class="border px-3 py-1">Glucose</td><td id="modalGlucose" class="border px-3 py-1"></td><td class="border px-3 py-1">Negative</td></tr>
                    </tbody>
                </table>

            </div>

            <!-- Right: X-ray Image -->
            <div class="md:w-1/3">
                <h4 class="text-lg font-bold mb-2 text-gray-700">X-Ray Image</h4>
                <div id="modalXrayImageContainer" class="border rounded p-3 bg-gray-50 flex items-center justify-center">
                    <img id="modalXrayImage" src="" alt="X-Ray Image" class="max-h-96 object-contain">
                </div>

                <a
                    id="modalExportLink"
                    data-route-template="{{ route('admin.labtests.export', ['test' => 'TEST_CODE']) }}"
                    target="_blank"
                    class="inline-flex items-center px-3 py-1 bg-red-500 hover:bg-red-600 text-white text-sm rounded"
                >
                    <i class="fas fa-file-pdf mr-2"></i> Export PDF
                </a>

            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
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

    // Original loadLabTest function remains unchanged
    function loadLabTest(code) {
        fetch(`/admin/labtests/${code}`)
            .then(res => res.json())
            .then(data => {
                document.getElementById('modalStudentName').textContent = toTitleCase(data.student_name);
                document.getElementById('modalTestCode').textContent = data.test_code;
                document.getElementById('modalBloodType').textContent = data.blood_type;
                document.getElementById('modalSex').textContent = data.sex;
                document.getElementById('modalAge').textContent = data.age;
                document.getElementById('modalHemoglobin').textContent = data.hemoglobin;
                document.getElementById('modalHematocrit').textContent = data.hematocrit;
                document.getElementById('modalNeutrophils').textContent = data.neutrophils;
                document.getElementById('modalLymphocytes').textContent = data.lymphocytes;
                document.getElementById('modalRBC').textContent = data.rbc;
                document.getElementById('modalWBC').textContent = data.wbc;
                document.getElementById('modalPlatelet').textContent = data.platelet;
                document.getElementById('modalMonocytes').textContent = data.monocytes;
                document.getElementById('modalEosinophils').textContent = data.eosinophils;
                document.getElementById('modalBasophils').textContent = data.basophils;
                document.getElementById('modalColor').textContent = data.color;
                document.getElementById('modalTransparency').textContent = data.transparency;
                document.getElementById('modalProtein').textContent = data.protein;
                document.getElementById('modalSpecificGravity').textContent = data.specific_gravity;
                document.getElementById('modalGlucose').textContent = data.glucose;
                document.getElementById('modalXrayImage').src = data.xray_image_url || '';

                const exportLink = document.getElementById('modalExportLink');
                const routeTemplate = exportLink.getAttribute('data-route-template');
                exportLink.href = routeTemplate.replace('TEST_CODE', data.test_code);

                document.getElementById('resultModal').classList.remove('hidden');
            }).catch(error => {
                console.error('There was an error fetching the lab test:', error);
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'Failed to load lab test data',
                    confirmButtonColor: '#ef4444'
                });
            });
    }

    function toTitleCase(str) {
        return str.replace(/\w\S*/g, txt =>
            txt.charAt(0).toUpperCase() + txt.substr(1).toLowerCase()
        );
    }

    function closeResultModal() {
        document.getElementById('resultModal').classList.add('hidden');
    }

    let archivedLabTestDebounce;

    function filterArchivedLabTests() {
        clearTimeout(archivedLabTestDebounce);
        archivedLabTestDebounce = setTimeout(() => {
            const search = document.getElementById('archived-labtest-search-input').value.trim().toLowerCase();
            const selectedMonth = document.getElementById('archived-month-filter').value;
            const tbody = document.getElementById('archived-labtest-table-body');
            const rows = tbody.querySelectorAll("tr");
            let hasResults = false;

            // Find the "no results" row if it exists
            const noRow = document.getElementById('no-archived-results');

            rows.forEach(row => {
                // Skip the "no results" row from the filter logic
                if (row.id === 'no-archived-results') return;

                const testCode = row.children[0]?.textContent.toLowerCase() || "";
                const studentName = row.children[1]?.textContent.toLowerCase() || "";
                const dateCell = row.children[2];
                const rawDate = dateCell?.getAttribute('data-date');
                const date = rawDate ? new Date(rawDate) : null;
                const rowMonth = date ? date.getMonth() + 1 : null;

                const matchesSearch =
                    testCode.includes(search) ||
                    studentName.includes(search);

                const matchesMonth = !selectedMonth || rowMonth == selectedMonth;

                const shouldShow = matchesSearch && matchesMonth;
                row.style.display = shouldShow ? "" : "none";

                if (shouldShow) {
                    hasResults = true;
                }
            });

            // Improved logic to show/hide the "no results" row
            if (!hasResults && !noRow) {
                // Only create and append the row if no results and it doesn't already exist
                const tr = document.createElement('tr');
                // Note: colspan is now 5
                tr.id = 'no-archived-results'; // Ensure the new row has the ID
                tr.innerHTML = `<td colspan="5" class="text-center px-4 py-4 text-gray-500">No matching archived lab tests found.</td>`;
                tbody.appendChild(tr);
            } else if (hasResults && noRow) {
                // Only remove the row if there are results and it exists
                noRow.remove();
            }
        }, 200);
    }

    document.querySelector('thead').addEventListener('click', (e) => {
    const target = e.target.closest('th[data-sortable]');
    if (!target) return;

    const table = target.closest('table');
    const tbody = table.querySelector('tbody');
    const columnIndex = parseInt(target.dataset.sortIndex);
    const rows = Array.from(tbody.querySelectorAll('tr:not(#no-archived-results)'));
    const ascending = !target.classList.contains('ascending');

    // Reset all sort classes
    document.querySelectorAll('th[data-sortable]').forEach(th => {
        th.classList.remove('ascending', 'descending');
    });

    target.classList.add(ascending ? 'ascending' : 'descending');

    rows.sort((a, b) => {
        const aCell = a.children[columnIndex];
        const bCell = b.children[columnIndex];

        let aText = aCell.innerText.trim().toLowerCase();
        let bText = bCell.innerText.trim().toLowerCase();

        // Special handling for Status column
        if (aText.includes('completed') || aText.includes('in-progress') || aText.includes('pending')) {
            // Custom status order
            const order = { 'completed': 1, 'in-progress': 2, 'pending': 3 };
            return ascending ? order[aText] - order[bText] : order[bText] - order[aText];
        }

        // If both cells look like dates, compare as dates
        const aDate = Date.parse(aText);
        const bDate = Date.parse(bText);
        if (!isNaN(aDate) && !isNaN(bDate)) {
            return ascending ? aDate - bDate : bDate - aDate;
        }

        // Fallback: normal string compare
        return ascending ? aText.localeCompare(bText) : bText.localeCompare(aText);
    });

    rows.forEach(row => tbody.appendChild(row));

    // Reset icons
    document.querySelectorAll('th[data-sortable] i').forEach(icon => {
        icon.className = 'fas fa-sort text-xs text-gray-400 group-hover:text-gray-600 ml-1';
    });
    target.querySelector('i').className = ascending
        ? 'fas fa-sort-up text-xs text-gray-600 ml-1'
        : 'fas fa-sort-down text-xs text-gray-600 ml-1';
});


    function confirmRestoreLabTest(testCode) {
        Swal.fire({
            text: "Are you sure you want to restore this lab test?",
            showCancelButton: true,
            confirmButtonColor: '#22c55e',
            cancelButtonColor: '#6b7280',
            confirmButtonText: 'Yes'
        }).then((result) => {
            if (result.isConfirmed) {
                document.getElementById(`restore-form-${testCode}`).submit();
            }
        });
    }

    @if (session('success'))
        Toast.fire({
            icon: 'success',
            title: '{{ session('success') }}'
        });
    @endif
</script>
@endsection

</body>
</html>