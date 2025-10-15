<?php

namespace App\Http\Controllers;

use App\Models\LabResultRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class StudentLabResultController extends Controller
{
    /**
     * Display a listing of the user's lab requests.
     */
    public function index()
    {
        // Get the authenticated user's ID
        $userId = Auth::id();

        // Fetch lab requests for the logged-in user, ordered by the latest
        $requests = LabResultRequest::where('user_id', $userId)
                                    ->with('requester')
                                    ->latest()
                                    ->paginate(10);

        return view('user.labrequest.index', compact('requests'));
    }

    /**
     * Store a newly created lab request from the user.
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'test_name' => 'required|string|max:255',
            'notes' => 'nullable|string',
        ]);

        $data['user_id'] = Auth::id();
        $data['requested_by'] = Auth::id();

        LabResultRequest::create($data);

        // Update the redirect route to the correct user route
        return redirect()->route('user.labrequest.index')
                         ->with('success', 'Your lab request has been submitted successfully.');
    }
}