@extends('layouts.user')

@section('content')
<div class="p-3 sm:p-6 bg-white rounded-lg shadow">
    <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 mb-6">
        <h2 class="text-lg sm:text-xl font-semibold">My Appointments</h2>
        <button 
            onclick="window.dispatchEvent(new CustomEvent('open-modal', { detail: 'create-appointment' }))"
            class="w-full sm:w-auto bg-blue-500 text-white px-4 py-2 rounded hover:bg-blue-600 text-sm sm:text-base">
            + New Appointment
        </button>
    </div>

    {{-- Appointments Table --}}
    <div class="overflow-x-auto -mx-3 sm:mx-0">
        <table class="min-w-full text-xs sm:text-sm border border-gray-200 shadow-sm rounded-lg overflow-hidden">
            <thead class="bg-gray-50 text-gray-700">
                <tr>
                    <th class="px-2 sm:px-4 py-2 text-left border-b whitespace-nowrap">Schedule</th>
                    <th class="px-2 sm:px-4 py-2 text-left border-b whitespace-nowrap">Type</th>
                    <th class="px-2 sm:px-4 py-2 text-left border-b whitespace-nowrap">Status</th>
                    <th class="px-2 sm:px-4 py-2 text-left border-b whitespace-nowrap">Notes</th>
                </tr>
            </thead>
            <tbody id="appointments-tbody" class="bg-white">
                @forelse ($appointments as $appointment)
                <tr class="appointment-row hover:bg-gray-50">
                    <td class="px-2 sm:px-4 py-2 border-b">
                        <div class="flex flex-col min-w-0">
                            <span class="text-gray-800 text-xs sm:text-sm">{{ \Carbon\Carbon::parse($appointment->appointment_date)->format('M d, Y') }}</span>
                            <span class="text-gray-500 text-xs">{{ \Carbon\Carbon::parse($appointment->appointment_time)->format('h:i A') }}</span>
                        </div>
                    </td>
                    <td class="px-2 sm:px-4 py-2 border-b">
                        <span class="text-xs sm:text-sm">{{ $appointment->type ?? '-' }}</span>
                    </td>
                    <td class="px-2 sm:px-4 py-2 border-b">
                        <span class="px-2 sm:px-3 py-1 text-xs rounded-full font-semibold whitespace-nowrap
                            @if($appointment->status == 'pending') bg-yellow-100 text-yellow-800
                            @elseif($appointment->status == 'confirmed') bg-green-100 text-green-800
                            @elseif($appointment->status == 'completed') bg-blue-100 text-blue-800
                            @else bg-red-100 text-red-800 @endif">
                            {{ ucfirst($appointment->status) }}
                        </span>
                    </td>
                    <td class="px-2 sm:px-4 py-2 border-b">
                        <span class="text-xs sm:text-sm block truncate max-w-32 sm:max-w-none notes-display">
                            {{ Str::limit($appointment->notes, 30, '...') ?? '-' }}
                        </span>
                        <div class="notes-edit hidden">
                            <textarea class="w-full text-xs sm:text-sm border rounded px-2 py-1 notes-textarea" 
                                      rows="2">{{ $appointment->notes }}</textarea>
                        </div>
                    </td>
                </tr>
                @empty
                <tr data-empty="true">
                    <td colspan="5" class="px-2 sm:px-4 py-8 text-center">
                        <div class="flex flex-col items-center justify-center text-gray-400">
                            <svg class="w-12 h-12 mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                            </svg>
                            <p class="text-sm font-medium text-gray-500 mb-1">No appointments found</p>
                            <p class="text-xs text-gray-400">Click "New Appointment" to book your first appointment</p>
                        </div>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

{{-- Appointment Create Modal --}}
<x-modal name="create-appointment" focusable>
    <div class="p-8 bg-white rounded-2xl shadow-xl">
        <h2 class="text-3xl font-extrabold text-slate-900 mb-6 flex items-center gap-4">
            <div class="w-10 h-10 bg-blue-600 rounded-full flex items-center justify-center shadow-lg">
                <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6" />
                </svg>
            </div>
            Book New Appointment
        </h2>

        <form method="POST" action="{{ route('user.appointments.store') }}" id="appointment-form" class="space-y-8">
            @csrf

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div class="space-y-2">
                    <label class="block text-sm font-semibold text-slate-700">Date</label>
                    <input type="date" name="appointment_date" value="{{ old('appointment_date') }}"
                           class="w-full border border-slate-300 rounded-xl px-4 py-3 bg-slate-50 text-slate-800 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all duration-300 shadow-sm" required>
                </div>

                <div class="space-y-2">
                    <label class="block text-sm font-semibold text-slate-700">Time</label>
                    <input type="time" name="appointment_time" value="{{ old('appointment_time') }}"
                           class="w-full border border-slate-300 rounded-xl px-4 py-3 bg-slate-50 text-slate-800 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all duration-300 shadow-sm" required>
                </div>
            </div>

            <div class="space-y-2">
                <label class="block text-sm font-semibold text-slate-700">Type</label>
                <select name="type" class="w-full border border-slate-300 rounded-xl px-4 py-3 bg-slate-50 text-slate-800 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all duration-300 shadow-sm" required>
                    <option value="" disabled {{ old('type') ? '' : 'selected' }}>Select appointment type</option>
                    <option value="consultation" {{ old('type') == 'consultation' ? 'selected' : '' }}>Consultation</option>
                    <option value="follow_up" {{ old('type') == 'follow_up' ? 'selected' : '' }}>Follow Up</option>
                    <option value="others" {{ old('type') == 'others' ? 'selected' : '' }}>Others</option>
                </select>
            </div>

            <div class="space-y-2">
                <label class="block text-sm font-semibold text-slate-700">Notes</label>
                <textarea name="notes" class="w-full border border-slate-300 rounded-xl px-4 py-3 bg-slate-50 text-slate-800 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all duration-300 shadow-sm" rows="4"
                          placeholder="Additional notes or comments (optional)">{{ old('notes') }}</textarea>
            </div>

            <div class="flex justify-end gap-4 pt-4">
                <button type="button" x-on:click="$dispatch('close')"
                        class="px-8 py-3 text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-full font-semibold transition-all duration-300">
                    Cancel
                </button>
                <button type="submit"
                        class="px-8 py-3 bg-blue-600 text-white rounded-full font-bold shadow-lg shadow-blue-500/50 hover:shadow-xl hover:scale-105 transition-all duration-300">
                    Book Appointment
                </button>
            </div>
        </form>
    </div>
</x-modal>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

{{-- Success Message Script --}}
@if(session('success'))
<script>
document.addEventListener('DOMContentLoaded', function() {
    setTimeout(function() {
        Swal.fire({
            toast: true,
            position: 'top-end',
            icon: 'success', 
            title: '{{ session('success') }}', 
            showConfirmButton: false,
            timer: 3000,
            timerProgressBar: true
        });
    }, 100);
});
</script>
@endif

{{-- Form Submission Script --}}
<script>
document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('appointment-form');

    if (form) {
        form.addEventListener('submit', function(e) {
            e.preventDefault();
            
            Swal.fire({
                title: 'Confirm Booking',
                text: 'Are you sure you want to book this appointment?',
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#3b82f6',
                cancelButtonColor: '#6b7280',
                confirmButtonText: 'Yes, book it!'
            }).then((result) => {
                if (result.isConfirmed) {
                    form.submit();
                }
            });
        });
    }
});

</script>
@endsection