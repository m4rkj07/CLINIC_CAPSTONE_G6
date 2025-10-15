<?php

namespace App\Http\Controllers;

use App\Models\LabResultRequest;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class LabResultRequestController extends Controller
{
    public function index()
    {
        $requests = LabResultRequest::where('archive', 0)->with(['user', 'requester'])->latest()->paginate(10);

        $patients = User::where('role', 'student')->get();

        return view('admin.labresults.index', compact('requests', 'patients'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'user_id'   => 'required|exists:users,id',
            'test_name' => 'required|string|max:255',
            'notes'     => 'nullable|string',
        ]);

        $data['requested_by'] = auth()->id();

        LabResultRequest::create($data);

        return redirect()->route('admin.labresults.index')
            ->with('success', 'Lab result request created.');
    }

    public function update(Request $request, LabResultRequest $labresult)
    {
        $data = $request->validate([
            'status'      => 'required|in:pending,in_progress,completed',
            'result_file' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:2048',
        ]);

        if ($request->hasFile('result_file')) {
            // Delete old file if exists
            if ($labresult->result_file && Storage::disk('public')->exists($labresult->result_file)) {
                Storage::disk('public')->delete($labresult->result_file);
            }

            $path = $request->file('result_file')->store('lab_results', 'public');
            $data['result_file'] = $path;
        }

        $labresult->update($data);

        return redirect()->route('admin.labresults.index')->with('success', 'Lab result updated.');
    }

    public function destroy(LabResultRequest $labresult)
    {
        if ($labresult->result_file && Storage::disk('public')->exists($labresult->result_file)) {
            Storage::disk('public')->delete($labresult->result_file);
        }

        $labresult->delete();

        return redirect()->route('admin.labresults.index')->with('success', 'Lab result deleted.');
    }

    public function archive(LabResultRequest $labresult)
    {
        $labresult->update(['archive' => 1]);

        return redirect()->route('admin.labresults.index')->with('success', 'Lab request archived successfully.');
    }
}
