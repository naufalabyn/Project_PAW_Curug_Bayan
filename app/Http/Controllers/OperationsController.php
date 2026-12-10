<?php

namespace App\Http\Controllers;

use App\Models\VisitorDensity;
use App\Models\WaterCondition;
use App\Models\WebsiteSetting;
use App\Support\Labels;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class OperationsController extends Controller
{
    public function settings()
    {
        return view('manajer.settings', ['settings' => WebsiteSetting::current()]);
    }

    public function updateSettings(Request $request)
    {
        $data = $request->validate([
            'operating_status' => ['required', Rule::in(array_keys(Labels::OPERATING))],
            'hours' => 'nullable|string|max:120',
            'email' => 'nullable|email|max:254',
            'whatsapp_number' => ['nullable', 'regex:/^[1-9][0-9]{7,14}$/'],
            'bank_details' => 'nullable|string|max:500',
        ]);
        WebsiteSetting::updateOrCreate(['id' => 1], $data);

        return back()->with('success', 'Pengaturan website disimpan.');
    }

    public function conditions()
    {
        return view('manajer.conditions', [
            'water' => WaterCondition::latest('id')->first(),
            'density' => VisitorDensity::latest('id')->first(),
        ]);
    }

    public function updateConditions(Request $request)
    {
        $data = $request->validate([
            'water_level' => ['required', Rule::in(array_keys(Labels::LEVELS))],
            'flow' => 'nullable|numeric|min:0|max:99999999.99',
            'weather' => 'nullable|string|max:100',
            'water_note' => 'nullable|string|max:1000',
            'density_level' => ['required', Rule::in(array_keys(Labels::LEVELS))],
            'visitors' => 'nullable|integer|min:0|max:1000000',
            'capacity' => 'nullable|integer|min:1|max:1000000',
            'density_note' => 'nullable|string|max:1000',
        ]);
        DB::transaction(function () use ($data, $request) {
            WaterCondition::create([
                'user_id' => $request->user()->id, 'level' => $data['water_level'],
                'flow' => $data['flow'] ?? null, 'weather' => $data['weather'] ?? null, 'note' => $data['water_note'] ?? null,
            ]);
            VisitorDensity::create([
                'user_id' => $request->user()->id, 'level' => $data['density_level'],
                'visitors' => $data['visitors'] ?? null, 'capacity' => $data['capacity'] ?? null, 'note' => $data['density_note'] ?? null,
            ]);
        });

        return back()->with('success', 'Kondisi terbaru sudah dipublikasikan.');
    }
}
