<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lab Test | Clinic</title>
</head>
<body>
@extends('layouts.admin')

@section('content')
<div id="labtest-container" class="{{ request()->get('moduleLocked') ? 'blur-sm pointer-events-none' : '' }}"> 
    <div class="p-6 bg-white shadow rounded-lg">
        {{-- Top bar: Title + New Lab Test Button --}}
        <div class="flex items-center justify-between mb-6">
            <h2 class="text-xl font-semibold">Lab Tests</h2>
            <button 
                onclick="window.dispatchEvent(new CustomEvent('open-modal', { detail: 'create-labtest' }))"
                class="bg-blue-600 hover:bg-blue-700 text-white text-sm px-4 py-2 rounded-lg shadow-sm transition">
                + New Lab Test
            </button>
        </div>

        {{-- Filters/Search --}}
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-4">
            <div class="flex flex-col sm:flex-row sm:items-center gap-3 w-full">
                {{-- Search --}}
                <input 
                    type="text" 
                    id="labtest-search-input" 
                    placeholder="Search test..." 
                    oninput="filterLabTests()"
                    class="w-full sm:w-60 px-3 py-2 text-sm border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
                >

                {{-- Month Filter --}}
                <select 
                    id="month-filter" 
                    onchange="filterLabTests()" 
                    class="w-full sm:w-40 px-3 py-2 text-sm text-gray-700 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
                >
                    <option value="">Months</option>
                    @foreach(range(1, 12) as $m)
                        <option value="{{ $m }}">{{ \Carbon\Carbon::create()->month($m)->format('F') }}</option>
                    @endforeach
                </select>

                <select 
                    id="status-filter"
                    onchange="filterLabTests()"
                    class="w-full sm:w-40 px-3 py-2 text-sm text-gray-700 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
                >
                    <option value="">All Status</option>
                    <option value="pending">Pending</option>
                    <option value="in-progress">In-Progress</option>
                    <option value="completed">Completed</option>
                </select>
            </div>
        </div>

        <!-- Lab Tests Table -->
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

                        <th class="px-4 py-2 text-left border-b text-center">Actions</th>
                    </tr>
                </thead>
                <tbody id="labtest-table-body" class="bg-white">
                    @forelse($labTests as $test)
                        <tr class="hover:bg-gray-50">
                            <td class="px-4 py-2 border-b">{{ $test->test_code }}</td>
                            <td class="px-4 py-2 border-b text-blue-600 font-semibold uppercase">
                                {{ $test->student_name }}
                            </td>
                            <td class="px-4 py-2 border-b status-cell">
                                <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium
                                    {{-- Use a nested ternary operator to apply a color class based on the status --}}
                                    {{ $test->status == 'completed' ? 'bg-green-100 text-green-800' : ($test->status == 'in-progress' ? 'bg-blue-100 text-blue-800' : 'bg-yellow-100 text-yellow-800') }}">
                                    {{ ucfirst($test->status) }}
                                </span>
                            </td>
                            <td class="px-4 py-2 border-b" data-date="{{ $test->created_at->format('Y-m-d') }}">
                                {{ $test->created_at->format('M j, Y - g:i A') }}
                            </td>

                            <td class="px-4 py-2 border-b text-center space-x-3 text-gray-700">
                                <!-- View Button -->
                                <button
                                    type="button"
                                    class="text-green-600 hover:text-green-800 transition"
                                    onclick="confirmAndLoadLabTest('{{ $test->test_code }}')"
                                    title="View"
                                >
                                    <i class="fas fa-eye"></i>
                                </button>

                                <!-- Edit Button -->
                                <button
                                    type="button"
                                    class="text-blue-600 hover:text-blue-800 transition"
                                    onclick="confirmAndEditLabTest('{{ $test->test_code }}')"
                                    title="Edit"
                                >
                                    <i class="fas fa-edit"></i>
                                </button>

                                <!-- Archive Button -->
                                <button
                                    type="button"
                                    class="text-yellow-600 hover:text-yellow-800 transition"
                                    onclick="confirmArchiveLabTest('{{ $test->test_code }}')"
                                    title="Archive"
                                >
                                    <i class="fas fa-archive"></i>
                                </button>

                                <!-- Delete Button
                                <button
                                    type="button"
                                    class="text-red-600 hover:text-red-800 transition"
                                    onclick="confirmDeleteLabTest('{{ $test->test_code }}')"
                                    title="Delete"
                                >
                                    <i class="fas fa-trash-alt"></i>
                                </button> -->

                                <!-- Hidden forms for archive and delete -->
                                <form 
                                    id="archive-form-{{ $test->test_code }}"
                                    action="{{ route('admin.labtests.archive', ['labTest' => $test->test_code]) }}"
                                    method="POST"
                                    class="hidden"
                                >
                                    @csrf
                                    @method('PATCH')
                                </form>

                                <form 
                                    id="delete-form-{{ $test->test_code }}"
                                    action="{{ route('admin.labtests.destroy', ['labTest' => $test->test_code]) }}"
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
                            <td colspan="4" class="text-center px-4 py-4 text-gray-500">
                                No lab tests found.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>    

<x-modal name="create-labtest" maxWidth="2xl" class="!max-w-screen-xl">
    <div class="px-4 py-4 bg-white text-gray-800">
        <h2 class="text-3xl font-semibold mb-2 border-b pb-4 flex justify-center items-center gap-2">
            NEW LAB TEST
        </h2>
        <form method="POST" action="{{ route('admin.labtests.store') }}" enctype="multipart/form-data" id="create-labtest-form">
            @csrf

            @include('admin.labtest._form', ['labTest' => null])

            <div class="text-right">
                <button type="button" onclick="confirmSaveLabTest()" class="bg-blue-600 hover:bg-blue-700 text-white px-3 py-2.5 rounded">
                Save
                </button>
            </div>
        </form>
    </div>
</x-modal>

<x-modal name="edit-labtest" maxWidth="2xl">
    <div class="px-4 py-4 bg-white text-gray-800">
        <h2 class="text-3xl font-semibold mb-2 border-b pb-4 text-center">EDIT LAB TEST</h2>

        <form id="edit-labtest-form" method="POST" enctype="multipart/form-data">
            @csrf
            @method('PUT')

            @include('admin.labtest._form')

            <div class="text-right mt-4">
                <button type="button" onclick="confirmUpdateLabTest()" class="bg-blue-600 hover:bg-blue-700 text-white px-3 py-2.5 rounded">
                Update
                </button>
            </div>
        </form>
    </div>
</x-modal>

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

<script>
    document.querySelectorAll('th[data-sort-index]').forEach(header => {
        header.addEventListener('click', () => {
            const table = header.closest('table');
            const tbody = table.querySelector('tbody');
            const columnIndex = parseInt(header.dataset.sortIndex);
            const rows = Array.from(tbody.querySelectorAll('tr'));
            const ascending = !header.classList.contains('ascending');

            // Reset sort classes and icons
            document.querySelectorAll('th[data-sort-index]').forEach(th => {
                th.classList.remove('ascending', 'descending');
                th.querySelector('i').className = 'fas fa-sort text-xs text-gray-400 group-hover:text-gray-600 ml-1';
            });

            header.classList.add(ascending ? 'ascending' : 'descending');

            rows.sort((a, b) => {
                const aCell = a.children[columnIndex];
                const bCell = b.children[columnIndex];
                let aText = aCell.innerText.trim().toLowerCase();
                let bText = bCell.innerText.trim().toLowerCase();

                // Status column custom order
                const statusOrder = { 'completed': 1, 'in-progress': 2, 'pending': 3 };
                if (statusOrder[aText] && statusOrder[bText]) {
                    return ascending ? statusOrder[aText] - statusOrder[bText] : statusOrder[bText] - statusOrder[aText];
                }

                // Date column using data-date attribute
                if (aCell.dataset.date && bCell.dataset.date) {
                    const aDate = Date.parse(aCell.dataset.date);
                    const bDate = Date.parse(bCell.dataset.date);
                    return ascending ? aDate - bDate : bDate - aDate;
                }

                // Fallback: normal text sorting
                return ascending ? aText.localeCompare(bText) : bText.localeCompare(aText);
            });

            rows.forEach(row => tbody.appendChild(row));

            // Update sort icon
            header.querySelector('i').className =
                ascending
                    ? 'fas fa-sort-up text-xs text-gray-600 ml-1'
                    : 'fas fa-sort-down text-xs text-gray-600 ml-1';
        });
    });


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
        const modalExportLink = document.getElementById('modalExportLink');
        const modal = document.getElementById('resultModal');
        const modalContent = modal.querySelector('.bg-white');

        // Export link handler
        modalExportLink.addEventListener('click', (event) => {
            event.preventDefault(); 
            const url = modalExportLink.href;
            if (url && url !== '#') {
                window.open(url, '_blank');
            }
        });

        // Modal close on outside click
        modal.addEventListener('click', (e) => {
            if (!modalContent.contains(e.target)) {
                closeResultModal();
            }
        });

        // Success message
        @if(session('success'))
            Toast.fire({
                icon: 'success',
                title: '{{ session('success') }}'
            });
        @endif
    });

    const PASSWORD = "clinic123";

    // View Lab Test with SweetAlert
    function confirmAndLoadLabTest(testCode) {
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
                if (password !== PASSWORD) {
                    Swal.showValidationMessage('Incorrect password!');
                    return false;
                }
                return true;
            }
        }).then((result) => {
            if (result.isConfirmed) {
                loadLabTest(testCode);
                Toast.fire({
                    icon: 'success',
                    title: 'Access Granted'
                });
            }
        });
    }

    // Edit Lab Test with SweetAlert
    function confirmAndEditLabTest(testCode) {
        Swal.fire({
            title: 'Enter Password',
            input: 'password',
            inputPlaceholder: '••••••••',
            showCancelButton: true,
            confirmButtonText: 'Edit',
            cancelButtonText: 'Cancel',
            confirmButtonColor: '#3b82f6', // blue
            cancelButtonColor: '#9ca3af',  // gray
            allowOutsideClick: false,
            inputAttributes: {
                autocomplete: 'off',
                style: 'text-align:center;'
            },
            customClass: {
                popup: 'swal2-rounded'
            },
            inputValidator: (value) => {
                if (!value) return 'Please enter a password!';
            },
            preConfirm: (password) => {
                if (password !== PASSWORD) {
                    Swal.showValidationMessage('Incorrect password!');
                    return false;
                }
                return true;
            }
        }).then((result) => {
            if (result.isConfirmed) {
                openEditModal(testCode);
                Toast.fire({
                    icon: 'success',
                    title: 'Access Granted'
                });
            }
        });
    }


    // Archive Lab Test with SweetAlert
    function confirmArchiveLabTest(testCode) {
        Swal.fire({
            text: "Are you sure you want to archive this lab test?",
            showCancelButton: true,
            confirmButtonColor: '#3b82f6',
            cancelButtonColor: '#6b7280',
            confirmButtonText: 'Yes'
        }).then((result) => {
            if (result.isConfirmed) {
                document.getElementById(`archive-form-${testCode}`).submit();
            }
        });
    }

    // Delete Lab Test with SweetAlert
    function confirmDeleteLabTest(testCode) {
        Swal.fire({
            text: "Are you syre you want to delete this lab test?",
            showCancelButton: true,
            confirmButtonColor: '#ef4444',
            cancelButtonColor: '#6b7280',
            confirmButtonText: 'Yes'
        }).then((result) => {
            if (result.isConfirmed) {
                document.getElementById(`delete-form-${testCode}`).submit();
            }
        });
    }

    // Save New Lab Test with SweetAlert
    function confirmSaveLabTest() {
        const form = document.getElementById('create-labtest-form');
        
        // Check HTML5 form validation
        if (!form.checkValidity()) {
            form.reportValidity();
            return false;
        }

        // Show confirmation dialog
        Swal.fire({
            text: "Are you sure you want to save this new lab test?",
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

    // Update Lab Test with SweetAlert
    function confirmUpdateLabTest() {
        Swal.fire({
            text: "Are you sure you want to save these changes?",
            showCancelButton: true,
            confirmButtonColor: '#3b82f6',
            cancelButtonColor: '#6b7280',
            confirmButtonText: 'Yes'
        }).then((result) => {
            if (result.isConfirmed) {
                document.getElementById('edit-labtest-form').submit();
            }
        });
    }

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

    function openEditModal(testCode) {
        let originalData = {};

        fetch(`/admin/labtests/${testCode}`)
            .then(res => res.json())
            .then(data => {
                originalData = {...data};
                const form = document.getElementById('edit-labtest-form');
                
                // Remove existing submit event listeners
                const newForm = form.cloneNode(true);
                form.parentNode.replaceChild(newForm, form);
                
                newForm.action = `/admin/labtests/${testCode}`;
                newForm.querySelector('input[name="_method"]').value = 'PUT';

                // Define fields to check
                const fields = [
                    'student_name', 'blood_type', 'sex', 'age', 'status', 'hemoglobin',
                    'hematocrit', 'rbc', 'wbc', 'platelet', 'neutrophils',
                    'lymphocytes', 'monocytes', 'eosinophils', 'basophils',
                    'color', 'transparency', 'protein', 'specific_gravity', 'glucose'
                ];

                // Populate form fields
                fields.forEach(field => {
                    const input = newForm.querySelector(`[name="${field}"]`);
                    if (input) {
                        input.value = data[field] || '';
                        input.dataset.originalValue = data[field] || '';
                    }
                });

                const previewContainer = newForm.querySelector('#xray_preview_container');
                const previewImage = newForm.querySelector('#xray_preview');

                if (data.xray_image) {
                    previewImage.src = data.xray_image;
                    previewContainer.classList.remove('hidden');
                }else {
                    previewImage.src = '';
                    previewContainer.classList.add('hidden');
                }

                // Replace the original update button click handler
                const updateButton = newForm.querySelector('button[type="button"]');
                updateButton.onclick = function() {
                    let hasChanges = false;

                    // Check each field for changes
                    fields.forEach(field => {
                        const input = newForm.querySelector(`[name="${field}"]`);
                        if (input) {
                            const currentValue = input.value.trim();
                            const originalValue = input.dataset.originalValue.trim();
                            
                            if (currentValue !== originalValue) {
                                hasChanges = true;
                            }
                        }
                    });

                    // Check if file input has a file selected
                    const fileInput = newForm.querySelector('input[type="file"]');
                    if (fileInput && fileInput.files.length > 0) {
                        hasChanges = true;
                    }

                    if (!hasChanges) {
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
                    
                    Toast.fire({
                        icon: 'warning',
                        title: 'No changes made to the form'
                    });
                    return false;
                }
                    Swal.fire({
                        text: "Are you sure you want to save these changes?",
                        showCancelButton: true,
                        confirmButtonColor: '#3b82f6',
                        cancelButtonColor: '#6b7280',
                        confirmButtonText: 'Yes'
                    }).then((result) => {
                        if (result.isConfirmed) {
                            newForm.submit();
                        }
                    });
                };

                window.dispatchEvent(new CustomEvent('open-modal', { detail: 'edit-labtest' }));
            })
            .catch(error => {
                console.error('Error loading lab test for edit:', error);
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'Failed to load lab test for editing',
                    confirmButtonColor: '#ef4444'
                });
            });
    }
    // Original filter function remains unchanged
    let labTestDebounce;

    function filterLabTests() {
        clearTimeout(labTestDebounce);
        labTestDebounce = setTimeout(() => {
            const search = document.getElementById('labtest-search-input').value.trim().toLowerCase();
            const selectedMonth = document.getElementById('month-filter').value;
            const selectedStatus = document.getElementById('status-filter').value.toLowerCase();
            const tbody = document.getElementById('labtest-table-body');
            const rows = tbody.querySelectorAll("tr");
            let hasResults = false;

            rows.forEach(row => {
                if (row.children.length < 2) return;

                const testCode = row.children[0]?.textContent.toLowerCase() || "";
                const studentName = row.children[1]?.textContent.toLowerCase() || "";
                const statusCell = row.querySelector('.status-cell')?.textContent.toLowerCase() || "";

                const dateCell = row.children[2];
                const rawDate = dateCell?.getAttribute('data-date');
                const date = rawDate ? new Date(rawDate) : null;
                const rowMonth = date ? date.getMonth() + 1 : null;

                const matchesSearch =
                    testCode.includes(search) ||
                    studentName.includes(search);

                const matchesMonth = !selectedMonth || rowMonth == selectedMonth;
                const matchesStatus = !selectedStatus || statusCell.includes(selectedStatus);

                const shouldShow = matchesSearch && matchesMonth && matchesStatus;
                row.style.display = shouldShow ? "" : "none";

                if (shouldShow) hasResults = true;
            });

            const noRow = document.getElementById('no-labtest-results');
            if (!hasResults && !noRow) {
                const tr = document.createElement('tr');
                tr.id = 'no-labtest-results';
                tr.innerHTML = `<td colspan="5" class="text-center px-4 py-4 text-gray-500">No matching lab tests found.</td>`;
                tbody.appendChild(tr);
            } else if (hasResults && noRow) {
                noRow.remove();
            }
        }, 200);
    }
</script>
@if(request()->get('moduleLocked'))
<script>
document.addEventListener("DOMContentLoaded", function () {

    const reportContainer = document.getElementById("labtest-container");
    const moduleKey = '{{ request()->get("moduleKey", "admin.labtests") }}'; // Get the actual module name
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