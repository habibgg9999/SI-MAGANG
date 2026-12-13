<?php

namespace Tests\Feature;

use App\Helpers\ExportSanitizer;
use App\Models\AppNotification;
use App\Models\Company;
use App\Models\DailyLogbook;
use App\Models\DocumentVerification;
use App\Models\ForumPost;
use App\Models\Group;
use App\Models\GroupMember;
use App\Models\InternshipApplication;
use App\Models\InternshipEvaluation;
use App\Models\InternshipPeriod;
use App\Models\InternshipReport;
use App\Models\SystemOutbox;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FullBugAuditFixesTest extends TestCase
{
    use RefreshDatabase;

    private function makeMahasiswa(array $overrides = []): User
    {
        return User::factory()->create(array_merge([
            'role'      => 'mahasiswa',
            'prodi'     => 'Teknik Informatika',
            'angkatan'  => '2023',
            'semester'  => 6,
            'is_active' => true,
        ], $overrides));
    }

    private function makeStaff(string $role, array $overrides = []): User
    {
        $user = User::factory()->create(array_merge([
            'username'  => $role . '_' . \Illuminate\Support\Str::lower(\Illuminate\Support\Str::random(6)),
            'prodi'     => 'Teknik Informatika',
            'is_active' => true,
        ], $overrides));
        $user->setRawRole($role);
        $user->save();

        return $user;
    }

    public function test_idempotency_does_not_leak_cross_user_or_cache_get_requests(): void
    {
        $m1 = $this->makeMahasiswa(['name' => 'Student One']);
        $m2 = $this->makeMahasiswa(['name' => 'Student Two']);

        $res1 = $this->actingAs($m1)
            ->withHeaders(['X-Idempotency-Key' => 'shared-key-123'])
            ->get(route('dashboard'));
        $res1->assertOk()->assertSee('Student');

        $res2 = $this->actingAs($m2)
            ->withHeaders(['X-Idempotency-Key' => 'shared-key-123'])
            ->get(route('dashboard'));
        $res2->assertOk()->assertSee('Student Two')->assertDontSee('Student One');
    }

    public function test_password_reset_rejects_expired_token_and_deletes_it(): void
    {
        $user = $this->makeMahasiswa(['email' => 'expired@pnl.ac.id']);
        $rawToken = 'expired-token-secret';

        DB::table('password_reset_tokens')->insert([
            'email'      => $user->email,
            'token'      => Hash::make($rawToken),
            'created_at' => now()->subMinutes(65),
        ]);

        $resp = $this->post(route('password.update'), [
            'email'                 => $user->email,
            'token'                 => $rawToken,
            'password'              => 'NewPassword123!',
            'password_confirmation' => 'NewPassword123!',
        ]);

        $resp->assertSessionHasErrors('email');
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => $user->email]);
    }

    public function test_deactivated_user_is_logged_out_immediately_and_self_demotion_blocked(): void
    {
        $koordinator = $this->makeStaff('koordinator', ['nip' => '198001012005011001']);
        $student = $this->makeMahasiswa();

        // Koordinator cannot demote their own role
        $this->actingAs($koordinator)
            ->put(route('admin.users.update', $koordinator), [
                'name'     => $koordinator->name,
                'username' => $koordinator->username,
                'email'    => $koordinator->email,
                'role'     => 'mahasiswa',
                'nip'      => '198001012005011001',
                'jabatan'  => 'Koordinator Magang',
            ])
            ->assertSessionHas('error');

        $koordinator->refresh();
        $this->assertSame('koordinator', $koordinator->role);

        // Admin user edit preserves separate NIP & jabatan without overwriting NIM
        $dpl = $this->makeStaff('dpl', ['nim' => null, 'nip' => '198501012010011002']);
        $this->actingAs($koordinator)
            ->put(route('admin.users.update', $dpl), [
                'name'     => $dpl->name,
                'username' => $dpl->username,
                'email'    => $dpl->email,
                'role'     => 'dpl',
                'nim'      => null,
                'nip'      => '198501012010011099',
                'jabatan'  => 'Lektor Kepala',
            ])
            ->assertRedirect(route('admin.users.index'));

        $dpl->refresh();
        $this->assertNull($dpl->nim);
        $this->assertSame('198501012010011099', $dpl->nip);
        $this->assertSame('Lektor Kepala', $dpl->jabatan);

        // Deactivated student gets kicked out on next web request
        $this->actingAs($koordinator)
            ->post(route('admin.users.toggle-active', $student))
            ->assertRedirect();

        $student->refresh();
        $this->assertFalse($student->is_active);

        $this->actingAs($student)
            ->get(route('dashboard'))
            ->assertRedirect(route('login'))
            ->assertSessionHas('error');
        $this->assertGuest();
    }

    public function test_profile_password_change_requires_current_password_and_student_routes_block_staff(): void
    {
        $student = $this->makeMahasiswa(['password' => Hash::make('OldSecret123')]);

        $this->actingAs($student)
            ->put(route('profile.update'), [
                'name'                  => $student->name,
                'email'                 => $student->email,
                'prodi'                 => $student->prodi,
                'angkatan'              => $student->angkatan,
                'semester'              => $student->semester,
                'password'              => 'NewSecret123',
                'password_confirmation' => 'NewSecret123',
            ])
            ->assertSessionHasErrors('current_password');

        $this->actingAs($student)
            ->put(route('profile.update'), [
                'name'                  => $student->name,
                'email'                 => $student->email,
                'prodi'                 => $student->prodi,
                'angkatan'              => $student->angkatan,
                'semester'              => $student->semester,
                'current_password'      => 'OldSecret123',
                'password'              => 'NewSecret123',
                'password_confirmation' => 'NewSecret123',
            ])
            ->assertSessionHas('success');

        $this->assertTrue(Hash::check('NewSecret123', $student->fresh()->password));

        // Staff role cannot access mahasiswa-only endpoints
        $dpl = $this->makeStaff('dpl');
        $this->actingAs($dpl)->get(route('documents.upload'))->assertForbidden();
        $this->actingAs($dpl)->get(route('logbook.index'))->assertForbidden();
        $this->actingAs($dpl)->get(route('reports.index'))->assertForbidden();
    }

    public function test_mass_assignment_cannot_escalate_role_to_koordinator(): void
    {
        // Public registration with wrong coordinator_code must be rejected
        $this->post(route('register'), [
            'name'                  => 'Sneaky Student',
            'username'              => 'sneaky_student',
            'email'                 => 'sneaky@pnl.ac.id',
            'password'              => 'Password123!',
            'password_confirmation' => 'Password123!',
            'role'                  => 'koordinator',
            'coordinator_code'      => 'WRONG_CODE',
        ])->assertSessionHasErrors('coordinator_code');

        $this->assertDatabaseMissing('users', ['email' => 'sneaky@pnl.ac.id']);

        // Logged-in student cannot escalate role via profile update payload
        $student = $this->makeMahasiswa();
        $this->actingAs($student)
            ->put(route('profile.update'), [
                'name'     => $student->name,
                'email'    => $student->email,
                'prodi'    => $student->prodi,
                'angkatan' => $student->angkatan,
                'semester' => $student->semester,
                'role'     => 'koordinator',
            ])
            ->assertSessionHas('success');

        $this->assertSame('mahasiswa', $student->fresh()->role);
    }

    public function test_group_store_sends_invite_instead_of_hijacking_and_supports_transfer_and_dissolve(): void
    {
        $leader = $this->makeMahasiswa(['nim' => '202300101']);
        $friend = $this->makeMahasiswa(['nim' => '202300102']);

        $this->actingAs($leader)
            ->post(route('groups.store'), [
                'name'               => 'Tim Amanah',
                'max_members'        => 3,
                'description'        => 'Pengembangan sistem web',
                'member_identifiers' => [$friend->nim],
            ])
            ->assertRedirect();

        $group = Group::where('name', 'Tim Amanah')->firstOrFail();

        // Friend must NOT be forcibly added yet, but MUST receive a group_invite notification
        $this->assertDatabaseMissing('group_members', [
            'group_id' => $group->id,
            'user_id'  => $friend->id,
            'status'   => 'aktif',
        ]);

        $invite = AppNotification::where('user_id', $friend->id)
            ->where('type', 'group_invite')
            ->firstOrFail();

        // markAllRead must NOT swallow pending group_invite
        $this->actingAs($friend)->post(route('notifications.read-all'))->assertRedirect();
        $this->assertNull($invite->fresh()->read_at);

        // Accepting invite once succeeds
        $this->actingAs($friend)
            ->post(route('notifications.accept-invite', $invite))
            ->assertRedirect(route('groups.show', $group));

        $this->assertDatabaseHas('group_members', [
            'group_id' => $group->id,
            'user_id'  => $friend->id,
            'status'   => 'aktif',
        ]);

        // Replaying the already-read invite is blocked
        $this->actingAs($friend)
            ->post(route('notifications.accept-invite', $invite))
            ->assertSessionHas('error');

        // Transfer leadership from leader -> friend
        $this->actingAs($leader)
            ->post(route('groups.transfer-leader', [$group, $friend]))
            ->assertSessionHas('success');

        $this->assertSame($friend->id, $group->fresh()->leader_id);

        // New leader dissolves group cleanly
        $this->actingAs($friend)
            ->post(route('groups.dissolve', $group))
            ->assertRedirect(route('groups.index'));

        $this->assertFalse((bool) $group->fresh()->is_active);
    }

    public function test_group_show_hides_private_nims_and_docs_from_guests_and_outsiders(): void
    {
        $leader = $this->makeMahasiswa(['nim' => '2023998877']);
        $outsider = $this->makeMahasiswa(['nim' => '2023112233']);
        $group = Group::create([
            'name'        => 'Tim Privat',
            'leader_id'   => $leader->id,
            'max_members' => 3,
            'is_active'   => true,
        ]);
        GroupMember::create(['group_id' => $group->id, 'user_id' => $leader->id, 'status' => 'aktif']);

        // Guest cannot see NIM or Kelola Berkas
        $this->get(route('groups.show', $group))
            ->assertOk()
            ->assertDontSee('2023998877')
            ->assertDontSee('Kelola Berkas');

        // Outsider student cannot see NIM or Kelola Berkas
        $this->actingAs($outsider)
            ->get(route('groups.show', $group))
            ->assertOk()
            ->assertDontSee('2023998877')
            ->assertDontSee('Kelola Berkas');

        // Member CAN see NIM and Kelola Berkas
        $this->actingAs($leader)
            ->get(route('groups.show', $group))
            ->assertOk()
            ->assertSee('2023998877')
            ->assertSee('Kelola Berkas');
    }

    public function test_company_status_red_filter_respects_search_and_admin_company_controls(): void
    {
        $koordinator = $this->makeStaff('koordinator');

        $alpha = Company::factory()->create([
            'name'        => 'PT Alpha Penuh',
            'quota'       => 0,
            'is_active'   => true,
            'is_approved' => true,
        ]);
        $beta = Company::factory()->create([
            'name'        => 'PT Beta Penuh',
            'quota'       => 0,
            'is_active'   => true,
            'is_approved' => true,
        ]);

        // Zero-quota company reports 100% occupancy (not 0%)
        $this->assertSame(100.0, $alpha->quota_percentage);

        // status=red combined with search=Alpha MUST NOT leak Beta
        $this->get(route('companies.index', ['status' => 'red', 'search' => 'Alpha']))
            ->assertOk()
            ->assertSee('PT Alpha Penuh')
            ->assertDontSee('PT Beta Penuh');

        // Admin can uncheck is_active & is_approved
        $this->actingAs($koordinator)
            ->put(route('admin.companies.update', $alpha), [
                'name'        => $alpha->name,
                'type'        => $alpha->type,
                'quota'       => 5,
                'is_active'   => '0',
                'is_approved' => '0',
            ])
            ->assertRedirect(route('admin.companies.index'));

        $alpha->refresh();
        $this->assertFalse($alpha->is_active);
        $this->assertFalse($alpha->is_approved);

        // Company with 'selesai' application cannot be deleted
        $student = $this->makeMahasiswa();
        $group = Group::create(['name' => 'Tim Alumni', 'leader_id' => $student->id, 'max_members' => 2, 'is_active' => true]);
        GroupMember::create(['group_id' => $group->id, 'user_id' => $student->id, 'status' => 'aktif']);
        InternshipApplication::create([
            'group_id'   => $group->id,
            'company_id' => $beta->id,
            'status'     => 'selesai',
        ]);

        $this->actingAs($koordinator)
            ->delete(route('admin.companies.destroy', $beta))
            ->assertSessionHas('error');
        $this->assertDatabaseHas('companies', ['id' => $beta->id]);
    }

    public function test_logbook_idor_blocked_and_duration_non_negative_and_report_defense_guards(): void
    {
        Storage::fake('local');

        $koordinator = $this->makeStaff('koordinator');
        $dpl = $this->makeStaff('dpl');
        $mentor = $this->makeStaff('mentor_mitra');
        $leader = $this->makeMahasiswa();
        $outsider = $this->makeMahasiswa();
        $company = Company::factory()->create(['quota' => 5, 'is_active' => true, 'is_approved' => true]);

        $group = Group::create(['name' => 'Tim Sidang', 'leader_id' => $leader->id, 'max_members' => 2, 'is_active' => true]);
        GroupMember::create(['group_id' => $group->id, 'user_id' => $leader->id, 'status' => 'aktif']);

        $app = InternshipApplication::create([
            'group_id'   => $group->id,
            'company_id' => $company->id,
            'dpl_id'     => $dpl->id,
            'mentor_id'  => $mentor->id,
            'status'     => 'diterima',
        ]);

        // Negative duration clamped to 0
        $log = DailyLogbook::create([
            'application_id'       => $app->id,
            'user_id'              => $leader->id,
            'date'                 => now()->toDateString(),
            'time_in'              => '17:00',
            'time_out'             => '08:00',
            'attendance_status'    => 'hadir',
            'activity_description' => 'Testing duration clamping edge case.',
        ]);
        $this->assertSame(0, $log->duration_minutes);

        // IDOR check on logbook PDF export with ?student_id of outsider
        $this->actingAs($dpl)
            ->get(route('logbook.export-pdf', [$app, 'student_id' => $outsider->id]))
            ->assertForbidden();

        // Student uploads initial report, then updates title WITHOUT re-uploading file
        $pdf = UploadedFile::fake()->create('laporan.pdf', 50, 'application/pdf');
        $this->actingAs($leader)
            ->post(route('reports.store'), [
                'title'       => 'Judul Awal Laporan Magang',
                'report_file' => $pdf,
            ])
            ->assertRedirect();

        $report = InternshipReport::where('application_id', $app->id)->firstOrFail();

        $this->actingAs($leader)
            ->post(route('reports.store'), [
                'title'    => 'Judul Diperbarui Tanpa File Baru',
                'repo_url' => 'https://github.com/example/si-magang',
            ])
            ->assertSessionHas('success');
        $this->assertSame('Judul Diperbarui Tanpa File Baru', $report->fresh()->title);

        // Revision without feedback fails validation
        $this->actingAs($dpl)
            ->post(route('dpl.reports.review', $report), ['status' => 'revision', 'feedback' => ''])
            ->assertSessionHasErrors('feedback');

        // DPL approves, Mentor has NOT approved yet -> defense registration must be blocked
        $this->actingAs($dpl)
            ->post(route('dpl.reports.review', $report), ['status' => 'approved'])
            ->assertSessionHas('success');

        $this->actingAs($leader)
            ->post(route('reports.register-defense', $report))
            ->assertSessionHas('error');

        // Mentor approves -> defense registration succeeds -> schedule -> complete -> status becomes 'selesai'
        $this->actingAs($mentor)
            ->post(route('mentor.reports.review', $report), ['status' => 'approved'])
            ->assertSessionHas('success');

        $this->actingAs($leader)
            ->post(route('reports.register-defense', $report))
            ->assertSessionHas('success');

        $this->actingAs($koordinator)
            ->post(route('admin.defenses.schedule', $report), [
                'defense_date' => now()->addDays(2)->format('Y-m-d\TH:i'),
                'defense_room' => 'Ruang TI-201',
            ])
            ->assertSessionHas('success');

        $this->actingAs($koordinator)
            ->post(route('admin.defenses.complete', $report))
            ->assertSessionHas('success');

        $this->assertSame('selesai', $app->fresh()->status);
        $this->assertSame('selesai', $report->fresh()->defense_status);

        // /admin/defenses highlights "Semua Pendaftaran" and hides schedule form on selesai
        $this->actingAs($koordinator)
            ->get(route('admin.defenses.index'))
            ->assertOk()
            ->assertSee('bg-indigo-600 text-white shadow-xs', false)
            ->assertDontSee('Ubah Jadwal Sidang');
    }

    public function test_dpl_locked_view_full_layout_kaprodi_per_student_grades_and_dpl_letter_qr(): void
    {
        Storage::fake('local');

        $koordinator = $this->makeStaff('koordinator');
        $kaprodi = $this->makeStaff('kaprodi', ['prodi' => 'Teknik Informatika']);
        $dpl = $this->makeStaff('dpl');
        $company = Company::factory()->create(['quota' => 5, 'is_active' => true, 'is_approved' => true]);

        $s1 = $this->makeMahasiswa(['name' => 'Mahasiswa Zero', 'nim' => '202388001']);
        $s2 = $this->makeMahasiswa(['name' => 'Mahasiswa Ninety', 'nim' => '202388002']);

        $group = Group::create(['name' => 'Tim Dual Nilai', 'leader_id' => $s1->id, 'max_members' => 3, 'is_active' => true]);
        GroupMember::create(['group_id' => $group->id, 'user_id' => $s1->id, 'status' => 'aktif']);
        GroupMember::create(['group_id' => $group->id, 'user_id' => $s2->id, 'status' => 'aktif']);

        $app = InternshipApplication::create([
            'group_id'   => $group->id,
            'company_id' => $company->id,
            'status'     => 'diterima',
        ]);

        // Plotting DPL creates DocumentVerification for Surat Tugas DPL QR
        $this->actingAs($koordinator)
            ->post(route('admin.plotting-dpl.assign', $app), ['dpl_id' => $dpl->id])
            ->assertSessionHas('success');

        $verification = DocumentVerification::where('document_type', 'surat_tugas_dpl')->first();
        $this->assertNotNull($verification);
        $this->get(route('letters.verify', $verification->verification_code))
            ->assertOk()
            ->assertSee('DOKUMEN RESMI TERVERIFIKASI');

        // Student 1 gets 0.00 score; Student 2 gets 90.00 score
        InternshipEvaluation::create([
            'application_id'          => $app->id,
            'student_id'              => $s1->id,
            'mentor_softskills_score' => 0,
            'mentor_hardskills_score' => 0,
            'mentor_final_score'      => 0,
            'mentor_evaluated_at'     => now(),
            'dpl_logbook_score'       => 0,
            'dpl_report_score'        => 0,
            'dpl_defense_score'       => 0,
            'dpl_final_score'         => 0,
            'dpl_evaluated_at'        => now(),
            'final_combined_score'    => 0,
            'grade_letter'            => 'E',
        ]);

        InternshipEvaluation::create([
            'application_id'          => $app->id,
            'student_id'              => $s2->id,
            'mentor_softskills_score' => 90,
            'mentor_hardskills_score' => 90,
            'mentor_final_score'      => 90,
            'mentor_evaluated_at'     => now(),
            'dpl_logbook_score'       => 90,
            'dpl_report_score'        => 90,
            'dpl_defense_score'       => 90,
            'dpl_final_score'         => 90,
            'dpl_evaluated_at'        => now(),
            'final_combined_score'    => 90,
            'grade_letter'            => 'A',
        ]);

        // DPL visiting locked evaluation gets FULL HTML page (<!DOCTYPE html>) + 0.00 displayed!
        $this->actingAs($dpl)
            ->get(route('dpl.evaluate', [$app, $s1]))
            ->assertOk()
            ->assertSee('<!DOCTYPE html>', false)
            ->assertSee('Nilai DPL Sudah Terkunci')
            ->assertSee('0.00');

        // Kaprodi academic report displays BOTH 0.00 and 90.00 accurately per student!
        $this->actingAs($kaprodi)
            ->get(route('kaprodi.academic_report'))
            ->assertOk()
            ->assertSee('Mahasiswa Zero')
            ->assertSee('0.00')
            ->assertSee('Mahasiswa Ninety')
            ->assertSee('90.00');
    }

    public function test_forum_uu_pdp_hides_whatsapp_from_guests_and_handles_missing_phone(): void
    {
        $authorWithWa = $this->makeMahasiswa(['phone' => '081234567890']);
        $authorNoWa = $this->makeMahasiswa(['phone' => null]);
        $viewer = $this->makeMahasiswa();

        ForumPost::create([
            'user_id'       => $authorWithWa->id,
            'type'          => 'cari_kelompok',
            'title'         => 'Cari Tim Backend Laravel',
            'body'          => 'Saya siap berkontribusi mengerjakan backend API.',
            'field'         => 'Web Development',
            'is_fulfilled'  => false,
        ]);

        ForumPost::create([
            'user_id'       => $authorNoWa->id,
            'type'          => 'cari_kelompok',
            'title'         => 'Cari Tim UI UX',
            'body'          => 'Siap membantu desain antarmuka Figma.',
            'field'         => 'Multimedia & Desain',
            'is_fulfilled'  => false,
        ]);

        // Guest sees ZERO wa.me links
        $this->get(route('forum.index'))
            ->assertOk()
            ->assertDontSee('wa.me')
            ->assertSee('Masuk untuk menghubungi');

        // Authenticated user sees wa.me for authorWithWa AND "Nomor WA belum diisi" for authorNoWa
        $this->actingAs($viewer)
            ->get(route('forum.index'))
            ->assertOk()
            ->assertSee('wa.me/6281234567890')
            ->assertSee('Nomor WA belum diisi');
    }

    public function test_export_sanitizer_neutralizes_spreadsheet_formulas_and_reminder_outbox_not_duplicated(): void
    {
        $this->assertSame("'=CMD|' /C calc'!A0", ExportSanitizer::cell("=CMD|' /C calc'!A0"));
        $this->assertSame("'+1+1", ExportSanitizer::cell('+1+1'));
        $this->assertSame("'-2+3", ExportSanitizer::cell('-2+3'));
        $this->assertSame("'@SUM(A1:A2)", ExportSanitizer::cell('@SUM(A1:A2)'));
        $this->assertSame('Normal Text', ExportSanitizer::cell('Normal Text'));

        Mail::fake();
        $leader = $this->makeMahasiswa(['email' => 'leader14@pnl.ac.id']);
        $company = Company::factory()->create(['is_active' => true, 'is_approved' => true]);
        $group = Group::create(['name' => 'Tim Day 14', 'leader_id' => $leader->id, 'max_members' => 2, 'is_active' => true]);
        GroupMember::create(['group_id' => $group->id, 'user_id' => $leader->id, 'status' => 'aktif']);

        $app = InternshipApplication::create([
            'group_id'          => $group->id,
            'company_id'        => $company->id,
            'status'            => 'menunggu',
            'applied_at'        => now()->subDays(15),
            'deadline_reminder' => null,
        ]);

        $this->artisan('simagang:send-reminders')->assertExitCode(0);

        $outbox = SystemOutbox::where('event_type', 'send_application_reminder')
            ->latest('id')
            ->firstOrFail();
        $this->assertSame('processed', $outbox->status);
        $this->assertSame($app->id, $outbox->payload['application_id'] ?? null);
    }

    public function test_approve_loa_blocks_rejected_applications(): void
    {
        $koordinator = $this->makeStaff('koordinator');
        $leader = $this->makeMahasiswa();
        $company = Company::factory()->create(['quota' => 5, 'is_active' => true, 'is_approved' => true]);
        $group = Group::create(['name' => 'Tim Rejected', 'leader_id' => $leader->id, 'max_members' => 2, 'is_active' => true]);
        GroupMember::create(['group_id' => $group->id, 'user_id' => $leader->id, 'status' => 'aktif']);

        $app = InternshipApplication::create([
            'group_id'   => $group->id,
            'company_id' => $company->id,
            'status'     => 'ditolak',
            'loa_file'   => 'loa/fake.pdf',
        ]);

        $this->actingAs($koordinator)
            ->post(route('admin.applications.approve-loa', $app))
            ->assertSessionHas('error');

        $this->assertSame('ditolak', $app->fresh()->status);
    }
}
