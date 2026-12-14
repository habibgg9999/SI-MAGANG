<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminAuditLog;
use App\Models\Company;
use App\Models\InternshipPeriod;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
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
        $endRules = ['nullable', 'date'];
        if ($request->filled('internship_start')) {
            $endRules[] = 'after_or_equal:internship_start';
        }

        $validated = $request->validate([
            'name'               => ['required', 'string', 'max:150'],
            'academic_year'      => ['nullable', 'string', 'max:30'],
            'registration_start' => ['required', 'date'],
            'registration_end'   => ['required', 'date', 'after_or_equal:registration_start'],
            'internship_start'   => ['nullable', 'date'],
            'internship_end'     => $endRules,
            'min_semester'       => ['required', 'integer', 'min:1', 'max:14'],
            'is_active'          => ['nullable', 'boolean'],
        ]);

        $activate = $request->boolean('is_active');
        $period = DB::transaction(function () use ($activate, $validated) {
            if ($activate) {
                InternshipPeriod::query()->lockForUpdate()->get();
                InternshipPeriod::query()->update(['is_active' => false]);
            }

            return InternshipPeriod::create([
                'name'               => $validated['name'],
                'academic_year'      => $validated['academic_year'] ?? null,
                'registration_start' => $validated['registration_start'],
                'registration_end'   => $validated['registration_end'],
                'internship_start'   => $validated['internship_start'] ?? null,
                'internship_end'     => $validated['internship_end'] ?? null,
                'min_sks'            => 0,
                'min_semester'       => $validated['min_semester'],
                'is_active'          => $activate,
            ]);
        }, 5);

        if ($activate) {
            $this->syncCompanyOccupiedSlots();
        }

        AdminAuditLog::record('period.created', "Menambahkan periode magang '{$period->name}'.", $period);

        return redirect()->route('admin.periods.index')
            ->with('success', "Periode magang '{$validated['name']}' berhasil ditambahkan.");
    }

    public function activate(InternshipPeriod $period): RedirectResponse
    {
        DB::transaction(function () use ($period) {
            InternshipPeriod::query()->lockForUpdate()->get();
            InternshipPeriod::query()->update(['is_active' => false]);
            InternshipPeriod::where('id', $period->id)->update(['is_active' => true]);
        }, 5);

        $this->syncCompanyOccupiedSlots();

        AdminAuditLog::record('period.activated', "Mengaktifkan periode magang '{$period->name}'.", $period);

        return back()->with('success', "Periode '{$period->name}' kini menjadi periode aktif dan proyeksi kuota instansi telah disinkronkan.");
    }

    public function destroy(InternshipPeriod $period): RedirectResponse
    {
        $errorMessage = null;
        $name = $period->name;
        $periodId = $period->id;

        DB::transaction(function () use ($period, &$errorMessage, &$name): void {
            $lockedPeriod = InternshipPeriod::where('id', $period->id)->lockForUpdate()->firstOrFail();
            if ($lockedPeriod->is_active) {
                $errorMessage = 'Periode aktif tidak dapat dihapus.';
                return;
            }
            $name = $lockedPeriod->name;
            $lockedPeriod->delete();
        }, 5);

        if ($errorMessage !== null) {
            return back()->with('error', $errorMessage);
        }

        AdminAuditLog::record('period.deleted', "Menghapus periode magang '{$name}'.", null, ['period_id' => $periodId]);
        return back()->with('success', 'Periode magang berhasil dihapus.');
    }

    private function syncCompanyOccupiedSlots(): void
    {
        Company::query()->select('id')->chunkById(100, function ($companies): void {
            foreach ($companies as $company) {
                Company::where('id', $company->id)->update([
                    'occupied_slots' => Company::countActiveQuotaMembers($company->id),
                ]);
            }
        });
    }
}
