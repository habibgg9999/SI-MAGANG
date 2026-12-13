<?php

namespace App\Http\Controllers;

use App\Models\ApplicationStatusLog;
use App\Models\Company;
use App\Models\Group;
use App\Models\InternshipApplication;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class CompanyController extends Controller
{
    /**
     * Tampilkan radar kuota instansi (katalog & pencarian).
     */
    public function index(Request $request): View
    {
        // 1. Ambil data instansi aktif dan sudah disetujui koordinator
        $query = Company::query()
            ->active()
            ->approved()
            ->withQuotaCounts();

        // 2. Filter & Pencarian
        $filters = [
            'search' => $request->query('search'),
            'type'   => $request->query('type'),
            'city'   => $request->query('city'),
            'field'  => $request->query('field'),
            'status' => $request->query('status'),
            'sort'   => $request->query('sort', 'quota_asc'),
        ];

        $query->filter($filters);

        // Subquery SQL konsisten dengan Company::withQuotaCounts() (menyertakan 'diterima' + 'selesai' dalam periode aktif)
        $activePeriod = \App\Models\InternshipPeriod::currentActive();
        $acceptedSubBuilder = DB::table('group_members as gm')
            ->selectRaw('COALESCE(COUNT(DISTINCT gm.id), 0)')
            ->join('internship_applications as ia', 'ia.group_id', '=', 'gm.group_id')
            ->whereColumn('ia.company_id', 'companies.id')
            ->where('gm.status', 'aktif');
        Company::applyAcceptedQuotaStatusFilter($acceptedSubBuilder, $activePeriod, 'ia');
        $acceptedSql = '(' . $acceptedSubBuilder->toSql() . ')';
        $acceptedBindings = $acceptedSubBuilder->getBindings();

        // Filter Traffic Light status
        if (!empty($filters['status']) && in_array($filters['status'], ['green', 'yellow', 'red'])) {
            if ($filters['status'] === 'green') {
                $query->whereRaw("(quota > 0 AND ({$acceptedSql} * 1.0 / NULLIF(quota, 0)) < 0.5)", $acceptedBindings);
            } elseif ($filters['status'] === 'yellow') {
                $query->whereRaw("(quota > 0 AND ({$acceptedSql} * 1.0 / NULLIF(quota, 0)) >= 0.5 AND ({$acceptedSql} * 1.0 / NULLIF(quota, 0)) < 0.9)", array_merge($acceptedBindings, $acceptedBindings));
            } elseif ($filters['status'] === 'red') {
                $query->whereRaw("(quota <= 0 OR ({$acceptedSql} * 1.0 / NULLIF(quota, 0)) >= 0.9)", $acceptedBindings);
            }
        }

        // Sorting
        switch ($filters['sort']) {
            case 'quota_desc':
                // Persentase terisi tertinggi (paling penuh)
                $query->orderByRaw("({$acceptedSql} * 1.0 / NULLIF(quota, 0)) DESC", $acceptedBindings);
                break;
            case 'name_asc':
                $query->orderBy('name', 'asc');
                break;
            case 'name_desc':
                $query->orderBy('name', 'desc');
                break;
            case 'quota_count_desc':
                $query->orderBy('quota', 'desc');
                break;
            case 'quota_asc':
            default:
                // Persentase terisi terendah (paling banyak peluang)
                $query->orderByRaw("({$acceptedSql} * 1.0 / NULLIF(quota, 0)) ASC", $acceptedBindings)
                      ->orderBy('quota', 'desc');
                break;
        }

        $companies = $query->paginate(9)->withQueryString();

        // 3. Statistik Ringkasan Radar untuk Header Dashboard
        $allActiveCompanies = Company::active()->approved()->withQuotaCounts()->get();
        $totalCompanies = $allActiveCompanies->count();
        $totalQuota = $allActiveCompanies->sum('quota');
        $totalAcceptedMembers = $allActiveCompanies->sum('accepted_members_count');
        $totalPendingMembers = $allActiveCompanies->sum('pending_members_count');

        $greenCount = $allActiveCompanies->filter(fn($c) => $c->quota_status['level'] === 'green')->count();
        $yellowCount = $allActiveCompanies->filter(fn($c) => $c->quota_status['level'] === 'yellow')->count();
        $redCount = $allActiveCompanies->filter(fn($c) => $c->quota_status['level'] === 'red')->count();

        // 4. Opsi filter dropdown
        $cities = Company::active()->approved()->whereNotNull('city')->distinct()->pluck('city')->sort()->values();
        $fields = Company::active()->approved()->whereNotNull('field')->distinct()->pluck('field')->sort()->values();
        $types = ['pemerintah', 'swasta', 'BUMN', 'NGO'];

        // 5. Data user yang sedang login & kelompok yang dipimpin (untuk opsi pendaftaran cepat)
        $currentUser = Auth::user();
        $ledGroups = $currentUser ? $currentUser->ledGroups()->where('is_active', true)->with('activeMembers')->get() : collect();

        return view('companies.index', compact(
            'companies',
            'filters',
            'totalCompanies',
            'totalQuota',
            'totalAcceptedMembers',
            'totalPendingMembers',
            'greenCount',
            'yellowCount',
            'redCount',
            'cities',
            'fields',
            'types',
            'currentUser',
            'ledGroups'
        ));
    }

    /**
     * Tampilkan detail instansi dan daftar kelompok pelamar.
     */
    public function show(Company $company): View
    {
        abort_if(!$company->is_active || !$company->is_approved, 404, 'Instansi tidak ditemukan atau belum aktif.');

        // Eager load riwayat pengajuan beserta kelompok, anggota kelompok, dan status logs
        $company->load([
            'applications' => function ($q) {
                $q->with([
                    'group.leader',
                    'group.activeMembers.user',
                    'statusLogs.changedBy' => fn($q) => $q->select('id', 'name', 'role'),
                ])->latest('applied_at');
            },
            'requestedBy',
        ]);

        // Pisahkan daftar kelompok berdasarkan status (sertakan 'selesai' dalam daftar diterima)
        $acceptedApplications = $company->applications->whereIn('status', ['diterima', 'selesai']);
        $pendingApplications = $company->applications->where('status', 'menunggu');
        $otherApplications = $company->applications->whereIn('status', ['ditolak', 'dibatalkan']);

        // Data ketua kelompok & izin pengajuan
        $currentUser = Auth::user();
        $ledGroups = $currentUser ? $currentUser->ledGroups()->where('is_active', true)->with('activeMembers')->get() : collect();

        // Cek apakah kelompok yang dipimpin sudah pernah mendaftar di instansi ini
        $existingApplication = null;
        if ($currentUser && $ledGroups->isNotEmpty()) {
            $existingApplication = InternshipApplication::whereIn('group_id', $ledGroups->pluck('id'))
                ->where('company_id', $company->id)
                ->whereIn('status', ['menunggu', 'diterima'])
                ->first();
        }

        return view('companies.show', compact(
            'company',
            'acceptedApplications',
            'pendingApplications',
            'otherApplications',
            'currentUser',
            'ledGroups',
            'existingApplication'
        ));
    }
}
