<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\InventoryLog;
use App\Models\Inventory;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Auth;
use Spatie\SimpleExcel\SimpleExcelWriter;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Illuminate\Support\Facades\Response;
use Barryvdh\DomPDF\Facade\Pdf;
use League\Csv\Writer;
use SplTempFileObject;

class InventoryController extends Controller
{
    public function index(Request $request)
    {
        $items = Inventory::where('archive', 0)
            ->orderBy('created_at', 'desc')
            ->get();

        return view('admin.inventory.index', compact('items'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'category' => 'required|string',
            'quantity' => 'required|integer|min:1',
            'unit' => 'required_unless:category,Equipment|nullable|string',
            'status' => 'required_if:category,Equipment|nullable|string',
            'reorder_level' => 'nullable_unless:category,Equipment|nullable|integer|min:0',
            'supplier' => 'nullable|string',
            'purchase_date' => 'required|date',
            'expiration_date' => 'nullable|date|after_or_equal:purchase_date',
            'notes' => 'nullable|string',
        ]);

        $inventory = Inventory::create([
            'name' => $request->name,
            'category' => $request->category,
            'quantity' => $request->quantity,
            'unit' => $request->unit,
            'status' => $request->status,
            'reorder_level' => $request->category !== 'Equipment' ? $request->reorder_level : null,
            'supplier' => $request->supplier,
            'purchase_date' => $request->purchase_date,
            'expiration_date' => $request->expiration_date,
            'notes' => $request->notes,
        ]);

        InventoryLog::create([
            'inventory_id' => $inventory->id,
            'user_id' => auth()->id(),
            'action' => 'added',
            'quantity' => $inventory->quantity,
            'unit' => $inventory->unit,
            'remarks' => 'Item added to inventory.'
        ]);

        return redirect()->route('admin.inventory.index')->with('success', 'Item added to inventory.');
    }


    public function show(Inventory $inventory)
    {
        return response()->json($inventory);
    }


    public function update(Request $request, Inventory $inventory)
    {
        $request->validate([
            'name' => 'required',
            'category' => 'required',
            'quantity' => 'required|integer|min:0',
            'unit' => 'required_unless:category,Equipment|nullable|string',
            'status' => 'required_if:category,Equipment|nullable|string',
            'reorder_level' => 'nullable_unless:category,Equipment|nullable|integer|min:0',
            'supplier' => 'nullable',
            'purchase_date' => 'required|date',
            'expiration_date' => 'required|date|after_or_equal:purchase_date',
        ]);

        $originalQty = $inventory->quantity;

        // Only update allowed fields based on category
        $inventory->update([
            'name' => $request->name,
            'category' => $request->category,
            'quantity' => $request->quantity,
            'unit' => $request->category !== 'Equipment' ? $request->unit : null,
            'status' => $request->category === 'Equipment' ? $request->status : null,
            'reorder_level' => $request->category !== 'Equipment' ? $request->reorder_level : null,
            'supplier' => $request->supplier,
            'purchase_date' => $request->purchase_date,
            'expiration_date' => $request->expiration_date,
            'notes' => $request->notes,
        ]);

        $newQty = $inventory->quantity;

        if ($newQty != $originalQty) {
            $action = $newQty > $originalQty ? 'added' : 'deducted';
            $diff = abs($newQty - $originalQty);

            InventoryLog::create([
                'inventory_id' => $inventory->id,
                'user_id' => Auth::id(),
                'action' => $action,
                'quantity' => $diff,
                'unit' => $inventory->unit,
                'remarks' => "Quantity {$action} manually. Changed from {$originalQty} to {$newQty}."
            ]);
        } else {
            InventoryLog::create([
                'inventory_id' => $inventory->id,
                'user_id' => Auth::id(),
                'action' => 'updated',
                'quantity' => $newQty,
                'unit' => $inventory->unit,
                'remarks' => 'Inventory details updated (no quantity change).'
            ]);
        }

        return redirect()->route('admin.inventory.index')->with('success', 'Inventory updated.');
    }

    public function destroy(Inventory $inventory)
    {
        $inventory->delete();

        return redirect()->route('admin.inventory.index')->with('success', 'Item deleted.');
    }

    public function archive(Inventory $inventory)
    {
        $inventory->update(['archive' => true]);
        return redirect()->back()->with('success', 'Item archived successfully.');
    }

    public function archives()
    {
        $archivedInventories = Inventory::where('archive', true)->get();
        return view('admin.inventory.archive', compact('archivedInventories'));
    }

    public function restore(Inventory $inventory)
    {
        $inventory->update(['archive' => false]);
        return redirect()->back()->with('success', 'Item restored successfully.');
    }

    // Export methods for ACTIVE inventory
    public function exportPdf(Request $request)
    {
        $categories = $request->query('categories', []);
        if (!is_array($categories)) {
            $categories = explode(',', $categories);
        }

        $items = Inventory::where('archive', 0)
            ->when($categories, fn($q) => $q->whereIn('category', $categories))
            ->get();

        $pdf = Pdf::loadView('admin.inventory.pdf', compact('items'));

        return $pdf->download('inventory-list.pdf');
    }

    public function exportExcel(Request $request)
    {
        $categories = $request->query('categories', []);
        if (!is_array($categories)) {
            $categories = explode(',', $categories);
        }

        $items = Inventory::where('archive', 0)
            ->when($categories, fn($q) => $q->whereIn('category', $categories))
            ->get();

        $content = '<table border="1">';
        $content .= '
            <tr>
                <th>Name</th>
                <th>Category</th>
                <th>Quantity</th>
                <th>Unit</th>
                <th>Status</th>
                <th>Purchase Date</th>
                <th>Expiration Date</th>
            </tr>
        ';

        foreach ($items as $item) {
            $content .= '<tr>';
            $content .= '<td>' . ucfirst($item->name) . '</td>';
            $content .= '<td>' . $item->category . '</td>';
            $content .= '<td>' . ($item->category === 'Equipment' ? 'x' . $item->quantity : $item->quantity) . '</td>';
            $content .= '<td>' . ($item->category === 'Equipment' ? 'N/A' : $item->unit) . '</td>';
            $content .= '<td>' . ($item->category === 'Equipment' ? ucfirst($item->status) : 'N/A') . '</td>';
            $content .= '<td>' . $item->purchase_date . '</td>';
            $content .= '<td>' . ($item->expiration_date ?? 'N/A') . '</td>';
            $content .= '</tr>';
        }

        $content .= '</table>';

        return response($content)
            ->header('Content-Type', 'application/vnd.ms-excel')
            ->header('Content-Disposition', 'attachment; filename="inventory-export.xls"');
    }
    
    public function exportCsv(Request $request)
    {
        $categories = $request->query('categories', []);
        if (!is_array($categories)) {
            $categories = explode(',', $categories);
        }

        $items = Inventory::where('archive', 0)
            ->when($categories, fn($q) => $q->whereIn('category', $categories))
            ->get();

        $csv = Writer::createFromFileObject(new SplTempFileObject());

        $csv->insertOne([
            'Name',
            'Category',
            'Quantity',
            'Unit',
            'Status',
            'Purchase Date',
            'Expiration Date',
        ]);

        foreach ($items as $item) {
            $csv->insertOne([
                ucfirst($item->name),
                $item->category,
                $item->category === 'Equipment' ? 'x' . $item->quantity : $item->quantity,
                $item->category === 'Equipment' ? 'N/A' : $item->unit,
                $item->category === 'Equipment' ? ucfirst($item->status) : 'N/A',
                $item->purchase_date,
                $item->expiration_date ?? 'N/A',
            ]);
        }

        return new StreamedResponse(function () use ($csv) {
            echo $csv;
        }, 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="inventory-export.csv"',
        ]);
    }


    // Export methods for ARCHIVED inventory
    public function exportArchivePdf(Request $request)
    {
        $categories = $request->query('categories', []);
        if (!is_array($categories)) {
            $categories = explode(',', $categories);
        }

        $items = Inventory::where('archive', 1)
            ->when($categories, fn($q) => $q->whereIn('category', $categories))
            ->get();

        $pdf = Pdf::loadView('admin.inventory.pdf', compact('items'));

        return $pdf->download('archived-inventory-list.pdf');
    }

    public function exportArchiveExcel(Request $request)
    {
        $categories = $request->query('categories', []);
        if (!is_array($categories)) {
            $categories = explode(',', $categories);
        }

        $items = Inventory::where('archive', 1)
            ->when($categories, fn($q) => $q->whereIn('category', $categories))
            ->get();

        $content = '<table border="1">';
        $content .= '
            <tr>
                <th>Name</th>
                <th>Category</th>
                <th>Quantity</th>
                <th>Unit</th>
                <th>Status</th>
                <th>Purchase Date</th>
                <th>Expiration Date</th>
            </tr>
        ';

        foreach ($items as $item) {
            $content .= '<tr>';
            $content .= '<td>' . ucfirst($item->name) . '</td>';
            $content .= '<td>' . $item->category . '</td>';
            $content .= '<td>' . ($item->category === 'Equipment' ? 'x' . $item->quantity : $item->quantity) . '</td>';
            $content .= '<td>' . ($item->category === 'Equipment' ? 'N/A' : $item->unit) . '</td>';
            $content .= '<td>' . ($item->category === 'Equipment' ? ucfirst($item->status) : 'N/A') . '</td>';
            $content .= '<td>' . $item->purchase_date . '</td>';
            $content .= '<td>' . ($item->expiration_date ?? 'N/A') . '</td>';
            $content .= '</tr>';
        }

        $content .= '</table>';

        return response($content)
            ->header('Content-Type', 'application/vnd.ms-excel')
            ->header('Content-Disposition', 'attachment; filename="archived-inventory-export.xls"');
    }
    
    public function exportArchiveCsv(Request $request)
    {
        $categories = $request->query('categories', []);
        if (!is_array($categories)) {
            $categories = explode(',', $categories);
        }

        $items = Inventory::where('archive', 1)
            ->when($categories, fn($q) => $q->whereIn('category', $categories))
            ->get();

        $csv = Writer::createFromFileObject(new SplTempFileObject());

        $csv->insertOne([
            'Name',
            'Category',
            'Quantity',
            'Unit',
            'Status',
            'Purchase Date',
            'Expiration Date',
        ]);

        foreach ($items as $item) {
            $csv->insertOne([
                ucfirst($item->name),
                $item->category,
                $item->category === 'Equipment' ? 'x' . $item->quantity : $item->quantity,
                $item->category === 'Equipment' ? 'N/A' : $item->unit,
                $item->category === 'Equipment' ? ucfirst($item->status) : 'N/A',
                $item->purchase_date,
                $item->expiration_date ?? 'N/A',
            ]);
        }

        return new StreamedResponse(function () use ($csv) {
            echo $csv;
        }, 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="archived-inventory-export.csv"',
        ]);
    }
}
