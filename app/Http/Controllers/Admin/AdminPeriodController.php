<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminAuditLog;
use App\Models\InternshipPeriod;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminPeriodController extends Controller
{
    public function index(): View
    {
        $periods = InternshipPeriod::orderByDesc('is_active')
            ->orderByDesc('registration_start')
            ->paginate(10);

        return view('admin.periods.index', compact('periods'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name'               => ['required', 'string', 'max:150'],
            'academic_year'      => ['nullable', 'string', 'max:30'],
            'registration_start' => ['required', 'date'],
            'registration_end'   => ['required', 'date', 'after_or_equal:registration_start'],
            'internship_start'   => ['nullable', 'date'],
            'internship_end'     => ['nullable', 'date', 'after_or_equal:internship_start'],
            'min_sks'            => ['required', 'integer', 'min:0', 'max:160'],
            'min_semester'       => ['required', 'integer', 'min:1', 'max:14'],
            'is_active'          => ['nullable', 'boolean'],
        ]);

        if ($request->boolean('is_active')) {
            InternshipPeriod::query()->update(['is_active' => false]);
        }

        $period = InternshipPeriod::create([
            'name'               => $validated['name'],
            'academic_year'      => $validated['academic_year'] ?? null,
            'registration_start' => $validated['registration_start'],
            'registration_end'   => $validated['registration_end'],
            'internship_start'   => $validated['internship_start'] ?? null,
            'internship_end'     => $validated['internship_end'] ?? null,
            'min_sks'            => $validated['min_sks'],
            'min_semester'       => $validated['min_semester'],
            'is_active'          => $request->boolean('is_active'),
        ]);

        AdminAuditLog::record('period.created', "Menambahkan periode magang '{$period->name}'.", $period);

        return redirect()->route('admin.periods.index')
            ->with('success', "Periode magang '{$validated['name']}' berhasil ditambahkan.");
    }

    public function activate(InternshipPeriod $period): RedirectResponse
    {
        InternshipPeriod::query()->update(['is_active' => false]);
        $period->update(['is_active' => true]);

        AdminAuditLog::record('period.activated', "Mengaktifkan periode magang '{$period->name}'.", $period);

        return back()->with('success', "Periode '{$period->name}' kini menjadi periode aktif.");
    }

    public function destroy(InternshipPeriod $period): RedirectResponse
    {
        if ($period->is_active) {
            return back()->with('error', 'Periode aktif tidak dapat dihapus.');
        }

        $name = $period->name;
        $periodId = $period->id;
        $period->delete();
        AdminAuditLog::record('period.deleted', "Menghapus periode magang '{$name}'.", null, ['period_id' => $periodId]);
        return back()->with('success', 'Periode magang berhasil dihapus.');
    }
}
