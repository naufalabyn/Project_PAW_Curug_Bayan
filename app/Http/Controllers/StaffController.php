<?php

namespace App\Http\Controllers;

use App\Models\TicketOrder;
use App\Models\User;
use Carbon\CarbonPeriod;
use Illuminate\Http\Request;

class StaffController extends Controller
{
    public function dashboard()
    {
        $orders = TicketOrder::query();
        $paid = (clone $orders)->realPayments()->where('status', 'success');
        $start = today()->subDays(6);
        $daily = (clone $orders)->where('created_at', '>=', $start)
            ->selectRaw('DATE(created_at) as day, COUNT(*) as transactions')
            ->groupByRaw('DATE(created_at)')->get()->keyBy('day');
        $dailyRevenue = (clone $paid)->where('created_at', '>=', $start)
            ->selectRaw('DATE(created_at) as day, SUM(total) as revenue')
            ->groupByRaw('DATE(created_at)')->get()->keyBy('day');
        $chart = ['labels' => [], 'transactions' => [], 'revenue' => []];
        foreach (CarbonPeriod::create($start, today()) as $day) {
            $entry = $daily->get($day->toDateString());
            $chart['labels'][] = $day->format('d/m');
            $chart['transactions'][] = (int) ($entry?->transactions ?? 0);
            $chart['revenue'][] = (int) ($dailyRevenue->get($day->toDateString())?->revenue ?? 0);
        }

        return view('loket.home', [
            'count' => $orders->count(), 'sold' => (clone $paid)->sum('quantity'),
            'revenue' => $paid->sum('total'), 'today' => $orders->whereDate('created_at', today())->count(),
            'visitors' => User::where('role', 'pengunjung')->count(),
            'latest' => TicketOrder::with(['user', 'details', 'payment'])->latest('id')->take(6)->get(),
            'chart' => $chart,
        ]);
    }

    public function visitors(Request $request)
    {
        $search = $request->validate(['q' => 'nullable|string|max:100'])['q'] ?? '';
        $users = User::where('role', 'pengunjung')->withCount('ticketOrders')
            ->when($search, fn ($query) => $query->where(fn ($match) => $match->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%")))
            ->latest('id')->paginate(15)->withQueryString();

        return view('loket.visitors', compact('users'));
    }
}
