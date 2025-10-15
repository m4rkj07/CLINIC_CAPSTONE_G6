@extends('layouts.user')

@section('content')
<div class="p-3">
  <h1 class="text-3xl md:text-4xl font-bold">
      Dashboard
  </h1>
        <!-- Main Content -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            <!-- Calendar Section -->
            <div class="lg:col-span-8">
                <div class="bg-white/70 backdrop-blur-xl rounded-3xl shadow-xl border border-white/20 overflow-hidden">
                    <div class="p-6 border-b border-slate-100">
                        <h2 class="text-xl font-semibold text-slate-800 flex items-center gap-3">
                            <div class="w-2 h-2 bg-gradient-to-r from-blue-500 to-indigo-500 rounded-full"></div>
                            Calendar View
                        </h2>
                    </div>
                    <div class="p-6">
                        <div id="calendar" class="rounded-2xl overflow-hidden"></div>
                    </div>
                </div>
            </div>

            <!-- Sidebar -->
            <div class="lg:col-span-4 space-y-6">
                <!-- Quick Stats -->
                <div class="bg-white/70 backdrop-blur-xl rounded-3xl shadow-xl border border-white/20 overflow-hidden">
                    <div class="p-6">
                        <h3 class="text-lg font-semibold text-slate-800 mb-4 flex items-center gap-2">
                            <svg class="w-5 h-5 text-blue-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
                            </svg>
                            Quick Stats
                        </h3>
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                            <div class="bg-gradient-to-br from-emerald-50 to-teal-50 p-4 rounded-2xl border border-emerald-100 shadow-md">
                                <div class="text-2xl font-bold text-emerald-600">{{ $appointments->where('status', 'confirmed')->count() }}</div>
                                <div class="text-sm text-emerald-600 font-medium">Confirmed</div>
                            </div>
                            <div class="bg-gradient-to-br from-amber-50 to-orange-50 p-4 rounded-2xl border border-amber-100 shadow-md">
                                <div class="text-2xl font-bold text-amber-600">{{ $appointments->where('status', 'pending')->count() }}</div>
                                <div class="text-sm text-amber-600 font-medium">Pending</div>
                            </div>
                            <div class="bg-gradient-to-br from-red-50 to-rose-50 p-4 rounded-2xl border border-red-100 shadow-md">
                                <div class="text-2xl font-bold text-red-600">{{ $appointments->where('status', 'cancelled')->count() }}</div>
                                <div class="text-sm text-red-600 font-medium">Cancelled</div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Upcoming Appointments -->
                <div class="bg-white/70 backdrop-blur-xl rounded-3xl shadow-xl border border-white/20 overflow-hidden">
                    <div class="p-6 border-b border-slate-100">
                        <h3 class="text-lg font-semibold text-slate-800 flex items-center gap-2">
                            <svg class="w-5 h-5 text-blue-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                            Upcoming
                        </h3>
                    </div>
                    <div class="p-6 space-y-4 max-h-96 overflow-y-auto">
                        @forelse($appointments->where('appointment_date', '>=', now()->toDateString())->take(5) as $appointment)
                            <div class="group relative bg-gradient-to-r from-slate-50 to-blue-50 p-4 rounded-2xl border border-slate-100 hover:border-blue-200 transition-all duration-300 hover:shadow-md cursor-pointer"
                                 onclick="showAppointmentDetails({{ $appointment->id }}, '{{ $appointment->type }}', '{{ $appointment->appointment_date }}', '{{ $appointment->appointment_time }}', '{{ $appointment->status }}', '{{ addslashes($appointment->notes ?? '') }}')">
                                <div class="flex items-start justify-between">
                                    <div class="flex-1">
                                        <div class="font-semibold text-slate-800 text-sm group-hover:text-blue-600 transition-colors">
                                            {{ ucfirst($appointment->type) }}
                                        </div>
                                        <div class="text-xs text-slate-500 mt-1">
                                            {{ \Carbon\Carbon::parse($appointment->appointment_date)->format('M d, Y') }} • 
                                            {{ \Carbon\Carbon::parse($appointment->appointment_time)->format('h:i A') }}
                                        </div>
                                    </div>
                                    <span class="px-3 py-1 text-sm rounded-full font-semibold
                                        @if($appointment->status == 'confirmed') bg-emerald-100 text-emerald-700
                                        @elseif($appointment->status == 'pending') bg-amber-100 text-amber-700
                                        @elseif($appointment->status == 'cancelled') bg-rose-100 text-rose-700
                                        @else bg-slate-100 text-slate-600 @endif">
                                        {{ ucfirst($appointment->status) }}
                                    </span>
                                </div>
                            </div>
                        @empty
                            <div class="text-center py-8">
                                <svg class="w-16 h-16 text-slate-300 mx-auto mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1" d="M8 7V3a2 2 0 012-2h4a2 2 0 012 2v4m-6 4v10m6-10v10m-9-9h12a2 2 0 012 2v8a2 2 0 01-2 2H7a2 2 0 01-2-2v-8a2 2 0 012-2z"/>
                                </svg>
                                <p class="text-slate-500 text-sm">No upcoming appointments</p>
                            </div>
                        @endforelse
                    </div>
                </div>

                <!-- Legend -->
                <div class="bg-white/70 backdrop-blur-xl rounded-3xl shadow-xl border border-white/20 overflow-hidden">
                    <div class="p-6">
                        <h3 class="text-lg font-semibold text-slate-800 mb-4">Legend</h3>
                        <div class="space-y-3">
                            <div class="flex items-center gap-3">
                                <div class="w-4 h-4 bg-blue-500 rounded-full"></div>
                                <span class="text-sm text-slate-600">Confirmed Appointments</span>
                            </div>
                            <div class="flex items-center gap-3">
                                <div class="w-4 h-4 bg-amber-500 rounded-full"></div>
                                <span class="text-sm text-slate-600">Pending Appointments</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Include FullCalendar --}}
<link href="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.8/index.global.min.css" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.8/index.global.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var calendarEl = document.getElementById('calendar');

    var calendar = new FullCalendar.Calendar(calendarEl, {
        initialView: 'dayGridMonth',
        height: 'auto',
        aspectRatio: 1.5,
        headerToolbar: {
            left: 'prev,next today',
            center: 'title',
            right: 'dayGridMonth,timeGridWeek,listWeek'
        },
        buttonText: {
            today: 'Today',
            month: 'Month',
            week: 'Week',
            list: 'List'
        },
        events: [
            @foreach($appointments as $appointment)
                {
                    id: '{{ $appointment->id }}',
                    title: '{{ ucfirst($appointment->type) }}',
                    start: '{{ $appointment->appointment_date }}T{{ $appointment->appointment_time }}',
                    color: '{{ $appointment->status == "confirmed" ? "#10b981" : "#f59e0b" }}',
                    borderColor: '{{ $appointment->status == "confirmed" ? "#059669" : "#d97706" }}',
                    textColor: '#ffffff',
                    extendedProps: {
                        notes: '{{ addslashes($appointment->notes ?? "") }}',
                        status: '{{ $appointment->status }}',
                        type: '{{ $appointment->type }}'
                    }
                },
            @endforeach
        ],
        eventClick: function(info) {
            showAppointmentDetails(
                info.event.id,
                info.event.extendedProps.type,
                info.event.start.toISOString().split('T')[0],
                info.event.start.toTimeString().slice(0,5),
                info.event.extendedProps.status,
                info.event.extendedProps.notes
            );
        },
        eventMouseEnter: function(info) {
            info.el.style.transform = 'scale(1.05)';
            info.el.style.transition = 'transform 0.2s ease';
            info.el.style.zIndex = '999';
        },
        eventMouseLeave: function(info) {
            info.el.style.transform = 'scale(1)';
            info.el.style.zIndex = 'auto';
        }
    });

    calendar.render();
});

// Function to show appointment details
function showAppointmentDetails(id, type, date, time, status, notes) {
    const formatDate = new Date(date).toLocaleDateString('en-US', { 
        year: 'numeric', 
        month: 'long', 
        day: 'numeric' 
    });
    
    const formatTime = new Date(`2000-01-01T${time}`).toLocaleTimeString('en-US', {
        hour: 'numeric',
        minute: '2-digit',
        hour12: true
    });

    const statusColor = status === 'confirmed' ? '#10b981' : '#f59e0b';
    const statusBg = status === 'confirmed' ? '#d1fae5' : '#fef3c7';

    Swal.fire({
        html: `
            <div class="text-left space-y-4">
                <div class="text-center mb-6">
                    <div class="w-16 h-16 mx-auto mb-4 bg-gradient-to-r from-blue-500 to-indigo-500 rounded-full flex items-center justify-center">
                        <svg class="w-8 h-8 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3a2 2 0 012-2h4a2 2 0 012 2v4m-6 4v10m6-10v10m-9-9h12a2 2 0 012 2v8a2 2 0 01-2-2v-8a2 2 0 012-2z"/>
                        </svg>
                    </div>
                    <h3 class="text-2xl font-bold text-slate-800">${type.charAt(0).toUpperCase() + type.slice(1)} Appointment</h3>
                </div>
                
                <div class="bg-slate-50 rounded-xl p-4 space-y-3">
                    <div class="flex items-center gap-3">
                        <svg class="w-5 h-5 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3a2 2 0 012-2h4a2 2 0 012 2v4m-6 4v10m6-10v10"/>
                        </svg>
                        <span class="font-semibold text-slate-700">Date:</span>
                        <span class="text-slate-600">${formatDate}</span>
                    </div>
                    
                    <div class="flex items-center gap-3">
                        <svg class="w-5 h-5 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        <span class="font-semibold text-slate-700">Time:</span>
                        <span class="text-slate-600">${formatTime}</span>
                    </div>
                    
                    <div class="flex items-center gap-3">
                        <svg class="w-5 h-5 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        <span class="font-semibold text-slate-700">Status:</span>
                        <span class="px-3 py-1 rounded-full text-sm font-medium" style="background-color: ${statusBg}; color: ${statusColor};">
                            ${status.charAt(0).toUpperCase() + status.slice(1)}
                        </span>
                    </div>
                </div>
                
                ${notes ? `
                    <div class="bg-blue-50 rounded-xl p-4">
                        <div class="flex items-start gap-3">
                            <svg class="w-5 h-5 text-blue-500 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 8h10M7 12h4m1 8l-4-4H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-3l-4 4z"/>
                            </svg>
                            <div>
                                <span class="font-semibold text-blue-700 block mb-1">Notes:</span>
                                <span class="text-blue-600 text-sm">${notes}</span>
                            </div>
                        </div>
                    </div>
                ` : ''}
            </div>
        `,
        showConfirmButton: false,
        showCloseButton: true,
        customClass: {
            popup: 'rounded-2xl',
            closeButton: 'rounded-full'
        },
        width: '500px'
    });
}
</script>

@if(session('success'))
<script>
document.addEventListener('DOMContentLoaded', function() {
    Swal.fire({
        toast: true,
        position: 'top-end',
        icon: 'success',
        title: '{{ session('success') }}',
        showConfirmButton: false,
        timer: 4000,
        timerProgressBar: true,
        customClass: {
            popup: 'rounded-2xl'
        }
    });
});
</script>
@endif

<style>
.fc {
    font-family: inherit;
}

.fc-theme-standard td, .fc-theme-standard th {
    border: 1px solid #e2e8f0;
}

.fc-toolbar-title {
    font-size: 1.5rem !important;
    font-weight: 700 !important;
    color: #1e293b;
}

.fc-button {
    background: #215394ff !important;
    border: none !important;
    border-radius: 0.75rem !important;
    padding: 0.5rem 1rem !important;
    font-weight: 600 !important;
    transition: all 0.2s ease !important;
}

.fc-button:hover {
    transform: translateY(-1px) !important;
    box-shadow: 0 10px 25px rgba(59, 130, 246, 0.3) !important;
}

.fc-button:disabled {
    opacity: 0.5 !important;
    transform: none !important;
}

.fc-event {
    border-radius: 0.5rem !important;
    border: none !important;
    padding: 2px 6px !important;
    font-weight: 600 !important;
    font-size: 0.875rem !important;
    cursor: pointer !important;
    transition: all 0.2s ease !important;
}

.fc-event:hover {
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15) !important;
}

.fc-daygrid-event {
    margin: 1px !important;
}

.fc-day-today {
    background-color: rgba(59, 130, 246, 0.05) !important;
}

.fc-col-header-cell {
    background: linear-gradient(135deg, #f8fafc, #e2e8f0) !important;
    font-weight: 700 !important;
    color: #475569 !important;
    border-radius: 0 !important;
}

.fc-scrollgrid {
    border-radius: 1rem !important;
    overflow: hidden !important;
    box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1) !important;
}

/* Custom scrollbar for sidebar */
.max-h-96::-webkit-scrollbar {
    width: 6px;
}

.max-h-96::-webkit-scrollbar-track {
    background: #f1f5f9;
    border-radius: 10px;
}

.max-h-96::-webkit-scrollbar-thumb {
    background: linear-gradient(135deg, #3b82f6, #6366f1);
    border-radius: 10px;
}

.max-h-96::-webkit-scrollbar-thumb:hover {
    background: linear-gradient(135deg, #2563eb, #5b21b6);
}
</style>
@endsection