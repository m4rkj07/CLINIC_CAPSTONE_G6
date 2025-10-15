@extends('layouts.user')

@section('content')
<div class="container mx-auto mt-6">
    <!-- Title -->
    <div class="flex items-center gap-3 mb-6">
        <div class="w-10 h-10 flex items-center justify-center bg-red-600 rounded-full shadow-md">
            <span class="text-white text-2xl font-bold">+</span>
        </div>
        <h1 class="text-3xl font-bold text-red-700">Emergency Hotlines</h1>
    </div>

    <!-- Hotline Table -->
    <div class="overflow-x-auto rounded-lg shadow-lg border border-red-500">
        <table class="w-full text-left">
            <thead>
                <tr class="bg-red-600 text-white">
                  
                    <th class="px-6 py-3">Hotline Name</th>
                    <th class="px-6 py-3">Contact Number</th>
                </tr>
            </thead>
            <tbody>
                @foreach($hotlines as $hotline)
                <tr class="border-b border-gray-200 hover:bg-red-50 transition">
                    <td class="px-6 py-3 text-gray-800">{{ $hotline->hotline_name }}</td>
                    <td class="px-6 py-3 text-red-600 font-bold">
                        <a href="tel:{{ $hotline->contact_number }}" class="hover:underline">
                            {{ $hotline->contact_number }}
                        </a>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <!-- Footer Note -->
    <div class="mt-6 p-4 bg-red-100 border-l-4 border-red-600 text-red-700 rounded">
        <strong>Note:</strong> For emergencies, please call the appropriate hotline immediately.
    </div>
</div>
@endsection
