<?php

namespace Tests\Feature;

use App\Mail\MentorAccountCreatedMail;
use App\Models\Company;
use App\Models\DocumentVerification;
use App\Models\Group;
use App\Models\GroupMember;
use App\Models\InitialStudentDocument;
use App\Models\InternshipApplication;
use App\Models\InternshipEvaluation;
use App\Models\InternshipReport;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * SimagangZeroDefectTest
 *
 * Suite pengujian otomatis — eliminasi null-pointer & verifikasi fitur kritikal:
 *  1. PDF Surat Pengantar berhasil di-generate (200 + PDF MIME)
 *  2. CSV Rekap Nilai bisa diunduh dengan UTF-8 BOM
 *  3. Upload berkas menolak ekstensi tidak sah (.exe, .php)
 *  4. Dashboard Mentor tidak error walau belum ada mahasiswa
 *  5. Formula nilai akhir 50:50 akurat secara presisi
 *  + Bonus: dashboard mahasiswa baru, RBAC portal mentor, QR SVG
 */
class SimagangZeroDefectTest extends TestCase
{
    use RefreshDatabase;

    // ── Helpers ─────────────────────────────────────────────────────────────

    private function makeKoordinator(array $overrides = []): User
    {
        return User::factory()->create(array_merge([
            'role'     => 'koordinator',
            'name'     => 'Koordinator Magang',
            'email'    => 'koordinator@kampus.ac.id',
            'password' => bcrypt('password'),
        ], $overrides));
    }

    private function makeMahasiswa(array $overrides = []): User
    {
        static $counter = 0;
        $counter++;
        return User::factory()->create(array_merge([
            'role'      => 'mahasiswa',
            'name'      => 'Mahasiswa Test ' . $counter,
            'nim'       => '202200100' . $counter,
            'email'     => 'mhs' . $counter . '@test.com',
            'prodi'     => 'Teknologi Informasi',
            'semester'  => 7,
            'sks_lulus' => 112,
            'ipk'       => 3.75,
        ], $overrides));
    }

    private function makeMentorMitra(array $overrides = []): User
    {
        return User::factory()->create(array_merge([
            'role'  => 'mentor_mitra',
            'name'  => 'Mentor Industri',
            'email' => 'mentor@perusahaan.com',
        ], $overrides));
    }

    private function makeApprovedCdcDocument(User $student): InitialStudentDocument
    {
        return InitialStudentDocument::create([
            'user_id'                  => $student->id,
            'krs_file'                 => 'documents/test/krs.pdf',
            'cv_file'                  => 'documents/test/cv.pdf',
            'proposal_file'            => 'documents/test/proposal.pdf',
            'ukt_proof_file'           => 'documents/test/ukt.pdf',
            'status'                   => InitialStudentDocument::STATUS_APPROVED_CDC,
            'introduction_letter_path' => null,
            'cdc_verified_at'          => now(),
        ]);
    }

    private function makeApplicationWithGroup(User $student, Company $company, array $appOverrides = []): InternshipApplication
    {
        $group = Group::create([
            'name'        => 'Test Group ' . $student->id,
            'leader_id'   => $student->id,
            'max_members' => 3,
            'is_open'     => false,
            'is_active'   => true,
        ]);

        GroupMember::create([
            'group_id'  => $group->id,
            'user_id'   => $student->id,
            'status'    => 'aktif',
            'joined_at' => now(),
        ]);

        return InternshipApplication::create(array_merge([
            'group_id'          => $group->id,
            'company_id'        => $company->id,
            'status'            => 'diterima',
            'applied_at'        => now(),
            'deadline_reminder' => now()->addDays(30),
        ], $appOverrides));
    }

    // ════════════════════════════════════════════════════════════════════════
    // TEST 1: Surat Pengantar PDF — 200 + Content-Type application/pdf
    // ════════════════════════════════════════════════════════════════════════

    public function test_surat_pengantar_pdf_generates_with_200_and_pdf_mime(): void
    {
        $koordinator = $this->makeKoordinator();
        $student     = $this->makeMahasiswa();
        $document    = $this->makeApprovedCdcDocument($student);

        $response = $this->actingAs($koordinator)
            ->get(route('admin.documents.print.surat-pengantar', $document));

        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'application/pdf');

        $content = $response->getContent();
        $this->assertNotEmpty($content, 'PDF output kosong — kemungkinan Dompdf crash/blank.');
        $this->assertStringStartsWith('%PDF', $content, 'Output bukan file PDF valid.');
    }

    // ════════════════════════════════════════════════════════════════════════
    // TEST 2: CSV Rekap Nilai — UTF-8 BOM + header CSV yang benar
    // ════════════════════════════════════════════════════════════════════════

    public function test_rekap_nilai_csv_downloads_successfully_with_utf8_bom(): void
    {
        $koordinator = $this->makeKoordinator();
        $student     = $this->makeMahasiswa();
        $company     = Company::factory()->create(['is_active' => true, 'is_approved' => true]);
        $app         = $this->makeApplicationWithGroup($student, $company);

        InternshipEvaluation::create([
            'application_id'          => $app->id,
            'student_id'              => $student->id,
            'mentor_softskills_score' => 80,
            'mentor_hardskills_score' => 85,
            'mentor_final_score'      => 82.5,
            'mentor_evaluated_at'     => now(),
            'dpl_logbook_score'       => 78,
            'dpl_report_score'        => 82,
            'dpl_defense_score'       => 88,
            'dpl_final_score'         => 82.67,
            'dpl_evaluated_at'        => now(),
            'final_combined_score'    => 82.58,
            'grade_letter'            => 'AB',
            'mbkm_credits_converted'  => 20,
        ]);

        $response = $this->actingAs($koordinator)
            ->get(route('admin.evaluations.export-csv'));

        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'text/csv; charset=UTF-8');

        $this->assertStringContainsString(
            'attachment',
            $response->headers->get('Content-Disposition', ''),
            'Content-Disposition header tidak ada atau bukan attachment.'
        );

        $content = $response->streamedContent();

        // Cek UTF-8 BOM di awal konten (3 byte: EF BB BF)
        $bom = substr($content, 0, 3);
        $this->assertEquals(
            "\xEF\xBB\xBF",
            $bom,
            'UTF-8 BOM tidak ditemukan — Excel akan menampilkan karakter rusak (mojibake).'
        );

        // Harus mengandung header kolom CSV
        $this->assertStringContainsString('NIM', $content);
        $this->assertStringContainsString('Nama Mahasiswa', $content);
        $this->assertStringContainsString('Nilai Akhir', $content);
    }

    // ════════════════════════════════════════════════════════════════════════
    // TEST 3: Upload Dokumen — Tolak Ekstensi Berbahaya (.exe, .php)
    // ════════════════════════════════════════════════════════════════════════

    public function test_upload_student_documents_rejects_unauthorized_extensions(): void
    {
        Storage::fake('local');

        $student = $this->makeMahasiswa();

        // Upload .exe pada krs_file — harus ditolak
        $response = $this->actingAs($student)
            ->post(route('documents.upload'), [
                'krs_file' => UploadedFile::fake()->create('malware.exe', 100, 'application/octet-stream'),
            ]);

        $response->assertSessionHasErrors(['krs_file']);
        Storage::disk('local')->assertMissing('documents/' . $student->id . '/malware.exe');

        // Upload .php pada proposal_file — juga harus ditolak
        $response2 = $this->actingAs($student)
            ->post(route('documents.upload'), [
                'proposal_file' => UploadedFile::fake()->create('shell.php', 50, 'text/x-php'),
            ]);

        $response2->assertSessionHasErrors(['proposal_file']);
        Storage::disk('local')->assertMissing('documents/' . $student->id . '/shell.php');
    }

    // ════════════════════════════════════════════════════════════════════════
    // TEST 4: Dashboard Mentor — Render bersih tanpa mahasiswa terdaftar
    // ════════════════════════════════════════════════════════════════════════

    public function test_mentor_portal_renders_cleanly_when_no_students_assigned(): void
    {
        $mentor = $this->makeMentorMitra();

        $response = $this->actingAs($mentor)
            ->get(route('mentor.dashboard'));

        // Harus 200, tidak boleh 500 / exception
        $response->assertStatus(200);
        $response->assertSee($mentor->name);
        $response->assertSee('Tidak ada mahasiswa yang ditugaskan ke Anda.');

        // Tidak ada exception string di output
        $response->assertDontSee('ErrorException');
        $response->assertDontSee('Trying to get property');
        $response->assertDontSee('Call to member function');
    }

    // ════════════════════════════════════════════════════════════════════════
    // TEST 5: Formula Nilai Akhir 50:50 — Presisi Matematis
    // ════════════════════════════════════════════════════════════════════════

    public function test_evaluation_formula_calculates_50_50_split_accurately(): void
    {
        $company = Company::factory()->create(['is_active' => true, 'is_approved' => true]);

        // ── Kasus 1: mentor=85, dpl=80 → combined=82.50 → AB ──────────
        $s1   = $this->makeMahasiswa();
        $app1 = $this->makeApplicationWithGroup($s1, $company);

        $eval1 = new InternshipEvaluation([
            'application_id'          => $app1->id,
            'student_id'              => $s1->id,
            'mentor_softskills_score' => 80,
            'mentor_hardskills_score' => 90,  // mentor_final = (80+90)/2 = 85
            'dpl_logbook_score'       => 70,
            'dpl_report_score'        => 80,
            'dpl_defense_score'       => 90,  // dpl_final = (70+80+90)/3 = 80
        ]);
        $eval1->save();

        $mentorFinal = $eval1->computeMentorFinalScore();
        $this->assertEquals(85.00, $mentorFinal, 'Nilai akhir mentor tidak akurat.', 0.001);

        $dplFinal = $eval1->computeDplFinalScore();
        $this->assertEquals(80.00, $dplFinal, 'Nilai akhir DPL tidak akurat.', 0.001);

        $eval1->mentor_final_score = $mentorFinal;
        $eval1->dpl_final_score    = $dplFinal;
        $combined = $eval1->computeFinalCombinedScore(); // (85*0.5)+(80*0.5) = 82.50
        $this->assertEquals(82.50, $combined, 'Formula 50:50 tidak akurat.', 0.001);
        $this->assertEquals('AB', InternshipEvaluation::resolveGrade($combined), 'Huruf mutu AB tidak tepat untuk 82.50.');

        // ── Kasus 2: Nilai bulat 90 → tetap 90 → A (student baru) ─────
        $s2   = $this->makeMahasiswa();
        $app2 = $this->makeApplicationWithGroup($s2, $company);

        $eval2 = new InternshipEvaluation([
            'application_id'          => $app2->id,
            'student_id'              => $s2->id,
            'mentor_softskills_score' => 90,
            'mentor_hardskills_score' => 90,
            'dpl_logbook_score'       => 90,
            'dpl_report_score'        => 90,
            'dpl_defense_score'       => 90,
        ]);
        $eval2->save();

        $eval2->mentor_final_score = $eval2->computeMentorFinalScore(); // 90.00
        $eval2->dpl_final_score    = $eval2->computeDplFinalScore();    // 90.00
        $combined2 = $eval2->computeFinalCombinedScore();
        $this->assertEquals(90.00, $combined2, 'Nilai 90 harus tetap 90.', 0.001);
        $this->assertEquals('A', InternshipEvaluation::resolveGrade($combined2));

        // ── Kasus 3: Nilai tepi batas huruf mutu ──────────────────────
        $this->assertEquals('A',  InternshipEvaluation::resolveGrade(85.00));
        $this->assertEquals('AB', InternshipEvaluation::resolveGrade(80.00));
        $this->assertEquals('B',  InternshipEvaluation::resolveGrade(70.00));
        $this->assertEquals('BC', InternshipEvaluation::resolveGrade(65.00));
        $this->assertEquals('C',  InternshipEvaluation::resolveGrade(55.00));
        $this->assertEquals('D',  InternshipEvaluation::resolveGrade(40.00));
        $this->assertEquals('E',  InternshipEvaluation::resolveGrade(39.99));

        // ── Kasus 4: calculateAndSave() → menyimpan ke DB → BC ────────
        $s3   = $this->makeMahasiswa();
        $app3 = $this->makeApplicationWithGroup($s3, $company);

        $eval3 = InternshipEvaluation::create([
            'application_id'          => $app3->id,
            'student_id'              => $s3->id,
            'mentor_softskills_score' => 70,
            'mentor_hardskills_score' => 70,   // mentor_final = 70
            'dpl_logbook_score'       => 60,
            'dpl_report_score'        => 60,
            'dpl_defense_score'       => 60,   // dpl_final = 60
            'mentor_evaluated_at'     => now(),
            'dpl_evaluated_at'        => now(),
        ]);

        $eval3->calculateAndSave();
        $eval3->refresh();

        // combined = (70*0.5) + (60*0.5) = 65.00 → BC
        $this->assertEquals(70.00, $eval3->mentor_final_score, 'mentor_final_score tersimpan salah.', 0.001);
        $this->assertEquals(60.00, $eval3->dpl_final_score, 'dpl_final_score tersimpan salah.', 0.001);
        $this->assertEquals(65.00, $eval3->final_combined_score, 'final_combined_score tersimpan salah.', 0.001);
        $this->assertEquals('BC', $eval3->grade_letter, 'Grade BC tidak tepat untuk nilai 65.00.');
        $this->assertTrue($eval3->isFullyEvaluated(), 'isFullyEvaluated() harus true setelah calculateAndSave.');
    }

    // ════════════════════════════════════════════════════════════════════════
    // BONUS: Dashboard mahasiswa baru → Empty State tanpa error
    // ════════════════════════════════════════════════════════════════════════

    public function test_new_student_dashboard_shows_empty_state_without_errors(): void
    {
        $student = $this->makeMahasiswa(['name' => 'Mahasiswa Baru']);

        $response = $this->actingAs($student)->get(route('dashboard'));

        $response->assertStatus(200);
        $response->assertDontSee('ErrorException');
        $response->assertDontSee('Trying to get property of non-object');
        $response->assertSee($student->name);
    }

    // ════════════════════════════════════════════════════════════════════════
    // BONUS: RBAC — mahasiswa tidak bisa akses portal mentor
    // ════════════════════════════════════════════════════════════════════════

    public function test_non_mentor_cannot_access_mentor_portal(): void
    {
        $student = $this->makeMahasiswa();

        $response = $this->actingAs($student)->get(route('mentor.dashboard'));

        $this->assertNotEquals(200, $response->getStatusCode(),
            'Mahasiswa berhasil mengakses portal mentor — middleware role gagal!');
    }

    // ════════════════════════════════════════════════════════════════════════
    // BONUS: QrCodeService — SVG Base64 valid tanpa ext-gd
    // ════════════════════════════════════════════════════════════════════════

    public function test_qr_code_service_generates_valid_svg_base64(): void
    {
        $url = url('/verify-letter/TESTCODE123');
        $b64 = \App\Services\QrCodeService::svgBase64($url, 95);

        $this->assertNotEmpty($b64, 'QrCodeService mengembalikan string kosong.');

        $decoded = base64_decode($b64, true);
        $this->assertNotFalse($decoded, 'QrCodeService output bukan Base64 valid.');

        $this->assertStringContainsString('<svg', $decoded,
            'Output QrCodeService bukan SVG — ekstensi ext-gd mungkin diperlukan tetapi tidak tersedia.');

        $this->assertGreaterThan(1000, strlen($b64),
            'Output Base64 terlalu pendek — QR mungkin menggunakan fallback kosong.');
    }

    // ══════════════════════════════════════════════════════════════════════════
    // TESTS TU (Tata Usaha) — Portal monitoring & CSV export
    // ══════════════════════════════════════════════════════════════════════════

    private function makeTu(array $overrides = []): User
    {
        return User::factory()->create(array_merge([
            'role'    => 'tu',
            'name'    => 'Budi Santoso TU',
            'email'   => 'tu_test@simagang.test',
            'nip'     => '197512102000031099',
            'jabatan' => 'Kepala Tata Usaha',
            'password'=> bcrypt('password'),
        ], $overrides));
    }

    private function makeCdc(array $overrides = []): User
    {
        return User::factory()->create(array_merge([
            'role'    => 'cdc',
            'name'    => 'Dewi Ratnasari CDC',
            'email'   => 'cdc_test@simagang.test',
            'nip'     => '199205152016042099',
            'jabatan' => 'Staff CDC',
            'password'=> bcrypt('password'),
        ], $overrides));
    }

    private function makeKaprodi(array $overrides = []): User
    {
        return User::factory()->create(array_merge([
            'role'    => 'kaprodi',
            'name'    => 'Dr. Ahmad Fauzi Kaprodi',
            'email'   => 'kaprodi_test@simagang.test',
            'nip'     => '197801012010011099',
            'jabatan' => 'Kepala Program Studi',
            'password'=> bcrypt('password'),
        ], $overrides));
    }

    /** TU: dashboard dapat diakses → 200, tidak ada null-pointer */
    public function test_tu_dashboard_accessible_and_no_errors(): void
    {
        $tu = $this->makeTu();

        $response = $this->actingAs($tu)->get(route('tu.dashboard'));

        $response->assertStatus(200);
        $response->assertDontSee('ErrorException');
        $response->assertDontSee('Trying to get property');
        $response->assertDontSee('Call to a member function');
    }

    /** TU: halaman daftar mahasiswa dapat diakses → 200 */
    public function test_tu_students_list_accessible(): void
    {
        $tu      = $this->makeTu();
        $student = $this->makeMahasiswa(['email' => 'mhs_tu_test@simagang.test', 'nim' => '2022999001']);

        $response = $this->actingAs($tu)->get(route('tu.students'));

        $response->assertStatus(200);
        $response->assertSee($student->name);
    }

    /** TU: halaman detail mahasiswa dapat diakses → 200 */
    public function test_tu_student_detail_accessible(): void
    {
        $tu      = $this->makeTu();
        $student = $this->makeMahasiswa(['email' => 'mhs_tu_detail@simagang.test', 'nim' => '2022999002']);

        $response = $this->actingAs($tu)->get(route('tu.student.detail', $student));

        $response->assertStatus(200);
        $response->assertSee($student->name);
    }

    /** TU: export CSV mahasiswa → 200 + UTF-8 BOM + Content-Disposition attachment */
    public function test_tu_export_students_csv_downloads_with_utf8_bom(): void
    {
        $tu      = $this->makeTu();
        $student = $this->makeMahasiswa(['email' => 'mhs_csv_test@simagang.test', 'nim' => '2022999003']);

        $response = $this->actingAs($tu)->get(route('tu.export-students-csv'));

        $response->assertStatus(200);

        $this->assertStringContainsString(
            'attachment',
            $response->headers->get('Content-Disposition', ''),
            'CSV export tidak mengirim Content-Disposition: attachment'
        );

        $content = $response->streamedContent();

        // Cek UTF-8 BOM (EF BB BF)
        $bom = substr($content, 0, 3);
        $this->assertEquals(
            "\xEF\xBB\xBF",
            $bom,
            'CSV mahasiswa tidak memiliki UTF-8 BOM — Excel akan menampilkan karakter rusak.'
        );

        // Header kolom wajib ada
        $this->assertStringContainsString('NIM', $content);
        $this->assertStringContainsString('Nama', $content);
    }

    /** TU: mahasiswa TIDAK bisa akses portal TU (RBAC) */
    public function test_mahasiswa_cannot_access_tu_portal(): void
    {
        $student = $this->makeMahasiswa(['email' => 'mhs_rbac_tu@simagang.test', 'nim' => '2022999004']);

        $response = $this->actingAs($student)->get(route('tu.dashboard'));

        $this->assertNotEquals(200, $response->getStatusCode(),
            'Mahasiswa berhasil akses portal TU — middleware role gagal!');
    }

    /** TU: halaman dokumen dapat diakses → 200 */
    public function test_tu_documents_page_accessible(): void
    {
        $tu = $this->makeTu();

        $response = $this->actingAs($tu)->get(route('tu.documents'));

        $response->assertStatus(200);
        $response->assertDontSee('ErrorException');
    }

    /** TU: halaman pengajuan dapat diakses → 200 */
    public function test_tu_applications_page_accessible(): void
    {
        $tu = $this->makeTu();

        $response = $this->actingAs($tu)->get(route('tu.applications'));

        $response->assertStatus(200);
        $response->assertDontSee('ErrorException');
    }

    // ══════════════════════════════════════════════════════════════════════════
    // TESTS KAPRODI — Laporan akademik & analisis mitra
    // ══════════════════════════════════════════════════════════════════════════

    /** Kaprodi: dashboard dapat diakses → 200 tanpa error */
    public function test_kaprodi_dashboard_accessible_and_no_errors(): void
    {
        $kaprodi = $this->makeKaprodi();

        $response = $this->actingAs($kaprodi)->get(route('kaprodi.dashboard'));

        $response->assertStatus(200);
        $response->assertDontSee('ErrorException');
        $response->assertDontSee('Trying to get property');
        $response->assertDontSee('Call to a member function');
    }

    /** Kaprodi: halaman laporan akademik dapat diakses → 200 */
    public function test_kaprodi_academic_report_accessible(): void
    {
        $kaprodi = $this->makeKaprodi();

        $response = $this->actingAs($kaprodi)->get(route('kaprodi.academic-report'));

        $response->assertStatus(200);
        $response->assertDontSee('ErrorException');
    }

    /** Kaprodi: monitoring DPL dapat diakses → 200 */
    public function test_kaprodi_dpl_monitoring_accessible(): void
    {
        $kaprodi = $this->makeKaprodi();

        $response = $this->actingAs($kaprodi)->get(route('kaprodi.dpl-monitoring'));

        $response->assertStatus(200);
        $response->assertDontSee('ErrorException');
    }

    /** Kaprodi: analisis mitra dapat diakses → 200 */
    public function test_kaprodi_company_analysis_accessible(): void
    {
        $kaprodi = $this->makeKaprodi();

        $response = $this->actingAs($kaprodi)->get(route('kaprodi.company-analysis'));

        $response->assertStatus(200);
        $response->assertDontSee('ErrorException');
    }

    /** Kaprodi: mahasiswa TIDAK bisa akses portal Kaprodi (RBAC) */
    public function test_mahasiswa_cannot_access_kaprodi_portal(): void
    {
        $student = $this->makeMahasiswa(['email' => 'mhs_rbac_kap@simagang.test', 'nim' => '2022999005']);

        $response = $this->actingAs($student)->get(route('kaprodi.dashboard'));

        $this->assertNotEquals(200, $response->getStatusCode(),
            'Mahasiswa berhasil akses portal Kaprodi — middleware role gagal!');
    }

    /** Kaprodi: TU TIDAK bisa akses portal Kaprodi (hanya kaprodi) */
    public function test_tu_cannot_access_kaprodi_portal(): void
    {
        $tu = $this->makeTu(['email' => 'tu_rbac_kap@simagang.test']);

        $response = $this->actingAs($tu)->get(route('kaprodi.dashboard'));

        $this->assertNotEquals(200, $response->getStatusCode(),
            'TU berhasil akses portal Kaprodi — middleware role:kaprodi terlalu longgar!');
    }

    /** Kaprodi: Koordinator bisa akses portal TU (role multi-access) */
    public function test_koordinator_can_access_tu_portal(): void
    {
        $koordinator = $this->makeKoordinator(['email' => 'koor_tu_access@simagang.test']);

        $response = $this->actingAs($koordinator)->get(route('tu.dashboard'));

        $response->assertStatus(200);
    }

    /** Verifikasi Dokumen: Halaman publik menampilkan status sah jika kode terdaftar */
    public function test_public_verify_letter_shows_verified_seal_when_code_exists(): void
    {
        $verification = DocumentVerification::create([
            'verification_code' => 'TEST-VERIF-999',
            'document_type'     => 'surat_pengantar',
            'document_title'    => 'Surat Pengantar Magang CDC',
            'document_number'   => 'SPM/CDC/20261120/TEST',
            'student_name'      => 'Ahmad Test Verify',
            'student_nim'       => '2022099888',
            'student_prodi'     => 'D4 Teknik Informatika',
            'company_name'      => 'PT Telkom Indonesia',
            'signatory_name'    => 'Dewi Ratnasari, S.E.',
            'signatory_title'   => 'Staff CDC',
            'issued_at'         => now(),
        ]);

        $response = $this->get(route('letters.verify', ['code' => 'TEST-VERIF-999']));

        $response->assertStatus(200);
        $response->assertSee('DOKUMEN RESMI TERVERIFIKASI');
        $response->assertSee('TEST-VERIF-999');
        $response->assertSee('Ahmad Test Verify');
        $response->assertSee('PT Telkom Indonesia');
    }

    /** Verifikasi Dokumen: Menampilkan peringatan ramah jika kode tidak terdaftar */
    public function test_public_verify_letter_shows_unregistered_warning_when_code_not_found(): void
    {
        $response = $this->get(route('letters.verify', ['code' => 'KODE-PALSU-123']));

        $response->assertStatus(200);
        $response->assertSee('DOKUMEN TIDAK TERDAFTAR');
        $response->assertSee('Kode Verifikasi Tidak Dikenali');
        $response->assertSee('KODE-PALSU-123');
    }

    /** Penerbitan CDC: issueIntroductionLetter otomatis membuat record DocumentVerification */
    public function test_cdc_issue_introduction_letter_creates_document_verification_record(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        $cdc = $this->makeCdc();
        $student = $this->makeMahasiswa(['nim' => '2022778899', 'email' => 'cdc_verif_mhs@test.com']);
        $company = Company::factory()->create(['is_active' => true, 'is_approved' => true]);
        $group = Group::create([
            'name'        => 'Kelompok CDC Verif',
            'leader_id'   => $student->id,
            'max_members' => 2,
            'is_open'     => false,
            'is_active'   => true,
        ]);
        GroupMember::create(['group_id' => $group->id, 'user_id' => $student->id, 'status' => 'aktif']);
        InternshipApplication::create([
            'group_id'   => $group->id,
            'company_id' => $company->id,
            'status'     => 'menunggu',
            'applied_at' => now(),
        ]);

        $doc = InitialStudentDocument::create([
            'user_id' => $student->id,
            'krs_file' => 'test/krs.pdf',
            'cv_file' => 'test/cv.pdf',
            'proposal_file' => 'test/proposal.pdf',
            'ukt_proof_file' => 'test/ukt.pdf',
            'status' => InitialStudentDocument::STATUS_VERIFIED_KOORDINATOR,
            'tu_letter_issued_at' => now(),
        ]);

        $response = $this->actingAs($cdc)->post(route('cdc.issue-letter', $doc));

        $response->assertRedirect();
        $this->assertDatabaseHas('initial_student_documents', [
            'id' => $doc->id,
            'status' => InitialStudentDocument::STATUS_APPROVED_CDC,
        ]);

        $this->assertDatabaseHas('document_verifications', [
            'document_type' => 'surat_pengantar',
            'student_nim'   => '2022778899',
            'student_name'  => $student->name,
        ]);
    }

    /** Login Page: Menampilkan 7 tombol 1-Click quick fill untuk seluruh role */
    public function test_login_page_renders_7_role_quick_fill_buttons(): void
    {
        $response = $this->get(route('login'));

        $response->assertStatus(200);
        $response->assertSee('Pilih Akun Demo (1-Click Auto Fill)');
        $response->assertSee('Mahasiswa');
        $response->assertSee('Koordinator');
        $response->assertSee('Kaprodi');
        $response->assertSee('Tata Usaha');
        $response->assertSee('Admin CDC');
        $response->assertSee('Dosen (DPL)');
        $response->assertSee('Mentor Industri');
    }

    /** Sprint 4: Koordinator approve LOA mengirim email Mailable resmi ke mentor */
    public function test_mentor_receives_account_created_mail_on_loa_approval(): void
    {
        Mail::fake();
        Storage::fake('public');

        $koor = $this->makeKoordinator();
        $student = $this->makeMahasiswa(['nim' => '2022998811', 'email' => 'mhs_loa@test.com']);
        $company = Company::factory()->create();

        $group = Group::create([
            'name'        => 'Kelompok LOA Test',
            'leader_id'   => $student->id,
            'max_members' => 3,
            'is_active'   => true,
        ]);
        GroupMember::create(['group_id' => $group->id, 'user_id' => $student->id, 'status' => 'aktif']);

        $mentorData = json_encode([
            'name'    => 'Bambang Mentor PT',
            'email'   => 'bambang.mentor@ptinduk.com',
            'phone'   => '081299990001',
            'jabatan' => 'Head of Tech',
        ]);

        $app = InternshipApplication::create([
            'group_id'     => $group->id,
            'company_id'   => $company->id,
            'status'       => 'diterima',
            'loa_file'     => 'loa/test.pdf',
            'notes'        => "[MENTOR_DATA]:{$mentorData}",
        ]);

        $response = $this->actingAs($koor)->post(route('admin.applications.approve-loa', $app));

        $response->assertRedirect();
        Mail::assertSent(MentorAccountCreatedMail::class, function ($mail) {
            return $mail->hasTo('bambang.mentor@ptinduk.com');
        });
    }

    /** Sprint 4: Mahasiswa dapat mengunggah Laporan Akhir Magang */
    public function test_student_can_upload_internship_report(): void
    {
        Storage::fake('public');

        $student = $this->makeMahasiswa(['nim' => '2022998822', 'email' => 'mhs_rep@test.com']);
        $company = Company::factory()->create();

        $group = Group::create([
            'name'        => 'Kelompok Report Test',
            'leader_id'   => $student->id,
            'max_members' => 3,
            'is_active'   => true,
        ]);
        GroupMember::create(['group_id' => $group->id, 'user_id' => $student->id, 'status' => 'aktif']);

        $app = InternshipApplication::create([
            'group_id'   => $group->id,
            'company_id' => $company->id,
            'status'     => 'diterima',
        ]);

        $file = UploadedFile::fake()->create('laporan_akhir.pdf', 500, 'application/pdf');

        $response = $this->actingAs($student)->post(route('reports.store'), [
            'title'       => 'Laporan Akhir Magang Sistem Informasi',
            'report_file' => $file,
            'repo_url'    => 'https://github.com/test/repo',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('internship_reports', [
            'application_id' => $app->id,
            'title'          => 'Laporan Akhir Magang Sistem Informasi',
            'repo_url'       => 'https://github.com/test/repo',
        ]);
    }

    /** Sprint 4: DPL dapat menyetujui Laporan Akhir Magang */
    public function test_dpl_can_approve_internship_report(): void
    {
        $dpl = User::factory()->create(['role' => 'dpl']);
        $student = $this->makeMahasiswa(['nim' => '2022998833', 'email' => 'mhs_dpl_rep@test.com']);
        $company = Company::factory()->create();

        $group = Group::create([
            'name'        => 'Kelompok DPL Test',
            'leader_id'   => $student->id,
            'max_members' => 3,
            'is_active'   => true,
        ]);
        GroupMember::create(['group_id' => $group->id, 'user_id' => $student->id, 'status' => 'aktif']);

        $app = InternshipApplication::create([
            'group_id'   => $group->id,
            'company_id' => $company->id,
            'status'     => 'diterima',
            'dpl_id'     => $dpl->id,
        ]);

        $report = InternshipReport::create([
            'application_id' => $app->id,
            'user_id'        => $student->id,
            'title'          => 'Laporan Valid',
            'report_file'    => 'reports/test.pdf',
        ]);

        $response = $this->actingAs($dpl)->post(route('dpl.reports.review', $report), [
            'status'   => 'approved',
            'feedback' => 'Naskah laporan telah memenuhi standar.',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('internship_reports', [
            'id'                  => $report->id,
            'dpl_approval_status' => 'approved',
        ]);
    }

    /** Sprint 4: Mahasiswa dapat mendaftar sidang setelah laporan disetujui DPL */
    public function test_student_can_register_defense_after_dpl_approval(): void
    {
        $student = $this->makeMahasiswa(['nim' => '2022998844', 'email' => 'mhs_def_reg@test.com']);
        $company = Company::factory()->create();

        $group = Group::create([
            'name'        => 'Kelompok Defense Test',
            'leader_id'   => $student->id,
            'max_members' => 3,
            'is_active'   => true,
        ]);
        GroupMember::create(['group_id' => $group->id, 'user_id' => $student->id, 'status' => 'aktif']);

        $app = InternshipApplication::create([
            'group_id'   => $group->id,
            'company_id' => $company->id,
            'status'     => 'diterima',
        ]);

        $report = InternshipReport::create([
            'application_id'      => $app->id,
            'user_id'             => $student->id,
            'title'               => 'Laporan Siap Sidang',
            'report_file'         => 'reports/test.pdf',
            'dpl_approval_status' => 'approved',
        ]);

        $response = $this->actingAs($student)->post(route('reports.register-defense', $report));

        $response->assertRedirect();
        $this->assertDatabaseHas('internship_reports', [
            'id'             => $report->id,
            'defense_status' => 'terdaftar',
        ]);
    }

    /** Sprint 4: Koordinator dapat menjadwalkan tanggal dan ruangan sidang magang */
    public function test_coordinator_can_schedule_defense(): void
    {
        $koor = $this->makeKoordinator();
        $student = $this->makeMahasiswa(['nim' => '2022998855', 'email' => 'mhs_sched@test.com']);
        $company = Company::factory()->create();

        $group = Group::create([
            'name'        => 'Kelompok Sched Test',
            'leader_id'   => $student->id,
            'max_members' => 3,
            'is_active'   => true,
        ]);
        GroupMember::create(['group_id' => $group->id, 'user_id' => $student->id, 'status' => 'aktif']);

        $app = InternshipApplication::create([
            'group_id'   => $group->id,
            'company_id' => $company->id,
            'status'     => 'diterima',
        ]);

        $report = InternshipReport::create([
            'application_id'      => $app->id,
            'user_id'             => $student->id,
            'title'               => 'Laporan Siap Jadwal',
            'report_file'         => 'reports/test.pdf',
            'dpl_approval_status' => 'approved',
            'defense_status'      => 'terdaftar',
        ]);

        $defenseDate = now()->addDays(3)->format('Y-m-d H:i:s');

        $response = $this->actingAs($koor)->post(route('admin.defenses.schedule', $report), [
            'defense_date' => $defenseDate,
            'defense_room' => 'Ruang Sidang 2 Lantai 3',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('internship_reports', [
            'id'             => $report->id,
            'defense_status' => 'terjadwal',
            'defense_room'   => 'Ruang Sidang 2 Lantai 3',
        ]);
    }

    // ══════════════════════════════════════════════════════════════════════════
    // TESTS AUDIT LOGIN & DASHBOARDS (TU, CDC, DPL, DLL.)
    // ══════════════════════════════════════════════════════════════════════════

    /** Login TU berhasil mengarahkan ke /tu/dashboard dan merender 200 tanpa error */
    public function test_login_flow_redirects_and_renders_dashboard_for_tu(): void
    {
        $tu = User::firstOrCreate(
            ['username' => 'tu_test_user'],
            [
                'name'     => 'Staf TU Test',
                'email'    => 'tu_test@simagang.test',
                'role'     => 'tu',
                'password' => \Illuminate\Support\Facades\Hash::make('password'),
            ]
        );

        $response = $this->post(route('login'), [
            'login'    => 'tu_test_user',
            'password' => 'password',
        ]);

        $response->assertRedirect(route('tu.dashboard'));

        $dashResponse = $this->actingAs($tu)->get(route('tu.dashboard'));
        $dashResponse->assertStatus(200);
        $dashResponse->assertSee('Portal Tata Usaha');
        $dashResponse->assertDontSee('RelationNotFoundException');
        $dashResponse->assertDontSee('Attempt to read property "name" on null');
    }

    /** Login CDC berhasil mengarahkan ke /cdc/dashboard dan merender 200 tanpa malformed foreach */
    public function test_login_flow_redirects_and_renders_dashboard_for_cdc(): void
    {
        $cdc = User::firstOrCreate(
            ['username' => 'cdc_test_user'],
            [
                'name'     => 'Admin CDC Test',
                'email'    => 'cdc_test@simagang.test',
                'role'     => 'cdc',
                'password' => \Illuminate\Support\Facades\Hash::make('password'),
            ]
        );

        $response = $this->post(route('login'), [
            'login'    => 'cdc_test_user',
            'password' => 'password',
        ]);

        $response->assertRedirect(route('cdc.dashboard'));

        $dashResponse = $this->actingAs($cdc)->get(route('cdc.dashboard'));
        $dashResponse->assertStatus(200);
        $dashResponse->assertSee('Career Development Center');
        $dashResponse->assertDontSee('Malformed @foreach statement');
    }

    /** Login DPL berhasil mengarahkan ke /dpl/dashboard dan merender 200 */
    public function test_login_flow_redirects_and_renders_dashboard_for_dpl(): void
    {
        $dpl = User::firstOrCreate(
            ['username' => 'dpl_test_user'],
            [
                'name'     => 'Dosen DPL Test',
                'email'    => 'dpl_test@simagang.test',
                'role'     => 'dpl',
                'password' => \Illuminate\Support\Facades\Hash::make('password'),
            ]
        );

        $response = $this->post(route('login'), [
            'login'    => 'dpl_test_user',
            'password' => 'password',
        ]);

        $response->assertRedirect(route('dpl.dashboard'));

        $dashResponse = $this->actingAs($dpl)->get(route('dpl.dashboard'));
        $dashResponse->assertStatus(200);
        $dashResponse->assertSee('Dashboard Dosen Pembimbing Lapangan');
    }

    /** CSRF token mismatch pada login diarahkan kembali ke login dengan flash error */
    public function test_token_mismatch_exception_redirects_gracefully_to_login(): void
    {
        $request = \Illuminate\Http\Request::create('/login', 'POST');
        $exception = new \Illuminate\Session\TokenMismatchException('CSRF token mismatch.');

        $handler = app(\Illuminate\Contracts\Debug\ExceptionHandler::class);
        $response = $handler->render($request, $exception);

        $this->assertEquals(302, $response->getStatusCode());
        $this->assertEquals(route('login'), $response->headers->get('Location'));
    }

    // ══════════════════════════════════════════════════════════════════════════
    // TESTS FIX DIRECTIVE 1: Q12 COMPANY REQUEST, Q5 PRODI/ANGKATAN, Q4 SOLO
    // ══════════════════════════════════════════════════════════════════════════

    /** Q12: Usulan instansi menyimpan seluruh field v3, download aman offer letter, dan salin PIC ke Company saat approve */
    public function test_company_request_v3_fields_secure_download_and_pic_copy_on_approve(): void
    {
        Storage::fake('local');

        $koor = $this->makeKoordinator(['email' => 'koor_q12@test.ac.id']);
        $proposer = $this->makeMahasiswa(['email' => 'proposer_q12@test.com', 'nim' => '202277001']);
        $otherStudent = $this->makeMahasiswa(['email' => 'other_q12@test.com', 'nim' => '202277002']);

        $offerFile = UploadedFile::fake()->create('mou_mitra.pdf', 300, 'application/pdf');

        $this->actingAs($proposer)->post(route('company-requests.store'), [
            'name'              => 'PT Solusi Awan Nusantara',
            'field'             => 'Cloud Infrastructure',
            'type'              => 'swasta',
            'legal_type'        => 'PT',
            'website_url'       => 'https://solusiawan.co.id',
            'offer_letter_file' => $offerFile,
            'job_description'   => 'Junior Cloud & Kubernetes Engineer untuk otomasi deployment.',
            'pic_name'          => 'Dewi Lestari HRD',
            'pic_email'         => 'dewi@solusiawan.co.id',
            'pic_phone'         => '081298761234',
            'work_system'       => 'hybrid',
            'address'           => 'Jl. Sudirman Kav. 88, Jakarta',
            'city'              => 'Jakarta Selatan',
            'quota_estimate'    => 4,
        ])->assertRedirect(route('company-requests.index'));

        $req = \App\Models\CompanyRequest::where('name', 'PT Solusi Awan Nusantara')->firstOrFail();
        $this->assertEquals('PT', $req->legal_type);
        $this->assertEquals('https://solusiawan.co.id', $req->website_url);
        $this->assertEquals('hybrid', $req->work_system);
        $this->assertEquals('Dewi Lestari HRD', $req->pic_name);
        $this->assertEquals('081298761234', $req->pic_phone);
        $this->assertNotNull($req->offer_letter_file);
        Storage::disk('local')->assertExists($req->offer_letter_file);

        // Download aman: pengusul & koordinator diizinkan (200), mahasiswa lain dilarang (403)
        $this->actingAs($proposer)->get(route('company-requests.offer-letter', $req))->assertStatus(200);
        $this->actingAs($koor)->get(route('company-requests.offer-letter', $req))->assertStatus(200);
        $this->actingAs($otherStudent)->get(route('company-requests.offer-letter', $req))->assertStatus(403);

        // Halaman review koordinator menampilkan seluruh detail v3
        $reviewResp = $this->actingAs($koor)->get(route('admin.requests.index'));
        $reviewResp->assertStatus(200);
        $reviewResp->assertSee('PT Solusi Awan Nusantara');
        $reviewResp->assertSee('Hybrid');
        $reviewResp->assertSee('Dewi Lestari HRD');
        $reviewResp->assertSee('dewi@solusiawan.co.id');
        $reviewResp->assertSee('081298761234');
        $reviewResp->assertSee('https://solusiawan.co.id');

        // Approve menyalin pic_name -> contact_person dan pic_phone -> contact_phone pada tabel companies
        $this->actingAs($koor)->post(route('admin.requests.approve', $req))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('companies', [
            'name'           => 'PT Solusi Awan Nusantara',
            'contact_person' => 'Dewi Lestari HRD',
            'contact_phone'  => '081298761234',
            'is_approved'    => true,
        ]);
    }

    /** Q5: Kelompok wajib 1 prodi & 1 angkatan (aggregate, store, addMember, join, create/show filter) */
    public function test_group_enforces_same_prodi_and_angkatan_and_filters_candidates(): void
    {
        $leader = $this->makeMahasiswa([
            'nim'      => '202288001',
            'email'    => 'leader_q5@test.com',
            'prodi'    => 'D4 Teknik Informatika',
            'angkatan' => '2022',
        ]);
        $sameCohort = $this->makeMahasiswa([
            'name'     => 'Kandidat Cocok',
            'nim'      => '202288002',
            'email'    => 'same_q5@test.com',
            'prodi'    => 'D4 Teknik Informatika',
            'angkatan' => '2022',
        ]);
        $diffProdi = $this->makeMahasiswa([
            'name'     => 'Kandidat Beda Prodi',
            'nim'      => '202288003',
            'email'    => 'diffprodi_q5@test.com',
            'prodi'    => 'Teknologi Rekayasa Multimedia',
            'angkatan' => '2022',
        ]);
        $diffAngkatan = $this->makeMahasiswa([
            'name'     => 'Kandidat Beda Angkatan',
            'nim'      => '202388004',
            'email'    => 'diffangk_q5@test.com',
            'prodi'    => 'D4 Teknik Informatika',
            'angkatan' => '2023',
        ]);

        // 1. Halaman create menampilkan info prodi & angkatan otomatis, tanpa dropdown statis, dan memfilter kandidat
        $createResp = $this->actingAs($leader)->get(route('groups.create'));
        $createResp->assertStatus(200);
        $createResp->assertSee('D4 Teknik Informatika');
        $createResp->assertSee('2022');
        $createResp->assertSee('Kandidat Cocok');
        $createResp->assertDontSee('Kandidat Beda Prodi');
        $createResp->assertDontSee('Kandidat Beda Angkatan');
        $createResp->assertDontSee('<select name="prodi"');

        // 2. GroupController@store menolak member_identifiers dari prodi/angkatan berbeda
        $this->actingAs($leader)->post(route('groups.store'), [
            'name'               => 'Tim Lintas Prodi Illegal',
            'max_members'        => 4,
            'member_identifiers' => [$diffProdi->nim],
        ])->assertSessionHasErrors('member_identifiers');
        $this->assertDatabaseMissing('groups', ['name' => 'Tim Lintas Prodi Illegal']);

        // 3. Pembuatan kelompok dengan kandidat satu prodi & angkatan berhasil
        $this->actingAs($leader)->post(route('groups.store'), [
            'name'        => 'Tim Valid Q5',
            'max_members' => 4,
        ])->assertRedirect();
        $group = Group::where('name', 'Tim Valid Q5')->firstOrFail();

        // Halaman show hanya menampilkan kandidat yang cocok
        $showResp = $this->actingAs($leader)->get(route('groups.show', $group));
        $showResp->assertStatus(200);
        $showResp->assertSee('Kandidat Cocok');
        $showResp->assertDontSee('Kandidat Beda Prodi');
        $showResp->assertDontSee('Kandidat Beda Angkatan');

        // Halaman index merender 200 bersih
        $this->actingAs($leader)->get(route('groups.index'))->assertStatus(200);

        // 4. addMember menolak kandidat beda prodi / beda angkatan
        $this->actingAs($leader)->post(route('groups.members.add', $group), [
            'user_id' => $diffProdi->id,
        ])->assertRedirect(route('groups.show', $group))
          ->assertSessionHasErrors('user_id');

        $this->actingAs($leader)->post(route('groups.members.add', $group), [
            'user_id' => $diffAngkatan->id,
        ])->assertRedirect(route('groups.show', $group))
          ->assertSessionHasErrors('user_id');

        // 5. join menolak mahasiswa beda prodi / beda angkatan
        $this->actingAs($diffProdi)->post(route('groups.join', $group))
            ->assertRedirect(route('groups.show', $group))
            ->assertSessionHasErrors('user_id');

        $this->actingAs($diffAngkatan)->post(route('groups.join', $group))
            ->assertRedirect(route('groups.show', $group))
            ->assertSessionHasErrors('user_id');

        // 6. join oleh mahasiswa 1 prodi & 1 angkatan berhasil
        $this->actingAs($sameCohort)->post(route('groups.join', $group))
            ->assertRedirect(route('groups.show', $group))
            ->assertSessionHas('success');
        $this->assertTrue($group->activeMembers()->where('user_id', $sameCohort->id)->exists());

        // 7. Null-safe legacy: mahasiswa dengan prodi/angkatan null tetap diizinkan
        $legacyStudent = User::factory()->create(['role' => 'mahasiswa', 'prodi' => null, 'angkatan' => null]);
        \App\Domain\GroupAggregate::for($group)->addMember($legacyStudent);
        $this->assertTrue($group->activeMembers()->where('user_id', $legacyStudent->id)->exists());
    }

    /** Q4: Mendukung pengajuan jalur individu (Solo) dan pembuatan kelompok max_members = 1 */
    public function test_solo_application_creates_solo_group_and_stores_individu_apply_type(): void
    {
        Storage::fake('local');

        $company = Company::factory()->create([
            'name'        => 'PT Inovasi Mandiri',
            'quota'       => 5,
            'is_active'   => true,
            'is_approved' => true,
        ]);

        // 1. Buat kelompok solo manual dengan max_members = 1 -> berhasil & is_open = false
        $manualSoloStudent = $this->makeMahasiswa(['nim' => '202299001', 'email' => 'manualsolo@test.com']);
        $this->actingAs($manualSoloStudent)->post(route('groups.store'), [
            'name'        => 'Kelompok Solo Manual',
            'max_members' => 1,
        ])->assertRedirect();
        $manualGroup = Group::where('name', 'Kelompok Solo Manual')->firstOrFail();
        $this->assertEquals(1, $manualGroup->max_members);
        $this->assertFalse($manualGroup->is_open);

        // 2. Mahasiswa tanpa kelompok yang sudah lengkapi berkas dasar melihat tombol "Ajukan Sebagai Individu (Solo)" pada detail instansi
        $soloApplicant = $this->makeMahasiswa(['nim' => '202299002', 'email' => 'autosolo@test.com', 'name' => 'Bintang Solo']);
        InitialStudentDocument::create([
            'user_id'        => $soloApplicant->id,
            'krs_file'       => 'documents/autosolo_krs.pdf',
            'cv_file'        => 'documents/autosolo_cv.pdf',
            'ukt_proof_file' => 'documents/autosolo_ukt.pdf',
            'status'         => InitialStudentDocument::STATUS_DRAFT,
        ]);

        $this->actingAs($soloApplicant)->get(route('companies.show', $company))
            ->assertStatus(200)
            ->assertSee('Ajukan Sebagai Individu (Solo)');

        // 3. Submit jalur individu tanpa group_id -> otomatis membuat kelompok solo (max_members=1, is_open=false) & apply_type=individu
        $proposal = UploadedFile::fake()->create('proposal_solo.pdf', 200, 'application/pdf');
        $this->actingAs($soloApplicant)->post(route('companies.apply', $company), [
            'apply_type'       => 'individu',
            'require_proposal' => 1,
            'proposal_file'    => $proposal,
            'notes'            => 'Pengajuan jalur individu MBKM.',
        ])->assertRedirect(route('companies.show', $company))
          ->assertSessionHas('success');

        $autoGroup = Group::where('leader_id', $soloApplicant->id)->firstOrFail();
        $this->assertEquals(1, $autoGroup->max_members);
        $this->assertFalse($autoGroup->is_open);
        $this->assertTrue($autoGroup->activeMembers()->where('user_id', $soloApplicant->id)->exists());

        $this->assertDatabaseHas('internship_applications', [
            'group_id'   => $autoGroup->id,
            'company_id' => $company->id,
            'apply_type' => 'individu',
            'status'     => 'menunggu',
        ]);
    }
}
