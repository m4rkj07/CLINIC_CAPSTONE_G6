<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Barryvdh\DomPDF\Facade\Pdf;

class OfficeOfSafetyController extends Controller
{
    public function index()
    {
        $response = Http::withToken(env('REMOTE_A_API_TOKEN'))
            ->acceptJson()
            ->get(env('REMOTE_A_API_URL') . '/reports');

        if ($response->successful()) {
            $reports = collect($response->json('data'))
                ->map(fn ($report) => (object) $report);

            $sort = request('sort', 'created_at'); 
            $direction = request('direction', 'desc');

            if (in_array($sort, ['esi_level', 'status', 'created_at'])) {
                $reports = $direction === 'asc'
                    ? $reports->sortBy($sort)
                    : $reports->sortByDesc($sort);
            }

            $currentSort = $sort;
            $currentDirection = $direction;

            return view('office-of-safety', compact('reports', 'currentSort', 'currentDirection'));
        }

        abort(500, 'Failed to fetch reports from System A');
    }

    public function viewPdf(Request $request)
    {
        $report = $request->input('report');

        if (is_string($report)) {
            $report = json_decode($report, true);
        }

        // --- Convert evidence image to Base64 for PDF ---
        if (!empty($report['evidence_image'])) {
            $imageUrl = $report['evidence_image'];
            $imageContent = @file_get_contents($imageUrl);

            if ($imageContent) {
                $report['evidence_image_base64'] = 'data:image/' 
                    . pathinfo($imageUrl, PATHINFO_EXTENSION) 
                    . ';base64,' . base64_encode($imageContent);
            } else {
                $report['evidence_image_base64'] = null;
            }
        } else {
            $report['evidence_image_base64'] = null;
        }

        return Pdf::loadView('exports.single-report', ['report' => $report])
            ->stream('report.pdf');
    }

}
