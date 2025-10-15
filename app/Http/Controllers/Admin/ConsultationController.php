<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Consultation;
use App\Models\User;
use App\Models\Inventory;
use App\Models\InventoryLog;
use Illuminate\Support\Facades\Auth;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Str;
use Spatie\SimpleExcel\SimpleExcelWriter;

class ConsultationController extends Controller
{
    public function index()
    {
        $consultations = Consultation::with(['user', 'inventories'])
            ->where('archive', 0)
            ->latest()
            ->get();

        $users = User::all();
        $inventories = Inventory::all();

        return view('admin.consultation.index', compact('consultations', 'users', 'inventories'));
    }

    public function lookupUser(Request $request)
    {
        $username = $request->query('username');

        $user = User::where('username', $username)->first();

        if (!$user) {
            return response()->json(null);
        }

        return response()->json([
            'id' => $user->id,
            'name' => $user->name,
            'middle_name' => $user->middle_name,
            'last_name' => $user->last_name,
            'suffix' => $user->suffix,
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'user_id' => 'required|exists:users,id',
            'notes' => 'nullable|string',
            'items' => 'array',
            'items.*.quantity_given' => 'nullable|integer|min:1',
        ]);

        $user = User::findOrFail($request->user_id);

        $itemsData = [];

        foreach ($request->items as $itemId => $data) {
            if (isset($data['selected']) && isset($data['quantity_given']) && $data['quantity_given'] > 0) {
                $inventory = Inventory::findOrFail($itemId);

                // Check if enough stock
                if ($inventory->quantity < $data['quantity_given']) {
                    return back()->with('error', "Not enough stock for item: {$inventory->name}");
                }

                // Deduct quantity
                $inventory->decrement('quantity', $data['quantity_given']);

                // Save data for pivot
                $itemsData[$itemId] = ['quantity_given' => $data['quantity_given']];

                InventoryLog::create([
                    'inventory_id' => $inventory->id,
                    'user_id' => Auth::id(),
                    'action' => 'deducted',
                    'quantity' => $data['quantity_given'],
                    'unit' => $inventory->unit,
                     'remarks' => "Used in consultation for patient: {$user->name}"
                ]);
            }
        }

        // Save consultation
        $consultation = Consultation::create([
            'user_id' => $request->user_id,
            'notes' => $request->notes,
        ]);

        // Attach pivot table data
        $consultation->inventories()->attach($itemsData);

        return redirect()->route('admin.consultation.index')->with('success', 'Consultation created and inventory updated.');
    }


    public function show(Consultation $consultation)
    {
        $consultations = Consultation::with(['user', 'inventories'])->where('archive', 0)->latest()->get();

        $consultation->load('user', 'inventories');
        return view('admin.consultation.show', compact('consultation'));
    }

    public function destroy(Consultation $consultation)
    {
        $consultation->delete();
        return redirect()->route('admin.consultation.index')->with('success', 'Consultation deleted successfully.');
    }

    public function archive(Consultation $consultation)
    {
        $consultation->archive = 1;
        $consultation->save();

        return redirect()->route('admin.consultation.index')->with('success', 'Consultation archived successfully.');
    }

    public function archives()
    {
        $archivedConsultations = Consultation::where('archive', 1)->get();

        return view('admin.consultation.archive', compact('archivedConsultations'));
    }

    public function restore(Consultation $consultation)
    {
        // Set the archive status back to 0
        $consultation->archive = 0;
        $consultation->save();

        // Redirect to the archives page with a success message
        return redirect()->route('admin.consultation.archive.list')->with('success', 'Consultation restored successfully.');
    }

    public function exportPdf($id)
    {
        $consultation = Consultation::with(['user', 'inventories'])->findOrFail($id);

        return Pdf::loadView('admin.consultation.pdf', compact('consultation'))
            ->download('consultation-' . Str::slug($consultation->user->last_name) . '.pdf');
    }

    public function exportTablePdf(Request $request)
{
    $month = $request->query('month');
    $sort = $request->query('sort', 'desc'); // default to latest first
    
    $consultations = \App\Models\Consultation::with('user')
        ->where('archive', 0) // Only include non-archived consultations
        ->when($month, function ($query, $month) {
            $query->whereMonth('created_at', $month);
        })
        ->orderBy('created_at', $sort)
        ->get();

    $pdf = Pdf::loadView('admin.consultation.table-pdf', compact('consultations'));
    return $pdf->download('consultation-list.pdf');
}

public function exportCsv(Request $request)
{
    $month = $request->query('month');
    $sort = $request->query('sort', 'desc');
    
    $consultations = \App\Models\Consultation::with('user')
        ->where('archive', 0) // Only include non-archived consultations
        ->when($month, fn ($q) => $q->whereMonth('created_at', $month))
        ->orderBy('created_at', $sort)
        ->get();

    $writer = SimpleExcelWriter::streamDownload('consultations.csv');
    
    foreach ($consultations as $c) {
        $writer->addRow([
            'Consultation ID' => 10000 + $c->id,
            'Student No.' => $c->user->username,
            'Patient' => trim(implode(' ', array_filter([
                ucwords(strtolower($c->user->name)),
                ucwords(strtolower($c->user->middle_name)),
                ucwords(strtolower($c->user->last_name)),
                ucwords(strtolower($c->user->suffix)),
            ]))),
            'Date' => $c->created_at->format('F j, Y - g:i A'),
        ]);
    }
    
    $writer->toBrowser();
    exit;
}

public function exportXlsx(Request $request)
{
    $month = $request->query('month');
    $sort = $request->query('sort', 'desc');
    
    $consultations = \App\Models\Consultation::with('user')
        ->where('archive', 0) // Only include non-archived consultations
        ->when($month, fn ($q) => $q->whereMonth('created_at', $month))
        ->orderBy('created_at', $sort)
        ->get();

    $writer = SimpleExcelWriter::streamDownload('consultations.xlsx', 'xlsx');
    
    foreach ($consultations as $c) {
        $writer->addRow([
            'Consultation ID' => 10000 + $c->id,
            'Student No.' => $c->user->username,
            'Patient' => trim(implode(' ', array_filter([
                ucwords(strtolower($c->user->name)),
                ucwords(strtolower($c->user->middle_name)),
                ucwords(strtolower($c->user->last_name)),
                ucwords(strtolower($c->user->suffix)),
            ]))),
            'Date' => $c->created_at->format('F j, Y - g:i A'),
        ]);
    }
    
    $writer->toBrowser();
    exit;
}

    // NEW Export methods for the archives page (archive = 1)
    public function exportArchivedPdf(Request $request)
    {
        $month = $request->query('month');
        $sort = $request->query('sort', 'desc');
        $consultations = \App\Models\Consultation::with('user')
            ->where('archive', 1) // Filter for ARCHIVED consultations
            ->when($month, function ($query, $month) {
                $query->whereMonth('created_at', $month);
            })
            ->orderBy('created_at', $sort)
            ->get();
        $pdf = Pdf::loadView('admin.consultation.table-pdf', compact('consultations'));
        return $pdf->download('archived-consultation-list.pdf');
    }
    public function exportArchivedCsv(Request $request)
    {
        $month = $request->query('month');
        $sort = $request->query('sort', 'desc');
        $consultations = \App\Models\Consultation::with('user')
            ->where('archive', 1) // Filter for ARCHIVED consultations
            ->when($month, fn ($q) => $q->whereMonth('created_at', $month))
            ->orderBy('created_at', $sort)
            ->get();
        $writer = SimpleExcelWriter::streamDownload('archived-consultations.csv');
        foreach ($consultations as $c) {
            $writer->addRow([
                'Consultation ID' => 10000 + $c->id,
                'Student No.' => $c->user->username,
                'Patient' => trim(implode(' ', array_filter([ucwords(strtolower($c->user->name)), ucwords(strtolower($c->user->middle_name)), ucwords(strtolower($c->user->last_name)), ucwords(strtolower($c->user->suffix))]))),
                'Date' => $c->created_at->format('F j, Y - g:i A'),
            ]);
        }
        $writer->toBrowser();
        exit;
    }
    public function exportArchivedXlsx(Request $request)
    {
        $month = $request->query('month');
        $sort = $request->query('sort', 'desc');
        $consultations = \App\Models\Consultation::with('user')
            ->where('archive', 1) // Filter for ARCHIVED consultations
            ->when($month, fn ($q) => $q->whereMonth('created_at', $month))
            ->orderBy('created_at', $sort)
            ->get();
        $writer = SimpleExcelWriter::streamDownload('archived-consultations.xlsx', 'xlsx');
        foreach ($consultations as $c) {
            $writer->addRow([
                'Consultation ID' => 10000 + $c->id,
                'Student No.' => $c->user->username,
                'Patient' => trim(implode(' ', array_filter([ucwords(strtolower($c->user->name)), ucwords(strtolower($c->user->middle_name)), ucwords(strtolower($c->user->last_name)), ucwords(strtolower($c->user->suffix))]))),
                'Date' => $c->created_at->format('F j, Y - g:i A'),
            ]);
        }
        $writer->toBrowser();
        exit;
    }
}
