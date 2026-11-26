<?php

namespace App\Http\Controllers;

use App\Models\Pesanan;
use Illuminate\Http\Request;

class KalenderPublikController extends Controller
{
    public function index(Request $request)
    {
        $month = (int) $request->get('month', now()->month);
        $year = (int) $request->get('year', now()->year);
        $month = max(1, min(12, $month));
        $year = ($year >= 2000 && $year <= 2100) ? $year : now()->year;

        $start = now()->setDate($year, $month, 1)->startOfMonth();
        $end = (clone $start)->endOfMonth();

        $booked = Pesanan::notCancelled()
            ->whereBetween('tanggal_event', [$start->toDateString(), $end->toDateString()])
            ->pluck('tanggal_event')
            ->map(fn ($date) => $date->toDateString())
            ->unique()
            ->values()
            ->all();

        $cursor = $start->copy()->startOfWeek();
        $last = $end->copy()->endOfWeek();
        $weeks = [];

        while ($cursor->lessThanOrEqualTo($last)) {
            $days = [];
            for ($i = 0; $i < 7; $i++) {
                $days[] = $cursor->copy();
                $cursor->addDay();
            }
            $weeks[] = $days;
        }

        return view('kalender.index', compact('booked', 'month', 'year', 'start', 'weeks'));
    }
}
