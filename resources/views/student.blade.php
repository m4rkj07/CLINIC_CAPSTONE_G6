@extends('layouts.admin')

@section('content')
<div id="student-container" class="{{ request()->get('moduleLocked') ? 'blur-sm pointer-events-none' : '' }}"> 
    <div class="p-6 bg-white border rounded-md">
        <h3 class="text-lg font-semibold">Student Records</h3>
        <p class="text-sm text-gray-500">
            List of student from MIS.
        </p>

        <!-- Search + Program Filter + Clear -->
        <form method="GET" action="{{ route('student.index') }}" class="mt-3 mb-4 flex gap-2 max-w-xl">
            <!-- Search input -->
            <input type="text" name="q" value="{{ request('q') }}"
                placeholder="Search students..."
                class="flex-1 border border-gray-300 rounded-md px-2 py-1 text-sm focus:outline-none focus:ring-1 focus:ring-blue-500">

            <!-- Program filter with fixed width -->
            <select name="program"
                class="w-40 border border-gray-300 rounded-md px-2 py-1 text-sm focus:outline-none focus:ring-1 focus:ring-blue-500">
                <option value="">All Courses</option>
                <option value="BSBA" {{ request('program') == 'BSBA' ? 'selected' : '' }}>BSBA</option>
                <option value="BSOA" {{ request('program') == 'BSOA' ? 'selected' : '' }}>BSOA</option>
                <option value="BSIT" {{ request('program') == 'BSIT' ? 'selected' : '' }}>BSIT</option>
                <option value="BSCpE" {{ request('program') == 'BSCpE' ? 'selected' : '' }}>BSCpE</option>
                <option value="BSTM" {{ request('program') == 'BSTM' ? 'selected' : '' }}>BSTM</option>
                <option value="BSCrim" {{ request('program') == 'BSCrim' ? 'selected' : '' }}>BSCrim</option>
                <option value="BSPsy" {{ request('program') == 'BSPsy' ? 'selected' : '' }}>BSPsy</option>
                <option value="BLIS" {{ request('program') == 'BLIS' ? 'selected' : '' }}>BLIS</option>
            </select>

            <!-- Search button -->
            <button type="submit"
                class="bg-blue-600 text-white px-3 py-1 text-sm rounded-md hover:bg-blue-700">
                Search
            </button>

            <!-- Clear button -->
            <a href="{{ route('student.index') }}"
                class="bg-gray-300 text-gray-700 px-3 py-1 text-sm rounded-md hover:bg-gray-400">
                Clear
            </a>
        </form>


        <!-- Table -->
        <div class="overflow-x-auto bg-white shadow rounded-lg">
            <table class="min-w-full border border-gray-200">
                <thead class="bg-gray-100 text-gray-700 text-sm">
                    <tr>
                        <th class="px-4 py-3 border-b text-left">Student Number</th>
                        <th class="px-4 py-3 border-b text-left">Name</th>
                        <th class="px-4 py-3 border-b text-left">Email</th>
                        <th class="px-4 py-3 border-b text-left">Section</th>
                        <th class="px-4 py-3 border-b text-left">Year Level</th>
                        <th class="px-4 py-3 border-b text-left">Program</th>
                    </tr>
                </thead>
                <tbody class="text-sm text-gray-700">
                    @forelse($students as $student)
                        <tr class="hover:bg-gray-50">
                            <td class="px-4 py-3 border-b">{{ $student['student_number'] ?? 'N/A' }}</td>
                            <td class="px-4 py-3 border-b">{{ $student['name'] ?? 'N/A' }}</td>
                            <td class="px-4 py-3 border-b">{{ $student['email'] ?? 'N/A' }}</td>
                            <td class="px-4 py-3 border-b">{{ $student['section'] ?? 'N/A' }}</td>
                            <td class="px-4 py-3 border-b">{{ $student['year_level'] ?? 'N/A' }}</td>
                            <td class="px-4 py-3 border-b">{{ $student['program'] ?? 'N/A' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-3 border-b text-center text-gray-500">
                                No students found.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>    
@if(request()->get('moduleLocked'))
<script>
document.addEventListener("DOMContentLoaded", function () {
    const reportContainer = document.getElementById("student-container");
    const moduleKey = '{{ request()->get("moduleKey", "student") }}'; // Get the actual module name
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
                return fetch("{{ route('module.unlock', '') }}/" + moduleKey, {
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

    // Check if unlocked in current page session (browser tab)
    if (sessionStorage.getItem(`unlocked_${moduleKey}`) === 'true') {
        reportContainer.classList.remove("blur-sm", "pointer-events-none");
        resetInactivityTimer();
    } else {
        // Always prompt for password on fresh page load
        lockModule();
    }

    // Reset inactivity timer on user activity
    reportContainer.addEventListener("mousemove", resetInactivityTimer);
    reportContainer.addEventListener("click", resetInactivityTimer);
    reportContainer.addEventListener("keypress", resetInactivityTimer);
});
</script>
@endif
@endsection