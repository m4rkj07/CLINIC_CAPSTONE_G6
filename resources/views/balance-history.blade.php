@extends('layouts.admin')

@section('content')
<div id="balance-container" class="{{ request()->get('moduleLocked') ? 'blur-sm pointer-events-none' : '' }}"> 
    <div class="p-6 bg-white shadow-md rounded-lg border border-gray-300">
        <h3 class="text-lg font-semibold">Payment History</h3>
        <p class="text-sm text-gray-500">
            Confirm Medical payment.
        </p>

        <!-- Search + Clear -->
        <form method="GET" action="{{ route('balance-history.index') }}" class="mt-3 mb-4 flex gap-2">
            <!-- Search -->
            <input type="text" name="q" value="{{ request('q') }}"
                placeholder="Search by student name or ID..."
                class="w-64 border border-gray-300 rounded-md px-2 py-1 text-sm focus:outline-none focus:ring-1 focus:ring-blue-500">

            <!-- Search button -->
            <button type="submit"
                class="bg-blue-600 text-white px-3 py-1 text-sm rounded-md hover:bg-blue-700">
                Search
            </button>

            <!-- Clear -->
            <a href="{{ route('balance-history.index') }}"
                class="bg-gray-300 text-gray-700 px-3 py-1 text-sm rounded-md hover:bg-gray-400">
                Clear
            </a>
        </form>

        <!-- Table -->
        @if(count($history) > 0)
            <div class="overflow-x-auto">
                <table class="w-full border border-gray-200 rounded-lg">
                    <thead class="bg-gray-100 text-gray-700">
                        <tr>
                            <th class="px-4 py-2 text-left border">Student ID</th>
                            <th class="px-4 py-2 text-left border">Student Name</th>
                            <th class="px-4 py-2 text-left border">Fee Type</th>
                            <th class="px-4 py-2 text-left border">Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($history as $payment)
                            <tr class="hover:bg-gray-50 transition">
                                <td class="px-4 py-2 border">{{ $payment['student_id'] }}</td>
                                <td class="px-4 py-2 border">{{ $payment['student_name'] }}</td>
                                <td class="px-4 py-2 border">{{ $payment['fee_type_name'] }}</td>
                                <td class="px-4 py-2 border">₱{{ number_format($payment['amount'], 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <div class="text-center py-6 text-gray-700">
                <svg class="w-6 h-6 mx-auto mb-2 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path d="M4 4v16h16V4H4zm4 4h8v8H8V8z"/>
                </svg>
                <p>No payment available.</p>
            </div>
        @endif
    </div>
</div>
@if(request()->get('moduleLocked'))
<script>
document.addEventListener("DOMContentLoaded", function () {

    const reportContainer = document.getElementById("balance-container");
    const moduleKey = '{{ request()->get("moduleKey", "balance-history") }}'; // Get the actual module name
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
