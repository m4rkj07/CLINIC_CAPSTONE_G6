<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\User;
use Illuminate\Http\Request;

class AppointmentController extends Controller
{
    /**
     * Display a listing of appointments.
     */
    public function index()
    {
        $appointments = Appointment::with(['user', 'staff'])
            ->where('archive', false) 
            ->orderBy('created_at', 'desc')
            ->get(); 

        return view('admin.appointments.index', compact('appointments'));
    }


    /**
     * Store a new appointment.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'user_id' => 'required|exists:users,id',   // patient
            'staff_id' => 'nullable|exists:users,id', // staff/doctor
            'appointment_date' => 'required|date',
            'appointment_time' => 'required',
            'type' => 'nullable|string|max:100',
            'status' => 'required|in:pending,confirmed,completed,cancelled',
            'notes' => 'nullable|string',
        ]);

        Appointment::create($validated);

        return redirect()->route('admin.appointments.index')
            ->with('success', 'Appointment created successfully.');
    }

    /**
     * Update an appointment.
     */
    public function update(Request $request, Appointment $appointment)
    {
        $validated = $request->validate([
            'user_id' => 'required|exists:users,id',   
            'staff_id' => 'nullable|exists:users,id', 
            'appointment_date' => 'required|date',
            'appointment_time' => 'required',
            'type' => 'nullable|string|max:100',
            'status' => 'required|in:pending,confirmed,completed,cancelled',
            'notes' => 'nullable|string',
        ]);

        $appointment->update($validated);

        return redirect()->route('admin.appointments.index')
            ->with('success', 'Appointment updated successfully.');
    }

    /**
     * Delete an appointment.
     */
    public function destroy(Appointment $appointment)
    {
        $appointment->delete();

        return redirect()->route('admin.appointments.index')
            ->with('success', 'Appointment deleted successfully.');
    }

    public function archive(Appointment $appointment)
    {
        $appointment->update(['archive' => 1]);

        return redirect()->route('admin.appointments.index')
            ->with('success', 'Appointment archived successfully!');
    }

    // student/user specific methods
    public function userIndex()
    {
        $appointments = Appointment::where('user_id', auth()->id())
            ->orderBy('appointment_date', 'asc')
            ->orderBy('appointment_time', 'asc')
            ->get();

        return view('user.appointments.index', compact('appointments'));
    }

    // Store appointment request
    public function userStore(Request $request)
    {
        $request->validate([
            'appointment_date' => 'required|date|after_or_equal:today',
            'appointment_time' => 'required',
            'type' => 'required|string|max:255',
            'notes' => 'nullable|string',
        ]);

        Appointment::create([
            'user_id' => auth()->id(),
            'staff_id' => null, // assigned later by admin/staff
            'appointment_date' => $request->appointment_date,
            'appointment_time' => $request->appointment_time,
            'type' => $request->type,
            'notes' => $request->notes,
            'status' => 'pending',
        ]);

        return redirect()
            ->route('user.appointments.index')
            ->with('success', 'Appointment request submitted.');
    }

    /**
     * Update the specified appointment by the user.
     */
    public function updateNotes(Request $request, Appointment $appointment)
    {
        $request->validate([
            'notes' => 'nullable|string|max:1000'
        ]);
        
        if ($appointment->user_id !== auth()->id()) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized'
            ], 403);
        }
        
        $appointment->update([
            'notes' => $request->notes
        ]);
        
        return response()->json([
            'success' => true,
            'message' => 'Notes updated successfully'
        ]);
    }

}
