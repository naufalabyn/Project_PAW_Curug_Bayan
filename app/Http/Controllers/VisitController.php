<?php

namespace App\Http\Controllers;

use App\Models\Stall;
use App\Models\VisitorDensity;
use App\Models\WaterCondition;
use App\Models\WebsiteSetting;
use Illuminate\Http\Request;

class VisitController extends Controller
{
    private function conditions(): array
    {
        return [
            'settings' => WebsiteSetting::current(),
            'water' => WaterCondition::latest('id')->first(),
            'density' => VisitorDensity::latest('id')->first(),
        ];
    }

    public function landing()
    {
        return view('landing.index', $this->conditions());
    }

    public function conditionsPage(Request $request)
    {
        return view('landing.conditions', $this->conditions() + [
            'dashboard' => $request->routeIs('pengunjung.conditions'),
        ]);
    }

    public function menu()
    {
        return view('landing.menu', ['stalls' => Stall::where('active', true)
            ->with(['products.category'])->orderBy('name')->get()]);
    }

    public function dashboard(Request $request)
    {
        $orders = $request->user()->ticketOrders();

        return view('pengunjung.home', $this->conditions() + [
            'count' => (clone $orders)->count(),
            'issued' => (clone $orders)->where('status', 'success')
                ->where(fn ($query) => $query->whereDoesntHave('refund')->orWhereHas('refund', fn ($refund) => $refund->where('status', 'rejected')))->sum('quantity'),
            'latest' => $orders->latest('id')->take(5)->get(),
        ]);
    }
}
