<?php

namespace App\Http\Controllers;

use App\Models\Group;
use App\Models\GroupMember;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class GroupController extends Controller
{
    /**
     * Dashboard daftar kelompok magang.
     */
    public function index(Request $request): View
    {
        $currentUser = Auth::user();
        $myGroup = $currentUser ? $currentUser->currentActiveGroup() : null;

        $search = $request->query('search');
        $filterStatus = $request->query('status'); // open, full
        $filterProdi = $request->query('prodi');

        $query = Group::query()
            ->active()
            ->with(['leader', 'activeMembers.user', 'latestApplication.company']);

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%")
                  ->orWhereHas('leader', function ($sub) use ($search) {
                      $sub->where('name', 'like', "%{$search}%");
                  });
            });
        }

        if ($filterProdi) {
            $query->whereHas('leader', fn($q) => $q->where('prodi', $filterProdi));
        }

        if ($filterStatus === 'open') {
            $query->open();
        } elseif ($filterStatus === 'full') {
            $query->where(function ($q) {
                $q->where('is_open', false)
                    ->orWhereHas('applications', fn ($a) => $a->whereIn('status', ['menunggu', 'diterima', 'selesai']))
                    ->orWhereRaw('(SELECT COUNT(*) FROM group_members gm WHERE gm.group_id = groups.id AND gm.status = ?) >= groups.max_members', ['aktif']);
            });
        }

        $groups = $query->latest()->paginate(9)->withQueryString();
        $openGroupsCount = Group::open()->count();
        $availableProdis = User::where('role', 'mahasiswa')
            ->whereNotNull('prodi')
            ->where('prodi', '!=', '')
            ->distinct()
            ->orderBy('prodi')
            ->pluck('prodi');

        return view('groups.index', compact('groups', 'myGroup', 'currentUser', 'search', 'filterStatus', 'filterProdi', 'availableProdis', 'openGroupsCount'));
    }

    /**
     * Form buat kelompok baru.
     */
    public function create(): View|RedirectResponse
    {
        $user = Auth::user();

        if (!$user) {
            return redirect()->route('login')
                ->with('error', 'Silakan masuk/login terlebih dahulu untuk membuat kelompok.');
        }

        // VALIDASI: Mahasiswa yang sudah tergabung dalam kelompok aktif tidak dapat membuat kelompok baru
        if ($user->hasActiveGroup()) {
            $activeGroup = $user->currentActiveGroup();
            return redirect()->route('groups.show', $activeGroup)
                ->with('error', "Anda sudah tergabung dalam kelompok aktif '{$activeGroup->name}'. Mahasiswa tidak dapat membuat kelompok baru sebelum keluar dari kelompok saat ini.");
        }

        $assignedUserIds = GroupMember::where('status', 'aktif')
            ->whereHas('group', fn ($q) => $q->where('is_active', true))
            ->pluck('user_id');

        $availableStudents = User::where('role', 'mahasiswa')
            ->where('id', '!=', $user->id)
            ->whereNotIn('id', $assignedUserIds)
            ->when(filled($user->prodi), fn ($q) => $q->where('prodi', $user->prodi))
            ->when(filled($user->angkatan), fn ($q) => $q->where('angkatan', $user->angkatan))
            ->select('id', 'name', 'nim', 'email', 'prodi', 'angkatan')
            ->orderBy('name')
            ->get();

        return view('groups.create', compact('user', 'availableStudents'));
    }

    /**
     * Simpan kelompok baru dan jadikan pembuat sebagai Ketua Kelompok aktif.
     */
    public function store(Request $request): RedirectResponse
    {
        $user = Auth::user();
        if (!$user) {
            return redirect()->route('groups.index')
                ->with('error', 'Silakan login terlebih dahulu.');
        }

        // VALIDASI: Mahasiswa yang sudah tergabung dalam kelompok aktif TIDAK BISA membuat kelompok
        if ($user->hasActiveGroup()) {
            return redirect()->route('groups.index')
                ->with('error', 'Mahasiswa yang sudah tergabung dalam kelompok aktif tidak dapat membuat kelompok baru.');
        }

        $validated = $request->validate([
            'name'                 => ['required', 'string', 'max:100', 'unique:groups,name'],
            'max_members'          => ['required', 'integer', 'min:1', 'max:10'],
            'description'          => ['nullable', 'string', 'max:1000'],
            'member_identifiers'   => ['nullable', 'array'],
            'member_identifiers.*' => ['string', 'max:150'],
        ], [
            'name.unique' => 'Nama kelompok sudah digunakan, silakan pilih nama kelompok lain.',
            'max_members.min' => 'Batas minimal anggota adalah 1 mahasiswa.',
            'max_members.max' => 'Batas maksimal anggota adalah 10 mahasiswa.',
        ]);

        $invitedCount = 0;

        $group = DB::transaction(function () use ($validated, $user, &$invitedCount) {
            $maxMembers = (int) ($validated['max_members'] ?? 5);

            $group = Group::create([
                'name' => $validated['name'],
                'leader_id' => $user->id,
                'max_members' => $maxMembers,
                'is_open' => $maxMembers > 1,
                'description' => $validated['description'] ?? null,
                'is_active' => true,
            ]);

            // DDD Pilar 3: Lewati Aggregate Root - controller dilarang langsung memanggil GroupMember::create()
            $aggregate = \App\Domain\GroupAggregate::for($group);
            $aggregate->addMember($user);

            $invitedUserIds = [];
            foreach ($validated['member_identifiers'] ?? [] as $identifier) {
                $identifier = trim($identifier);
                if (!$identifier) {
                    continue;
                }
                $invited = User::where('role', 'mahasiswa')
                    ->where('id', '!=', $user->id)
                    ->where(fn($q) => $q->where('nim', $identifier)->orWhere('email', $identifier))
                    ->first();

                if ($invited && !in_array($invited->id, $invitedUserIds, true)) {
                    // Validasi wajib 1 Prodi & 1 Angkatan dengan Ketua Kelompok
                    \App\Domain\GroupAggregate::assertSameCohort($user, $invited, 'member_identifiers');

                    if (!$invited->hasActiveGroup() && $maxMembers > 1) {
                        \App\Models\AppNotification::create([
                            'user_id'    => $invited->id,
                            'title'      => 'Undangan Bergabung Kelompok',
                            'message'    => "{$user->name} mengundang Anda bergabung ke kelompok '{$group->name}'.",
                            'type'       => 'group_invite',
                            'action_url' => route('groups.show', $group),
                        ]);
                        $invitedUserIds[] = $invited->id;
                        $invitedCount++;
                    }
                }
            }

            return $group;
        });

        $inviteMsg = $invitedCount > 0
            ? " {$invitedCount} undangan notifikasi telah dikirim kepada calon anggota."
            : '';

        return redirect()->route('groups.show', $group)
            ->with('success', "Kelompok '{$group->name}' berhasil dibuat! Anda otomatis terdaftar sebagai Ketua Kelompok.{$inviteMsg}");
    }

    /**
     * Dashboard detail kelompok & manajemen anggota.
     */
    public function show(Group $group): View
    {
        $currentUser = Auth::user();
        if (!$group->is_active && (!$currentUser || !$currentUser->hasAdminAccess())) {
            abort(404, 'Kelompok ini sudah tidak aktif atau telah dibubarkan.');
        }

        $group->load([
            'leader.initialDocument',
            'activeMembers.user.initialDocument',
            'members.user',
            'applications' => function ($q) {
                $q->with([
                    'company',
                    'report',
                    'reports.user',
                    'statusLogs.changedBy' => fn($q) => $q->select('id', 'name', 'role'),
                ])->latest('applied_at');
            },
        ]);

        $isLeader = $currentUser && (int) $currentUser->id === (int) $group->leader_id;
        $isMember = $currentUser && $group->activeMembers->contains('user_id', $currentUser->id);
        $canJoin = $group->is_active && $currentUser && $currentUser->isMahasiswa() && !$currentUser->hasActiveGroup() && $group->canAcceptMoreMembers();

        // Ambil daftar mahasiswa yang belum memiliki kelompok aktif & sesuai Prodi + Angkatan Ketua
        $availableStudents = collect();
        if ($isLeader && !$group->isFull()) {
            $leader = $group->leader;
            $assignedUserIds = GroupMember::where('status', 'aktif')
                ->whereHas('group', fn ($q) => $q->where('is_active', true))
                ->pluck('user_id');
            $availableStudents = User::where('role', 'mahasiswa')
                ->where('id', '!=', $group->leader_id)
                ->whereNotIn('id', $assignedUserIds)
                ->when(filled($leader?->prodi), fn ($q) => $q->where('prodi', $leader->prodi))
                ->when(filled($leader?->angkatan), fn ($q) => $q->where('angkatan', $leader->angkatan))
                ->orderBy('name')
                ->get(['id', 'name', 'nim', 'prodi', 'angkatan', 'email']);
        }

        // Cek pengajuan yang aktif
        $pendingApp = $group->pendingApplication();
        $acceptedApp = $group->acceptedApplication();

        return view('groups.show', compact(
            'group',
            'currentUser',
            'isLeader',
            'isMember',
            'canJoin',
            'availableStudents',
            'pendingApp',
            'acceptedApp'
        ));
    }

    /**
     * Tambah anggota ke dalam kelompok (Khusus Ketua Kelompok).
     * Dilindungi DDD Aggregate Root dari Ghost Quota & Phantom Member.
     */
    public function addMember(Request $request, Group $group): RedirectResponse
    {
        $currentUser = Auth::user();

        // Validasi otorisasi ketua & status aktif kelompok
        if (!$group->is_active) {
            return redirect()->route('groups.index')
                ->with('error', "Kelompok '{$group->name}' sudah tidak aktif dan tidak dapat mengundang anggota baru.");
        }

        if (!$currentUser || (int) $currentUser->id !== (int) $group->leader_id) {
            return redirect()->route('groups.show', $group)
                ->with('error', 'Hanya Ketua Kelompok yang berhak menambahkan anggota.');
        }

        $validated = $request->validate([
            'user_id' => ['required', 'exists:users,id'],
        ]);

        try {
            $targetUser = User::findOrFail($validated['user_id']);

            if (!$targetUser->isMahasiswa()) {
                return redirect()->route('groups.show', $group)
                    ->with('error', 'Hanya pengguna dengan peran Mahasiswa yang dapat diundang ke dalam kelompok.');
            }

            // Validasi aturan 1 Prodi & 1 Angkatan dengan Ketua Kelompok
            \App\Domain\GroupAggregate::assertSameCohort($group->leader ?? $currentUser, $targetUser);

            if ($group->hasBlockingApplication()) {
                return redirect()->route('groups.show', $group)
                    ->with('error', "Kelompok '{$group->name}' sedang memiliki pengajuan magang aktif (Menunggu/Diterima/Selesai). Susunan anggota terkunci.");
            }

            if ($group->activeMembers()->count() >= $group->max_members) {
                return redirect()->route('groups.show', $group)
                    ->with('error', "Kuota anggota kelompok '{$group->name}' sudah penuh ({$group->max_members} orang).");
            }

            if ($targetUser->hasActiveGroup()) {
                return redirect()->route('groups.show', $group)
                    ->with('error', "Mahasiswa '{$targetUser->name}' sudah tergabung dalam kelompok aktif lain.");
            }

            $actionUrl = route('groups.show', $group);
            $alreadyInvited = \App\Models\AppNotification::where('user_id', $targetUser->id)
                ->where('type', 'group_invite')
                ->where('action_url', $actionUrl)
                ->whereNull('read_at')
                ->exists();

            if ($alreadyInvited) {
                return redirect()->route('groups.show', $group)
                    ->with('error', "Undangan sudah dikirim ke '{$targetUser->name}' dan sedang menunggu persetujuan.");
            }

            \App\Models\AppNotification::create([
                'user_id' => $targetUser->id,
                'title' => 'Undangan Bergabung Kelompok',
                'message' => "{$currentUser->name} mengundang Anda bergabung ke kelompok '{$group->name}'.",
                'type' => 'group_invite',
                'action_url' => $actionUrl,
            ]);

            return redirect()->route('groups.show', $group)
                ->with('success', "Undangan bergabung telah dikirim ke '{$targetUser->name}'. Mahasiswa akan masuk ke kelompok setelah menyetujui notifikasi.");
        } catch (\Illuminate\Validation\ValidationException $e) {
            $firstError = collect($e->errors())->flatten()->first();
            return redirect()->route('groups.show', $group)
                ->withErrors($e->errors())
                ->with('error', $firstError);
        }
    }

    /**
     * Keluarkan anggota dari kelompok (Oleh Ketua atau Keluar Mandiri).
     * Dilindungi dari rusaknya kuota instansi yang sudah diterima (Ghost Quota) via Aggregate.
     */
    public function removeMember(Group $group, User $user): RedirectResponse
    {
        $currentUser = Auth::user();
        if (!$currentUser) {
            return redirect()->route('groups.show', $group)->with('error', 'Silakan login terlebih dahulu.');
        }

        try {
            \App\Domain\GroupAggregate::for($group)->removeMember($user, $currentUser);
            $isSelf = $currentUser->id === $user->id;
            $msg = $isSelf 
                ? "Anda telah berhasil keluar dari kelompok {$group->name}." 
                : "Anggota '{$user->name}' telah dikeluarkan dari kelompok.";

            return redirect()->route('groups.show', $group)->with('success', $msg);
        } catch (\Illuminate\Validation\ValidationException $e) {
            $firstError = collect($e->errors())->flatten()->first();
            return redirect()->route('groups.show', $group)
                ->withErrors($e->errors())
                ->with('error', $firstError);
        }
    }

    /**
     * Gabung mandiri ke kelompok yang membuka pendaftaran (is_open = true).
     * Dilindungi Pessimistic Locking & Domain Invariant via GroupAggregate.
     */
    public function join(Group $group): RedirectResponse
    {
        $user = Auth::user();
        if (!$user) {
            return redirect()->route('groups.show', $group)->with('error', 'Silakan login terlebih dahulu.');
        }

        try {
            \App\Domain\GroupAggregate::for($group)->addMember($user, requireOpen: true);

            return redirect()->route('groups.show', $group)
                ->with('success', "Selamat! Anda berhasil bergabung ke kelompok {$group->name}.");
        } catch (\Illuminate\Validation\ValidationException $e) {
            $firstError = collect($e->errors())->flatten()->first();
            return redirect()->route('groups.show', $group)
                ->withErrors($e->errors())
                ->with('error', $firstError);
        }
    }

    /**
     * Buka / Tutup pendaftaran anggota baru (Khusus Ketua).
     */
    public function toggleOpen(Group $group): RedirectResponse
    {
        $currentUser = Auth::user();
        if (!$group->is_active) {
            return redirect()->route('groups.index')
                ->with('error', "Kelompok '{$group->name}' sudah tidak aktif dan status rekrutmennya tidak dapat diubah.");
        }

        if (!$currentUser || (int) $currentUser->id !== (int) $group->leader_id) {
            return redirect()->route('groups.show', $group)
                ->with('error', 'Hanya Ketua Kelompok yang dapat mengatur status pendaftaran anggota.');
        }

        $targetOpen = !$group->is_open;
        if ($targetOpen) {
            if ($group->isFull()) {
                return redirect()->route('groups.show', $group)
                    ->with('error', "Kuota anggota kelompok '{$group->name}' sudah penuh ({$group->max_members} orang).");
            }
            if ($group->hasBlockingApplication()) {
                return redirect()->route('groups.show', $group)
                    ->with('error', 'Rekrutmen tidak dapat dibuka saat kelompok memiliki pengajuan berstatus Menunggu, Diterima, atau Selesai.');
            }
        }

        $group->update(['is_open' => $targetOpen]);
        $statusStr = $group->is_open ? 'TERBUKA untuk anggota baru' : 'DITUTUP untuk anggota baru';

        return redirect()->route('groups.show', $group)
            ->with('success', "Status rekrutmen kelompok diubah menjadi: {$statusStr}.");
    }

    /**
     * Serahkan kepemimpinan kelompok ke anggota aktif lain (Khusus Ketua).
     */
    public function transferLeader(Group $group, User $user): RedirectResponse
    {
        $currentUser = Auth::user();
        if (!$currentUser) {
            return redirect()->route('login')->with('error', 'Silakan login terlebih dahulu.');
        }

        try {
            \App\Domain\GroupAggregate::for($group)->transferLeadership($user, $currentUser);

            return redirect()->route('groups.show', $group)
                ->with('success', "Kepemimpinan kelompok '{$group->name}' telah diserahkan kepada {$user->name}.");
        } catch (\Illuminate\Validation\ValidationException $e) {
            $firstError = collect($e->errors())->flatten()->first();
            return redirect()->route('groups.show', $group)
                ->withErrors($e->errors())
                ->with('error', $firstError);
        }
    }

    /**
     * Bubarkan kelompok (Khusus Ketua, saat tidak memiliki pengajuan aktif).
     */
    public function dissolve(Group $group): RedirectResponse
    {
        $currentUser = Auth::user();
        if (!$currentUser) {
            return redirect()->route('login')->with('error', 'Silakan login terlebih dahulu.');
        }

        try {
            \App\Domain\GroupAggregate::for($group)->dissolve($currentUser);

            return redirect()->route('groups.index')
                ->with('success', "Kelompok '{$group->name}' berhasil dibubarkan. Anda sekarang dapat membuat atau bergabung ke kelompok lain.");
        } catch (\Illuminate\Validation\ValidationException $e) {
            $firstError = collect($e->errors())->flatten()->first();
            return redirect()->route('groups.show', $group)
                ->withErrors($e->errors())
                ->with('error', $firstError);
        }
    }
}
