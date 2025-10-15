<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class BalanceApiController extends Controller
{
    public function index(Request $request)
{
    $query = $request->input('q'); // search query

    $response = Http::withToken(env('REMOTE_APA_TOKEN'))
        ->acceptJson()
        ->get(env('REMOTE_APA_URL') . '/history');

    if ($response->successful()) {
        $history = collect($response->json());

        
        $history = $history->filter(function ($payment) {
            return isset($payment['fee_type_name']) && $payment['fee_type_name'] === 'Down Payment';
        });

        if ($query) {
            $history = $history->filter(function ($payment) use ($query) {
                return str_contains(strtolower($payment['student_name'] ?? ''), strtolower($query)) ||
                       str_contains(strtolower($payment['student_id'] ?? ''), strtolower($query));
            });
        }

        $history = $history->values()->all();

        return view('balance-history', compact('history', 'query'));
    }

    abort(500, 'Failed to fetch history from API');
}



    // public function index()
    // {
    //     $response = Http::withToken(env('REMOTE_APA_TOKEN'))
    //         ->acceptJson()
    //         ->get(env('REMOTE_APA_URL') . '/history');

    //     if ($response->successful()) {
    //         $history = $response->json();

    //         $history = array_filter($history, function ($payment) {
    //             return isset($payment['fee_type_name']) && $payment['fee_type_name'] === 'downpayment';
    //         });

    //         return view('Balance-history', compact('history'));
    //     }

    //     abort(500, 'Failed to fetch history from API');
    // }
}
