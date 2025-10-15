<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\LabTest;
use Illuminate\Support\Str;
use Barryvdh\DomPDF\Facade\Pdf;

class LabTestController extends Controller
{
    public function index()
    {
        $labTests = LabTest::where('archive', 0)
            ->orderBy('created_at', 'desc')
            ->get();

        return view('admin.labtest.index', compact('labTests'));
    }


    public function create()
    {
        return view('admin.labtest.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'student_name' => 'required|string',
            'blood_type' => 'required|string',
            'sex' => 'required|string',          
            'xray_image' => 'nullable|image|max:2048',
            'age' => 'required|integer|min:0',
            'status' => 'nullable|string|in:pending,in-progress,completed',
            'color' => 'nullable|string',
            'transparency' => 'nullable|string',
            'rbc' => 'nullable|string',
            'wbc' => 'nullable|string',
            'platelet' => 'nullable|string',
            'neutrophils' => 'nullable|string',
            'lymphocytes' => 'nullable|string',
            'eosinophils' => 'nullable|string',
            'basophils' => 'nullable|string',
            'protein' => 'nullable|string',
            'specific_gravity' => 'nullable|string',
            'glucose' => 'nullable|string',
            'hemoglobin' => 'nullable|string',
            'hematocrit' => 'nullable|string',
            'monocytes' => 'nullable|string',
        ]);

        $validated['test_code'] = 'LT-' . now()->format('Ymd') . '-' . strtoupper(Str::random(4));

        if ($request->hasFile('xray_image')) {
            $path = $request->file('xray_image')->store('xray_images', 'public');
            $validated['xray_image_path'] = $path;
        }

        LabTest::create($validated);

        return redirect()->route('admin.labtests.index')->with('success', 'Lab test created successfully.');
    }

    public function show(LabTest $test)
    {
        return response()->json([
            'student_name' => $test->student_name,
            'test_code' => $test->test_code,
            'blood_type' => $test->blood_type,
            'sex' => $test->sex,
            'age' => $test->age,
            'status' => $test->status,
            'hemoglobin' => $test->hemoglobin,
            'hematocrit' => $test->hematocrit,
            'neutrophils' => $test->neutrophils,
            'lymphocytes' => $test->lymphocytes,
            'rbc' => $test->rbc,
            'wbc' => $test->wbc,
            'platelet' => $test->platelet,
            'monocytes' => $test->monocytes,
            'eosinophils' => $test->eosinophils,
            'basophils' => $test->basophils,
            'color' => $test->color,
            'transparency' => $test->transparency,
            'protein' => $test->protein,
            'specific_gravity' => $test->specific_gravity,
            'glucose' => $test->glucose,
            'xray_image_url' => $test->xray_image_url,
        ]);
    }

    public function destroy(LabTest $labTest)
    {
        $labTest->delete();
        return redirect()->route('admin.labtests.index')->with('success', 'Lab test deleted.');
    }

    public function edit($test_code)
    {
        $labTest = LabTest::where('test_code', $test_code)->firstOrFail();
        return view('admin.labtest.edit', compact('labTest'));
    }

    public function update(Request $request, $test_code)
    {
        $labTest = LabTest::where('test_code', $test_code)->firstOrFail();

        $validated = $request->validate([
            'student_name' => 'required|string',
            'blood_type' => 'required|string',
            'sex' => 'required|string',
            'age' => 'required|integer|min:0',
            'status' => 'nullable|string|in:pending,in-progress,completed',
            'color' => 'nullable|string',
            'transparency' => 'nullable|string',
            'rbc' => 'nullable|string',
            'wbc' => 'nullable|string',
            'platelet' => 'nullable|string',
            'neutrophils' => 'nullable|string',
            'lymphocytes' => 'nullable|string',
            'eosinophils' => 'nullable|string',
            'basophils' => 'nullable|string',
            'protein' => 'nullable|string',
            'specific_gravity' => 'nullable|string',
            'glucose' => 'nullable|string',
            'hemoglobin' => 'nullable|string',
            'hematocrit' => 'nullable|string',
            'monocytes' => 'nullable|string',
            'xray_image' => 'nullable|image|max:2048',
        ]);

        if ($request->hasFile('xray_image')) {
            $path = $request->file('xray_image')->store('xray_images', 'public');
            $validated['xray_image_path'] = $path;
        }

        $labTest->update($validated);

        return redirect()->route('admin.labtests.index')->with('success', 'Lab test updated successfully.');
    }

    public function archive(LabTest $labTest)
    {
        $labTest->update(['archive' => 1]);

        return redirect()->back()->with('success', 'Lab test archived successfully.');
    }

    public function archives()
    {
        $archivedLabTests = LabTest::where('archive', 1)->get();

        return view('admin.labtest.archive', compact('archivedLabTests'));
    }

    public function restore($test_code)
    {
        $labTest = LabTest::where('test_code', $test_code)->firstOrFail();
        $labTest->update(['archive' => 0]);
        return redirect()->route('admin.labtests.archive.list')->with('success', 'Lab test restored successfully.');
    }

    public function export(LabTest $test)
    {
        $pdf = Pdf::loadView('admin.labtest.pdf', ['labTest' => $test]);

        $studentName = preg_replace('/[^a-zA-Z0-9_-]/', '_', $test->student_name);

        return $pdf->download('lab_result_' . $test->test_code . '_' . $studentName . '.pdf');
    }
}
