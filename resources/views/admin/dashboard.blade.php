<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <link rel="icon" type="image/png" href="{{ asset('logo/bcplogin.png') }}">
  <title>Home | Clinic</title>
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/js/all.min.js" xintegrity="sha512-fD9vF01jWw0t6e3fG6/b6vLq4y1Zq3v4Jz/b9s2v2p4k5+t5q3R70Q6w6Q5z5e5c5w==" crossorigin="anonymous" referrerpolicy="no-referrer"></script>
  <style>
      .avatar-initials {
          width: 40px;
          height: 40px;
          display: flex;
          align-items: center;
          justify-content: center;
          border-radius: 50%;
          color: white;
          font-weight: bold;
      }
      .chart-container {
          position: relative;
          height: 250px; 
          width: 100%;
      }
  </style>
</head>
<body>
  @extends('layouts.admin')

@section('content')

<h2 class="mb-8 text-4xl font-extrabold text-gray-900">Dashboard</h2>
<p class="text-sm text-gray-600 -mt-6 mb-8">Welcome back! Here's what's happening at your clinic today.</p>

{{-- Summary Cards --}}
<div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-6 mb-10">
    <div class="bg-white rounded-2xl shadow-md p-6 relative overflow-hidden group">
      <div class="absolute inset-0 bg-blue-50 opacity-0 group-hover:opacity-100 transition-opacity duration-300"></div>
      <div class="relative z-10 flex justify-between items-start">
          <div>
              <h3 class="text-sm font-medium text-gray-500">Today's Consultations</h3>
              <p class="mt-2 text-3xl font-extrabold text-gray-900">{{ $todayConsultationsCount }}</p>
              @php
                  $consultationsColor = $consultationsPercentage >= 0 ? 'text-green-500' : 'text-red-500';
                  $consultationsIcon = $consultationsPercentage >= 0 ? 'fa-caret-up' : 'fa-caret-down';
              @endphp
              <p class="text-xs font-semibold {{ $consultationsColor }} mt-1">
                  <i class="fas {{ $consultationsIcon }}"></i>
                  {{ number_format(abs($consultationsPercentage), 1) }}% vs last month
              </p>
          </div>
          <div class="p-3 rounded-xl bg-blue-100 text-blue-500">
              <i class="fas fa-stethoscope fa-xl"></i>
          </div>
      </div>
  </div>

  <div class="bg-white rounded-2xl shadow-md p-6 relative overflow-hidden group">
      <div class="absolute inset-0 bg-blue-50 opacity-0 group-hover:opacity-100 transition-opacity duration-300"></div>
      <div class="relative z-10 flex justify-between items-start">
          <div>
              <h3 class="text-sm font-medium text-gray-500">Pending Lab Tests</h3>
              <p class="mt-2 text-3xl font-extrabold text-gray-900">{{ $pendingLabTestsCount }}</p>
              @php
                  $pendingLabTestsColor = $pendingLabTestsPercentage >= 0 ? 'text-green-500' : 'text-red-500';
                  $pendingLabTestsIcon = $pendingLabTestsPercentage >= 0 ? 'fa-caret-up' : 'fa-caret-down';
              @endphp
              <p class="text-xs font-semibold {{ $pendingLabTestsColor }} mt-1">
                  <i class="fas {{ $pendingLabTestsIcon }}"></i>
                  {{ number_format(abs($pendingLabTestsPercentage), 1) }}% vs last month
              </p>
          </div>
          <div class="p-3 rounded-xl bg-yellow-100 text-yellow-500">
              <i class="fas fa-flask fa-xl"></i>
          </div>
      </div>
  </div>


    <div class="bg-white rounded-2xl shadow-md p-6 relative overflow-hidden group">
        <div class="absolute inset-0 bg-blue-50 opacity-0 group-hover:opacity-100 transition-opacity duration-300"></div>
        <div class="relative z-10 flex justify-between items-start">
            <div>
                <h3 class="text-sm font-medium text-gray-500">Low Stock Items</h3>
                <p class="mt-2 text-3xl font-extrabold text-gray-900">{{ $lowStockCount }}</p>
                <p class="text-xs font-semibold text-yellow-500 mt-1">3 items to restock</p>
            </div>
            <div class="p-3 rounded-xl bg-red-100 text-red-500">
                <i class="fas fa-boxes fa-xl"></i>
            </div>
        </div>
    </div>

    {{-- Confirmed Appointments Today --}}
    <div class="bg-white rounded-2xl shadow-md p-6 relative overflow-hidden group">
    <div class="absolute inset-0 bg-blue-50 opacity-0 group-hover:opacity-100 transition-opacity duration-300"></div>
    <div class="relative z-10 flex justify-between items-start">
        <div>
            <h3 class="text-sm font-medium text-gray-500">Today's Confirmed Appointments</h3>
            <p class="mt-2 text-3xl font-extrabold text-gray-900">{{ $todayConfirmedAppointmentsCount }}</p>
            <p class="text-xs font-semibold text-green-500 mt-1">Confirmed for today</p>
        </div>
        <div class="p-3 rounded-xl bg-green-100 text-green-500">
            <i class="fas fa-calendar-check fa-xl"></i>
        </div>
    </div>
</div>

</div>

{{-- Analytics and Chat History Section --}}
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-6">
    {{-- Analytics Section --}}
    <div class="lg:col-span-2 bg-white rounded-2xl shadow-md p-6 flex flex-col">
        <h3 class="text-lg font-semibold mb-4 text-gray-900">Consultations per Day</h3>
        <div class="chart-container flex-grow">
            <canvas id="consultationsChart"></canvas>
        </div>
    </div>

    {{-- Chat History Section --}}
    <div class="bg-white rounded-2xl shadow-md p-6 flex flex-col">
        <h3 class="text-lg font-semibold text-gray-900 mb-4">Latest AI Chat History</h3>
        @if(count($chat_histories) > 0)
            {{-- The new scrollable wrapper --}}
            <div class="h-64 overflow-y-auto"> 
                <ul class="space-y-4">
                    @foreach($chat_histories as $history)
                        <li class="flex items-start gap-4 p-4 rounded-xl hover:bg-gray-50 transition-colors duration-200">
                            <div class="avatar-initials bg-blue-500 flex-shrink-0">
                                {{ mb_strtoupper(mb_substr($history->user->name ?? 'U', 0, 1)) }}
                            </div>
                            <div class="flex-grow">
                                <div class="flex justify-between items-center mb-1">
                                    <p class="font-medium text-gray-900">{{ $history->user->name ?? 'Unknown User' }}</p>
                                    <p class="text-sm text-gray-400">{{ $history->created_at->format('M d, Y - h:i A') }}</p>
                                </div>
                                <p class="text-sm text-gray-600 mt-1">{{ $history->message }}</p>
                            </div>
                        </li>
                    @endforeach
                </ul>
            </div>
        @else
            <p class="text-gray-500 text-center py-8">No chat history found.</p>
        @endif
    </div>

</div>

<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mt-8">
    {{-- Patient Gender Distribution --}}
    <div class="bg-white rounded-2xl shadow-md p-6 flex flex-col">
        <h3 class="text-lg font-semibold mb-4 text-gray-900">Patient Gender</h3>
        <div class="chart-container flex-grow">
            <canvas id="genderPieChart"></canvas>
        </div>
    </div>

    {{-- Recent Consultations --}}
    <div class="bg-white rounded-2xl shadow-md p-6 flex flex-col">
        <h3 class="text-lg font-semibold mb-4 text-gray-900">Recent Consultations</h3>
        <ul class="divide-y divide-gray-200 overflow-y-auto flex-grow min-h-0">
            @forelse ($recentConsultations as $consultation)
                <li class="py-4">
                    <p class="font-medium text-gray-800">{{ $consultation->user->name ?? 'Unknown Patient' }}</p>
                    <p class="text-sm text-gray-500">{{ $consultation->created_at->format('M d, Y - h:i A') }}</p>
                </li>
            @empty
                <li class="py-4 text-gray-500 text-center">No recent consultations found.</li>
            @endforelse
        </ul>
    </div>

    {{-- Recent Inventory Logs --}}
    <div class="bg-white rounded-2xl shadow-md p-6 flex flex-col">
        <h3 class="text-lg font-semibold mb-4 text-gray-900">Recent Inventory Logs</h3>
        <ul class="divide-y divide-gray-200 overflow-y-auto flex-grow min-h-0">
            @forelse ($recentInventoryLogs as $log)
                <li class="py-4">
                    <p class="font-medium text-gray-800">{{ $log->inventory->name ?? 'Unnamed Item' }}</p>
                    <p class="text-sm text-gray-500">{{ $log->created_at->format('M d, Y - h:i A') }}</p>
                    <p class="text-sm text-gray-600">Quantity: {{ $log->quantity ?? 'N/A' }}, Type: {{ ucfirst($log->action ?? 'N/A') }}</p>
                </li>
            @empty
                <li class="py-4 text-gray-500 text-center">No recent inventory logs found.</li>
            @endforelse
        </ul>
    </div>

    {{-- Recent Lab Tests --}}
    <div class="bg-white rounded-2xl shadow-md p-6 flex flex-col">
        <h3 class="text-lg font-semibold mb-4 text-gray-900">Recent Lab Tests</h3>
        <ul class="divide-y divide-gray-200 overflow-y-auto flex-grow min-h-0">
            @forelse ($recentLabTests as $labTest)
                <li class="py-4">
                    <p class="font-medium text-gray-800">{{ $labTest->test_name ?? $labTest->test_code ?? 'Unnamed Test' }}</p>
                    <p class="text-sm text-gray-500">{{ $labTest->created_at->format('M d, Y - h:i A') }}</p>
                    @if(!empty($labTest->patient_name))
                        <p class="text-sm text-gray-600 mt-1">Patient: {{ $labTest->patient_name }}</p>
                    @endif
                    <span class="inline-block mt-2 text-xs font-semibold px-3 py-1 rounded-full
                        {{ $labTest->status == 'completed' ? 'bg-green-100 text-green-800' : ($labTest->status == 'in-progress' ? 'bg-blue-100 text-blue-800' : 'bg-yellow-100 text-yellow-800') }}">
                        {{ ucfirst($labTest->status) }}
                    </span>
                </li>
            @empty
                <li class="py-4 text-gray-500 text-center">No recent lab tests found.</li>
            @endforelse
        </ul>
    </div>
</div>

<script>
    const consultationsCtx = document.getElementById('consultationsChart').getContext('2d');
    const consultationsChart = new Chart(consultationsCtx, {
        type: 'line',
        data: {
            labels: @json($labels),
            datasets: [{
                label: 'Consultations',
                data: @json(array_values($data)),
                fill: true,
                backgroundColor: 'rgba(59, 130, 246, 0.2)',
                borderColor: 'rgb(59, 130, 246)',
                borderWidth: 2,
                tension: 0.4,
                pointBackgroundColor: 'rgb(59, 130, 246)',
                pointRadius: 4,
                pointHoverRadius: 6,
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: {
                    beginAtZero: true,
                    precision: 0,
                    grid: {
                        drawBorder: false,
                        color: 'rgba(229, 231, 235, 1)'
                    }
                },
                x: {
                    grid: {
                        display: false
                    }
                }
            },
            plugins: {
                legend: {
                    display: false
                },
                tooltip: {
                    backgroundColor: 'rgb(59, 130, 246)',
                    titleColor: '#fff',
                    bodyColor: '#fff',
                    padding: 12,
                    cornerRadius: 8
                }
            }
        }
    });

    const genderCtx = document.getElementById('genderPieChart').getContext('2d');
    const genderPieChart = new Chart(genderCtx, {
        type: 'doughnut',
        data: {
            labels: @json($genders),
            datasets: [{
                label: 'Patients by Gender',
                data: @json($counts),
                backgroundColor: [
                    'rgba(59, 130, 246, 0.8)',
                    'rgba(147, 197, 253, 0.8)'
                ],
                borderColor: '#fff',
                borderWidth: 2,
                hoverOffset: 4
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: {
                        boxWidth: 12,
                        padding: 15,
                        color: '#4b5563'
                    }
                }
            }
        }
    });
</script>

@endsection

</body>
</html>