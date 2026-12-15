<?php

namespace Tests\Feature;

use App\Models\CocDocument;
use App\Models\CocNotification;
use App\Models\Panel;
use App\Models\Setting;
use App\Models\Template;
use App\Models\User;
use App\Services\WorkflowService;
use App\Support\DummySignature;
use App\Support\Status;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** Skenario penerimaan PRD Bagian 10, disesuaikan dengan alur Excel Role_and_CoC_Workflow_v.1 */
class CocWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    private function u(string $nik): User
    {
        return User::where('nik', $nik)->firstOrFail();
    }

    /** Dokumen baru lewat halaman Buat Dokumen CoC (selalu Form 248) */
    private function newMajor(User $by, array $extra = []): CocDocument
    {
        $this->actingAs($by)->post('/dokumen', $extra + [
            'title' => 'Uji', 'revision' => '0', 'product_type' => 'CN235', 'reason' => 'Uji',
        ])->assertRedirect();

        return CocDocument::latest('id')->first();
    }

    /** $yes berisi kunci "Bagian+NoKriteria.NoButir", mis. D1.a (Form 248) atau F4.g (Form 241) */
    private function answerAll(CocDocument $d, User $by, array $yes = [], string $kind = 'alteration'): void
    {
        if ($d->form_type === 'minor' && ! $d->change_kind) {
            $this->actingAs($this->u('SPV001'))->post("/dokumen/{$d->id}/isi", ['change_kind' => $kind, 'then' => 'save'])->assertRedirect();
            $d->refresh();
        }
        $input = [];
        foreach ($d->answerableQuestions() as $q) {
            $key = $q->criterion->section->code.$q->criterion->number.'.'.$q->number;
            $dec = in_array($key, $yes) ? 'yes' : 'no';
            $input[$q->id] = ['decision' => $dec, 'justification' => 'alasan'];
        }
        $this->actingAs($by)->post("/dokumen/{$d->id}/isi", ['answers' => $input, 'then' => 'save'])->assertRedirect();
    }

    /** Panel 3 (ada di Form 248 dan Form 241) ditugaskan ke CVE003 dan AWO003, sehingga keduanya menjadi Verified By dan Approved By */
    private function assignSignoff(CocDocument $d, User $by): void
    {
        $p3 = Panel::where('number', 3)->first();
        $this->actingAs($by)->put("/penugasan/{$d->id}", ['panels' => [
            $p3->id => [$this->u('CVE003')->id, $this->u('AWO003')->id],
        ]])->assertSessionHasNoErrors();
    }

    /**
     * Form 248 berjawaban No/N/A semua dikirim, sehingga sistem membuat Form 241.
     *
     * @return array{0: CocDocument, 1: CocDocument}
     */
    private function minorChain(User $staff): array
    {
        $major = $this->newMajor($staff);
        $this->assignSignoff($major, $staff);
        $this->answerAll($major, $staff);
        $this->actingAs($staff)->post("/dokumen/{$major->id}/kirim")->assertRedirect();
        $major->refresh();

        return [$major, $major->minorForm];
    }

    /** @return array<string, mixed> isian form Pengaturan dengan nilai bawaan config/coc.php */
    private function defaultSettings(): array
    {
        return [
            'booking_prefix' => 'PTD', 'booking_code' => 'CC', 'booking_pad' => 3, 'booking_reset' => 'yearly',
            'serial_prefix' => 'SN', 'serial_pad' => 4, 'max_per_panel' => 2,
            'copy_assignments_to_minor' => 1, 'justification_required_for' => ['yes'], 'approval_rule' => 'all',
            'timezone' => 'Asia/Jakarta',
        ];
    }

    public function test_at01_at02_login_by_role(): void
    {
        $this->post('/login', ['role' => 'admin', 'username' => 'SPV001', 'password' => 'password'])->assertRedirect('/');
        $this->get('/')->assertSee('Management Pengguna')->assertSee('Total Dokumen CoC');
        $this->post('/logout');
        // peran yang dipilih harus sesuai data role
        $this->post('/login', ['role' => 'admin', 'username' => 'CVE003', 'password' => 'password'])->assertSessionHasErrors('username');
        $this->assertGuest();
        $this->post('/login', ['role' => 'user', 'username' => 'CVE003', 'password' => 'password'])->assertRedirect('/');
        $this->get('/')->assertSee('Tugas Saya')->assertDontSee('Management Pengguna');
        $this->get('/pengguna')->assertForbidden();
        $this->post('/logout');
        $this->post('/login', ['role' => 'user', 'username' => 'CVE003', 'password' => 'salah'])->assertSessionHasErrors('username');
    }

    public function test_at03_user_management_rejects_duplicates_and_requires_panel(): void
    {
        $admin = $this->u('SPV001');
        $p = Panel::where('number', 2)->first();
        $this->actingAs($admin)->post('/pengguna', ['nik' => 'NEW1', 'name' => 'Baru', 'email' => 'baru@x.id', 'role' => 'user', 'password' => 'password123', 'is_active' => 1, 'cve_panels' => [$p->id]])->assertRedirect('/pengguna');
        $this->assertTrue($this->u('NEW1')->load('affiliations')->hasAffiliation('cve', $p->id));
        $this->actingAs($admin)->post('/pengguna', ['nik' => 'NEW1', 'name' => 'Dup', 'email' => 'dup@x.id', 'role' => 'user', 'password' => 'password123', 'aff' => ['staff']])->assertSessionHasErrors('nik');
        $this->actingAs($admin)->post('/pengguna', ['nik' => 'NEW2', 'name' => 'Spv', 'email' => 'n2@x.id', 'role' => 'user', 'password' => 'password123', 'aff' => ['spv']])->assertSessionHasErrors('role');
    }

    public function test_at04_template_versioning_does_not_change_old_documents(): void
    {
        $admin = $this->u('SPV001');
        $old = CocDocument::first();
        $oldCount = $old->questionsForForm()->count();
        $tA = Template::activeOf('A');
        $this->actingAs($admin)->post("/form/{$tA->id}/versi-baru")->assertRedirect();
        $draft = Template::where('type', 'A')->where('status', 'draft')->first();
        $crit = $draft->criteria()->first();
        $this->actingAs($admin)->post("/form/{$draft->id}/kriteria/{$crit->id}/pertanyaan", ['number' => 'X.9', 'text' => 'Baru', 'is_required' => 1])->assertRedirect();
        $this->assertSame($tA->criteria()->count(), $draft->criteria()->count());
        $this->actingAs($admin)->post("/form/{$draft->id}/publikasi")->assertRedirect();
        // template aktif tidak bisa diedit langsung
        $q = $draft->questions()->first();
        $this->actingAs($admin)->put("/pertanyaan/{$q->id}", ['number' => 'x', 'text' => 'x'])->assertStatus(422);
        $this->assertSame($oldCount, $old->fresh()->questionsForForm()->count());
        $new = $this->newMajor($this->u('STF001'));
        $this->assertSame($draft->id, $new->template_id);
        $this->assertSame($oldCount + 1, $new->questionsForForm()->count());
    }

    public function test_at05_at06_booking_number_and_age(): void
    {
        $a = $this->newMajor($this->u('STF001'));
        $b = $this->newMajor($this->u('SPV001'));
        $this->assertMatchesRegularExpression('#^PTD/\d{3}/CC/\d{2}/\d{4}$#', $a->booking_number);
        $this->assertNotSame($a->booking_number, $b->booking_number);
        $this->assertSame(0, $a->ageInDays());
        Carbon::setTestNow(now()->addDays(3));
        $this->actingAs($this->u('STF001'))->put("/dokumen/{$a->id}", ['title' => 'Ubah', 'revision' => '1', 'product_type' => 'X', 'reason' => 'r']);
        $a->refresh();
        $this->assertSame(3, $a->ageInDays());
        $this->assertSame('Ubah', $a->title);
        $this->assertSame(now()->subDays(3)->toDateString(), $a->created_date->toDateString());
        Carbon::setTestNow();
    }

    public function test_new_document_is_form_248_on_template_a_with_creator_as_prepared_by(): void
    {
        $staff = $this->u('STF001');

        $response = $this->actingAs($staff)->post('/dokumen', ['title' => 'Uji', 'revision' => '0', 'product_type' => 'CN235', 'reason' => 'Uji']);

        $doc = CocDocument::latest('id')->first();
        $response->assertRedirect("/penugasan/{$doc->id}");
        $this->assertSame('major', $doc->form_type);
        $this->assertSame('A', $doc->template->type);
        $this->assertNull($doc->parent_document_id);
        $this->assertSame(Status::BELUM_DITUGASKAN, $doc->process_status);
        $this->assertTrue($doc->personnel()->where('kind', 'prepared')->where('user_id', $staff->id)->where('is_creator', true)->exists());
    }

    public function test_cve_creates_form_248_and_lands_on_detail_while_awo_is_forbidden(): void
    {
        $cve = $this->u('CVE003');

        $response = $this->actingAs($cve)->post('/dokumen', ['title' => 'Uji CVE', 'revision' => '0', 'product_type' => 'CN235', 'reason' => 'Uji']);

        $doc = CocDocument::latest('id')->first();
        $response->assertRedirect("/dokumen/{$doc->id}");
        $this->assertSame('Uji CVE', $doc->title);
        $this->assertSame($cve->id, $doc->created_by);
        $this->actingAs($this->u('AWO003'))->get('/dokumen/baru')->assertForbidden();
    }

    public function test_creating_documents_assigns_sequential_serial_numbers_and_ignores_manual_input(): void
    {
        $staff = $this->u('STF001');

        $first = $this->newMajor($staff, ['serial_number' => 'SN-MANUAL', 'approval_target' => 'DGCA', 'reference_number' => 'EST-248-001']);
        $second = $this->newMajor($staff);

        // seeder sudah memakai SN-0001 s.d. SN-0005
        $this->assertSame('SN-0006', $first->serial_number);
        $this->assertSame('SN-0007', $second->serial_number);
        $this->assertNull($first->approval_target);
        $this->assertNull($first->reference_number);
    }

    public function test_generated_serial_number_skips_numbers_already_in_use(): void
    {
        // Serial Number lama yang dulu diketik manual
        CocDocument::where('title', 'Penggantian lampu kabin ke LED')->update(['serial_number' => 'SN-0006']);

        $doc = $this->newMajor($this->u('STF001'));

        $this->assertSame('SN-0007', $doc->serial_number);
    }

    public function test_create_form_shows_form_248_and_generated_serial_number_without_manual_fields(): void
    {
        $response = $this->actingAs($this->u('STF001'))->get('/dokumen/baru');

        $response->assertOk()
            ->assertSee('Major (EST/Form 248)')
            ->assertSee('SN-0006')
            ->assertDontSee('name="serial_number"', false)
            ->assertDontSee('name="approval_target"', false)
            ->assertDontSee('name="reference_number"', false);
    }

    public function test_target_is_completed_through_edit_while_form_241_reference_stays_set_by_system(): void
    {
        $staff = $this->u('STF001');
        [$major, $minor] = $this->minorChain($staff);

        $response = $this->actingAs($staff)->put("/dokumen/{$minor->id}", [
            'title' => 'Uji', 'revision' => '0', 'product_type' => 'CN235', 'reason' => 'Uji',
            'approval_target' => 'DGCA', 'reference_number' => 'EST-248-999',
        ]);

        $response->assertRedirect("/dokumen/{$minor->id}");
        $minor->refresh();
        $this->assertSame('DGCA', $minor->approval_target);
        $this->assertSame($major->booking_number, $minor->reference_number);
    }

    public function test_at07_at08_assignment_rules_and_notification(): void
    {
        $admin = $this->u('SPV001');
        $d = $this->newMajor($this->u('STF001'));
        $p3 = Panel::where('number', 3)->first(); // Questioner Panel 3 (mis. D. GENERAL CRITERIA 1)
        $put = fn (array $panels) => $this->actingAs($admin)->put("/penugasan/{$d->id}", ['panels' => $panels]);

        // bukan anggota panel ditolak
        $put([$p3->id => [$this->u('CVE002')->id]])->assertSessionHasErrors('panels');
        // dipilih dua kali ditolak
        $put([$p3->id => [$this->u('CVE003')->id, $this->u('CVE003')->id]])->assertSessionHasErrors('panels');
        // melebihi batas 2 ditolak
        $put([$p3->id => [$this->u('CVE003')->id, $this->u('AWO003')->id, $this->u('CVE100')->id]])->assertSessionHasErrors('panels');
        $this->assertSame(0, $d->panelAssignments()->count());

        $put([$p3->id => [$this->u('CVE003')->id, $this->u('AWO003')->id]])->assertSessionHasNoErrors();
        $this->assertSame(2, $d->panelAssignments()->count());
        $this->assertSame(Status::DITUGASKAN, $d->fresh()->process_status);
        // AT-16
        $this->assertSame(1, CocNotification::where('user_id', $this->u('CVE003')->id)->where('code', 'N-01')->where('coc_document_id', $d->id)->count());
        $this->assertSame(0, CocNotification::where('user_id', $this->u('CVE004')->id)->where('coc_document_id', $d->id)->count());
    }

    public function test_at08_signoff_follows_panel_assignment_and_ignores_manual_selection(): void
    {
        $admin = $this->u('SPV001');
        $d = $this->newMajor($this->u('STF001'));
        $p3 = Panel::where('number', 3)->first();
        $p7 = Panel::where('number', 7)->first();
        $signoff = fn (string $kind) => $d->personnel()->where('kind', $kind)->with('user')->get()->pluck('user.nik')->sort()->values()->all();

        $this->actingAs($admin)->put("/penugasan/{$d->id}", [
            'panels' => [$p3->id => [$this->u('CVE003')->id, $this->u('AWO003')->id], $p7->id => [$this->u('CVE007')->id]],
            'personnel' => ['verified' => [$this->u('CVE001')->id], 'approved' => [$this->u('AWO001')->id]],
        ])->assertSessionHasNoErrors();

        $this->assertSame(['STF001'], $signoff('prepared'));
        $this->assertSame(['CVE003', 'CVE007'], $signoff('verified'));
        $this->assertSame(['AWO003'], $signoff('approved'));
        $this->assertSame(1, CocNotification::where('code', 'N-02')->where('user_id', $this->u('AWO003')->id)->where('coc_document_id', $d->id)->count());

        // AWO003 dan CVE007 dilepas dari panel, sehingga ikut keluar dari sign-off
        $this->actingAs($admin)->put("/penugasan/{$d->id}", ['panels' => [$p3->id => [$this->u('CVE003')->id]]])->assertSessionHasNoErrors();

        $this->assertSame(['STF001'], $signoff('prepared'));
        $this->assertSame(['CVE003'], $signoff('verified'));
        $this->assertSame([], $signoff('approved'));
    }

    public function test_major_form_cannot_be_submitted_while_panels_have_no_awo_for_approved_by(): void
    {
        $staff = $this->u('STF001');
        $major = $this->newMajor($staff);
        $p3 = Panel::where('number', 3)->first();
        $this->actingAs($staff)->put("/penugasan/{$major->id}", ['panels' => [$p3->id => [$this->u('CVE003')->id]]])->assertSessionHasNoErrors();
        $this->answerAll($major, $staff, ['D1.a']);

        $this->actingAs($staff)->post("/dokumen/{$major->id}/kirim")
            ->assertRedirect("/dokumen/{$major->id}/isi")
            ->assertSessionHas('err', 'Belum ada Approved By: tugaskan minimal satu AWO pada Questioner Panel.');

        $this->assertSame(Status::MENGERJAKAN, $major->fresh()->process_status);
    }

    public function test_approval_request_uses_signoff_from_panels_even_when_outdated_personnel_exist(): void
    {
        $staff = $this->u('STF001');
        $major = $this->newMajor($staff);
        $this->assignSignoff($major, $staff);
        $this->answerAll($major, $staff, ['D1.a']);
        $this->actingAs($staff)->post("/dokumen/{$major->id}/kirim")->assertSessionHasNoErrors();
        // pilihan manual dari sebelum sign-off diturunkan dari penugasan panel
        $major->personnel()->create(['kind' => 'verified', 'user_id' => $this->u('CVE001')->id]);

        $this->actingAs($staff)->post("/dokumen/{$major->id}/ajukan")->assertSessionHasNoErrors();

        $this->assertSame([$this->u('CVE003')->id], $major->approvals()->where('kind', 'verified')->pluck('user_id')->all());
        $this->assertFalse($major->personnel()->where('user_id', $this->u('CVE001')->id)->exists());
    }

    public function test_staff_assigns_personnel_on_own_document(): void
    {
        $staff = $this->u('STF001');
        $cve = $this->u('CVE003');
        $doc = $this->newMajor($staff);
        $p3 = Panel::where('number', 3)->first();

        $response = $this->actingAs($staff)->put("/penugasan/{$doc->id}", ['panels' => [$p3->id => [$cve->id]]]);

        $response->assertRedirect("/dokumen/{$doc->id}")->assertSessionHasNoErrors();
        $this->assertTrue($doc->panelAssignments()->where('panel_id', $p3->id)->where('user_id', $cve->id)->exists());
        $this->assertSame(Status::DITUGASKAN, $doc->fresh()->process_status);
        $this->assertSame(1, CocNotification::where('user_id', $cve->id)->where('code', 'N-01')->where('coc_document_id', $doc->id)->count());
        $this->actingAs($staff)->get('/penugasan')->assertOk()->assertSee($doc->booking_number);
    }

    public function test_staff_cannot_assign_personnel_on_document_of_another_staff(): void
    {
        $doc = $this->newMajor($this->u('STF001'));
        $other = $this->u('STF002');
        $p3 = Panel::where('number', 3)->first();

        $this->actingAs($other)->get("/penugasan/{$doc->id}")->assertForbidden();
        $this->actingAs($other)->put("/penugasan/{$doc->id}", ['panels' => [$p3->id => [$this->u('CVE003')->id]]])->assertForbidden();

        $this->assertSame(0, $doc->panelAssignments()->count());
        $this->assertSame(0, CocNotification::where('code', 'N-01')->where('coc_document_id', $doc->id)->count());
        $this->actingAs($other)->get('/penugasan')->assertOk()->assertDontSee($doc->booking_number);
    }

    public function test_assigned_cve_views_document_but_cannot_assign_personnel(): void
    {
        $doc = CocDocument::where('title', 'Modifikasi bracket antena VHF')->firstOrFail(); // CVE003 ditugaskan pada Panel 3
        $cve = $this->u('CVE003');

        $this->actingAs($cve)->get("/dokumen/{$doc->id}")->assertOk()->assertDontSee("/penugasan/{$doc->id}");
        $this->actingAs($cve)->get("/penugasan/{$doc->id}")->assertForbidden();
        $this->actingAs($cve)->get('/penugasan')->assertForbidden();
    }

    public function test_all_no_na_form_248_creates_form_241_with_same_serial_and_reference(): void
    {
        $staff = $this->u('STF001');
        $major = $this->newMajor($staff);
        $this->assignSignoff($major, $staff);
        $this->answerAll($major, $staff);
        $before = CocDocument::count();

        $response = $this->actingAs($staff)->post("/dokumen/{$major->id}/kirim");

        $major->refresh();
        $minor = $major->minorForm;
        $response->assertRedirect("/dokumen/{$major->id}")
            ->assertSessionHas('ok', "Form dikirim. Status akhir: MINOR. Semua jawaban No/N/A, sistem membuat Form 241 {$minor->booking_number} (Serial Number sama, D. Reference {$major->booking_number}).");
        $this->assertSame('minor', $major->final_status);
        $this->assertSame(Status::PENGISIAN_SELESAI, $major->process_status);
        $this->assertSame($before + 1, CocDocument::count());
        $this->assertSame('minor', $minor->form_type);
        $this->assertSame('B', $minor->template->type);
        $this->assertSame($major->id, $minor->parent_document_id);
        $this->assertSame($major->serial_number, $minor->serial_number);
        $this->assertSame($major->booking_number, $minor->reference_number);
        $this->assertNotSame($major->booking_number, $minor->booking_number);
        $this->assertSame(43, $major->answers()->count()); // jawaban bagian D Form 248 tetap
        $this->assertSame(0, $minor->answers()->count());
        // asumsi butir 26: penugasan Panel 3 disalin, sehingga CVE003 menjadi Verified By Form 241
        $this->assertTrue($minor->personnel()->where('kind', 'verified')->where('user_id', $this->u('CVE003')->id)->exists());
        $this->assertTrue($minor->personnel()->where('kind', 'prepared')->where('user_id', $staff->id)->exists());
        $this->assertSame(1, CocNotification::where('code', 'N-03')->where('coc_document_id', $minor->id)->where('user_id', $staff->id)->count());
    }

    public function test_form_241_copies_panel_assignments_only_for_panels_it_contains(): void
    {
        $admin = $this->u('SPV001');
        $staff = $this->u('STF001');
        $major = $this->newMajor($staff);
        $panels = $major->formPanels()->mapWithKeys(fn (Panel $p) => [$p->id => [$this->u(sprintf('CVE%03d', $p->number))->id]])->all();
        $this->actingAs($admin)->put("/penugasan/{$major->id}", ['panels' => $panels])->assertSessionHasNoErrors();
        $this->answerAll($major, $staff);

        $this->actingAs($staff)->post("/dokumen/{$major->id}/kirim")->assertRedirect();

        $minor = $major->fresh()->minorForm;
        // Panel 0, 2, 3, 6, 7, 8 juga ada di Form 241; Panel 1 (FLIGHT) hanya ada di Form 248
        $this->assertSame([0, 2, 3, 6, 7, 8], $minor->panelAssignments()->with('panel')->get()->pluck('panel.number')->sort()->values()->all());
        // Verified By Form 241 mengikuti panel yang disalin: CVE001 (Panel 1) tidak ikut
        $this->assertSame(['CVE000', 'CVE002', 'CVE003', 'CVE006', 'CVE007', 'CVE008'], $minor->personnel()->where('kind', 'verified')->with('user')->get()->pluck('user.nik')->sort()->values()->all());
        $this->assertSame(Status::DITUGASKAN, $minor->process_status);
        $this->actingAs($admin)->get("/penugasan/{$minor->id}")->assertOk()->assertSee('Panel 4')->assertSee('Form 248 asal');
        $this->actingAs($admin)->get("/dokumen/{$minor->id}/isi")->assertOk()->assertSee('E. Classification of Alteration and Repair');
    }

    public function test_form_248_with_a_yes_is_major_without_new_document(): void
    {
        $staff = $this->u('STF001');
        $major = $this->newMajor($staff);
        $this->assignSignoff($major, $staff);
        $this->answerAll($major, $staff, ['D1.a']);
        $before = CocDocument::count();

        $response = $this->actingAs($staff)->post("/dokumen/{$major->id}/kirim");

        $major->refresh();
        $response->assertRedirect("/dokumen/{$major->id}")->assertSessionHas('ok', 'Form dikirim. Status akhir: MAJOR. Lanjutkan dengan Ajukan Persetujuan.');
        $this->assertSame('major', $major->final_status);
        $this->assertSame('Major Changes to Type Design', $major->classificationLabel());
        $this->assertSame($before, CocDocument::count());
        $this->assertNull($major->minorForm);
    }

    public function test_form_241_with_a_yes_is_classified_major_without_new_document(): void
    {
        $staff = $this->u('STF001');
        [, $minor] = $this->minorChain($staff);
        $this->answerAll($minor, $staff, ['F4.g']);
        $before = CocDocument::count();

        $this->actingAs($staff)->post("/dokumen/{$minor->id}/kirim")->assertRedirect("/dokumen/{$minor->id}");

        $minor->refresh();
        $this->assertSame('major', $minor->final_status);
        $this->assertSame('"Major" Alteration Design', $minor->classificationLabel());
        $this->assertSame(37, $minor->answers()->count()); // bagian F
        $this->assertSame($before, CocDocument::count());
    }

    public function test_incomplete_form_cannot_be_submitted(): void
    {
        $staff = $this->u('STF001');
        $d = $this->newMajor($staff);
        $q = $d->questionsForForm()->first();
        $this->actingAs($staff)->post("/dokumen/{$d->id}/isi", ['answers' => [$q->id => ['decision' => 'yes']], 'then' => 'submit'])->assertRedirect("/dokumen/{$d->id}/isi");
        $this->assertNull($d->fresh()->final_status);
        $this->assertSame(0, CocDocument::where('parent_document_id', $d->id)->count());
    }

    public function test_at13_access_restriction(): void
    {
        $d = CocDocument::where('title', 'Modifikasi bracket antena VHF')->first(); // CVE003 (panel 3) & CVE007 (panel 7) ditugaskan
        $this->actingAs($this->u('CVE005'))->get("/dokumen/{$d->id}")->assertForbidden();
        $this->actingAs($this->u('CVE005'))->post("/dokumen/{$d->id}/isi", ['answers' => []])->assertForbidden();
        $this->actingAs($this->u('CVE003'))->get("/dokumen/{$d->id}/isi")->assertOk()->assertSee('STRUCTURE')->assertDontSee('ROTOR AND DRIVE SYSTEM');
        // CVE003 tidak bisa mengisi pertanyaan panel lain walaupun mengirim ID-nya langsung
        $other = $d->answerableQuestions()->first(fn ($q) => $q->panel->number === 7);
        $mine = $d->answerableQuestions()->first(fn ($q) => $q->panel->number === 3);
        $this->actingAs($this->u('CVE003'))->post("/dokumen/{$d->id}/isi", ['answers' => [$other->id => ['decision' => 'yes'], $mine->id => ['decision' => 'na']]]);
        $this->assertFalse($d->answers()->where('question_id', $other->id)->exists());
        $this->assertSame('na', $d->answers()->where('question_id', $mine->id)->value('decision'));
        $this->actingAs($this->u('CVE003'))->get('/monitoring')->assertForbidden();
    }

    public function test_signoff_without_panel_assignment_does_not_open_document(): void
    {
        $doc = CocDocument::where('title', 'Modifikasi bracket antena VHF')->firstOrFail(); // Panel 3: CVE003 & AWO003, Panel 7: CVE007
        $awo = $this->u('AWO007');
        // Approved By pilihan manual dari sebelum sign-off mengikuti penugasan panel
        $doc->personnel()->create(['kind' => 'approved', 'user_id' => $awo->id]);

        $this->actingAs($awo)->get("/dokumen/{$doc->id}")->assertForbidden();
        $this->actingAs($awo)->get("/dokumen/{$doc->id}/pdf")->assertForbidden();
        $this->actingAs($awo)->get('/tugas-saya')->assertOk()->assertDontSee($doc->booking_number);
    }

    public function test_link_to_other_form_in_chain_is_shown_only_when_that_form_is_assigned_too(): void
    {
        $major = CocDocument::where('title', 'Perbaikan retak minor pada fairing')->firstOrFail(); // Form 248 Minor
        $minor = $major->minorForm; // Panel 4 hanya ada di Form 241 dan ditugaskan ke CVE004
        $linkToMajor = 'href="'.route('documents.show', $major).'"';

        $this->actingAs($this->u('CVE004'))->get("/dokumen/{$minor->id}")->assertOk()->assertSee($major->booking_number)->assertDontSee($linkToMajor, false);
        $this->actingAs($this->u('CVE004'))->get("/dokumen/{$minor->id}/isi")->assertOk()->assertDontSee($linkToMajor, false);
        $this->actingAs($this->u('CVE004'))->get("/dokumen/{$major->id}")->assertForbidden();
        $this->actingAs($this->u('CVE003'))->get("/dokumen/{$minor->id}")->assertOk()->assertSee($linkToMajor, false);
    }

    public function test_verifier_removed_from_panel_loses_access_and_keeps_unlinked_history(): void
    {
        $staff = $this->u('STF001');
        $cve = $this->u('CVE003');
        $major = $this->newMajor($staff);
        $this->assignSignoff($major, $staff);
        $this->answerAll($major, $staff, ['D1.a']);
        $this->actingAs($staff)->post("/dokumen/{$major->id}/kirim");
        $this->actingAs($staff)->post("/dokumen/{$major->id}/ajukan");
        $this->actingAs($cve)->post("/persetujuan/{$major->id}", ['action' => 'reject', 'comment' => 'Perbaiki D1.a']);
        $p3 = Panel::where('number', 3)->first();

        // Setelah dikembalikan untuk revisi, Staff mengganti CVE003 dengan CVE100 pada Panel 3
        $this->actingAs($staff)->put("/penugasan/{$major->id}", ['panels' => [$p3->id => [$this->u('CVE100')->id, $this->u('AWO003')->id]]])
            ->assertSessionHasNoErrors();

        $this->actingAs($cve)->get("/dokumen/{$major->id}")->assertForbidden();
        $this->actingAs($cve)->get('/tugas-saya')->assertOk()->assertDontSee($major->booking_number);
        $this->actingAs($cve)->get('/persetujuan')->assertOk()->assertSee($major->booking_number)
            ->assertDontSee('href="'.route('documents.show', $major).'"', false);
        $this->actingAs($this->u('CVE100'))->get("/dokumen/{$major->id}")->assertOk();
    }

    public function test_minor_section_e_selects_alteration_or_repair_items(): void
    {
        $staff = $this->u('STF001');
        [, $d] = $this->minorChain($staff);
        // E belum dipilih: kiriman ditolak
        $this->actingAs($staff)->post("/dokumen/{$d->id}/kirim");
        $this->assertNull($d->fresh()->final_status);

        $this->actingAs($staff)->post("/dokumen/{$d->id}/isi", ['change_kind' => 'repair', 'then' => 'save']);
        $d->refresh();
        $sections = $d->answerableQuestions()->map(fn ($q) => $q->criterion->section->code)->unique()->values()->all();
        $this->assertSame(['G'], $sections);
        $this->assertSame(49, $d->answerableQuestions()->count());
        $this->actingAs($staff)->get("/dokumen/{$d->id}/isi")->assertSee('AIRFRAME MAJOR REPAIR')->assertDontSee('AIRFRAME MAJOR ALTERATION');

        $this->answerAll($d, $staff);
        $this->actingAs($staff)->post("/dokumen/{$d->id}/kirim");
        $d->refresh();
        $this->assertSame('minor', $d->final_status);
        $this->assertSame('"Minor" Repair Design', $d->classificationLabel());
    }

    public function test_question_panels_follow_excel(): void
    {
        $tA = Template::activeOf('A');
        $panelOf = fn (string $crit, string $num) => $tA->questions()->whereHas('criterion', fn ($q) => $q->where('name', $crit))
            ->where('number', $num)->first()?->panel?->number;
        $this->assertSame(3, $panelOf('GENERAL CRITERIA', '1'));
        $this->assertSame(2, $panelOf('GENERAL CRITERIA', '6'));
        $this->assertSame(0, $panelOf('GENERAL CRITERIA', 'h'));
        $this->assertSame(8, $panelOf('CABIN SAFETY', 'a.6'));
        $this->assertSame(1, $panelOf('FLIGHT', 'c'));
        $this->assertSame(6, $panelOf('SYSTEM', 'b.2'));
        $this->assertNull($panelOf('SYSTEM', 'b')); // judul butir
        $this->assertSame(6, $panelOf('POWER-PLANT INSTALLATION', 'b'));
    }

    public function test_cve_verification_must_finish_before_awo_can_approve(): void
    {
        $staff = $this->u('STF001');
        $cve = $this->u('CVE003');
        $awo = $this->u('AWO003');
        $major = $this->newMajor($staff);
        $this->assignSignoff($major, $staff);
        $this->answerAll($major, $staff, ['D1.a']);
        $this->actingAs($staff)->post("/dokumen/{$major->id}/kirim");
        $this->actingAs($staff)->post("/dokumen/{$major->id}/ajukan")->assertSessionHasNoErrors();

        $this->assertSame(Status::MENUNGGU_VERIFIKASI, $major->fresh()->process_status);
        $this->assertSame(['verified'], $major->approvals()->pluck('kind')->unique()->values()->all());
        $this->assertSame(1, CocNotification::where('code', 'N-05')->where('user_id', $cve->id)->where('coc_document_id', $major->id)->count());
        $this->assertSame(0, CocNotification::where('code', 'N-05')->where('user_id', $awo->id)->where('coc_document_id', $major->id)->count());

        // AWO belum memiliki tugas selama verifikasi CVE belum selesai
        $this->actingAs($awo)->post("/persetujuan/{$major->id}", ['action' => 'approve'])->assertSessionHasErrors('approval');
        $this->assertSame(Status::MENUNGGU_VERIFIKASI, $major->fresh()->process_status);

        $this->actingAs($cve)->post("/persetujuan/{$major->id}", ['action' => 'approve'])->assertRedirect('/persetujuan');
        $this->assertSame(Status::MENUNGGU_PERSETUJUAN, $major->fresh()->process_status);
        $this->assertTrue($major->approvals()->where('kind', 'approved')->where('user_id', $awo->id)->where('action', 'pending')->exists());
        $this->assertSame(1, CocNotification::where('code', 'N-05')->where('user_id', $awo->id)->where('coc_document_id', $major->id)->count());

        $this->actingAs($awo)->post("/persetujuan/{$major->id}", ['action' => 'approve'])->assertRedirect('/persetujuan');
        $major->refresh();
        $this->assertSame(Status::DISETUJUI, $major->process_status);
        $this->assertNotNull($major->archive); // AT-15
        $this->actingAs($this->u('SPV001'))->get('/arsip')->assertOk()->assertSee($major->booking_number);
        $this->actingAs($this->u('SPV001'))->get("/arsip/{$major->archive->id}/unduh")->assertOk();
    }

    public function test_rejected_verification_returns_document_for_revision_and_restarts_at_cve(): void
    {
        $staff = $this->u('STF001');
        $cve = $this->u('CVE003');
        $major = $this->newMajor($staff);
        $this->assignSignoff($major, $staff);
        $this->answerAll($major, $staff, ['D1.a']);
        $this->actingAs($staff)->post("/dokumen/{$major->id}/kirim");
        $this->actingAs($staff)->post("/dokumen/{$major->id}/ajukan");

        $this->actingAs($this->u('CVE002'))->post("/persetujuan/{$major->id}", ['action' => 'approve'])->assertSessionHasErrors('approval');
        $this->actingAs($cve)->post("/persetujuan/{$major->id}", ['action' => 'reject'])
            ->assertSessionHasErrors(['comment' => 'Isi alasan agar pembuat dokumen tahu apa yang perlu direvisi.']);
        $this->actingAs($cve)->post("/persetujuan/{$major->id}", ['action' => 'reject', 'comment' => 'Perbaiki D1.a'])->assertRedirect('/persetujuan');

        $this->assertSame(Status::PERLU_REVISI, $major->fresh()->process_status);
        $this->assertSame(0, $major->approvals()->where('action', 'pending')->count());
        $this->assertSame(1, CocNotification::where('code', 'N-06')->where('user_id', $staff->id)->where('coc_document_id', $major->id)->count());

        $this->actingAs($staff)->post("/dokumen/{$major->id}/kirim");
        $this->actingAs($staff)->post("/dokumen/{$major->id}/ajukan")->assertSessionHasNoErrors();
        $this->assertSame(Status::MENUNGGU_VERIFIKASI, $major->fresh()->process_status);
        $this->assertSame(2, $major->approvals()->where('action', 'pending')->where('kind', 'verified')->value('round'));
    }

    public function test_minor_chain_is_approved_from_form_241_together_with_its_form_248(): void
    {
        $staff = $this->u('STF001');
        [$major, $minor] = $this->minorChain($staff);
        $this->actingAs($staff)->post("/dokumen/{$major->id}/ajukan")
            ->assertSessionHasErrors(['approval' => "Form 248 berklasifikasi Minor dilanjutkan ke Form 241 {$minor->booking_number}; ajukan persetujuan dari Form 241."]);
        $this->answerAll($minor, $staff);
        $this->actingAs($staff)->post("/dokumen/{$minor->id}/kirim");
        $this->actingAs($staff)->post("/dokumen/{$minor->id}/ajukan")->assertSessionHasNoErrors();

        $this->actingAs($this->u('CVE003'))->post("/persetujuan/{$minor->id}", ['action' => 'approve']);
        $this->actingAs($this->u('AWO003'))->post("/persetujuan/{$minor->id}", ['action' => 'approve'])->assertRedirect('/persetujuan');

        $major->refresh();
        $minor->refresh();
        $this->assertSame(Status::DISETUJUI, $minor->process_status);
        $this->assertSame(Status::DISETUJUI, $major->process_status);
        $this->assertNotNull($minor->archive);
        $this->assertNotNull($major->archive);
    }

    /**
     * Isi bagian APPROVAL PDF: NIK personel sign-off dan waktu tanda tangannya (null = belum ditandatangani).
     *
     * @return array<string, list<array{0: string, 1: string|null}>>
     */
    private function signatures(CocDocument $d): array
    {
        return array_map(
            fn (array $rows) => array_map(fn (array $row) => [$row['user']->nik, $row['signed_at']?->toDateTimeString()], $rows),
            app(WorkflowService::class)->signoffSheet($d->fresh()),
        );
    }

    /** Form 248 Major milik STF001 dengan Verified By CVE003 dan Approved By AWO003: dikirim 15 Des 09.00, diverifikasi 16 Des 10.30 */
    private function majorVerifiedByCve(): CocDocument
    {
        $staff = $this->u('STF001');
        $major = $this->newMajor($staff);
        $this->assignSignoff($major, $staff);
        $this->answerAll($major, $staff, ['D1.a']);
        $this->travelTo('2026-12-15 09:00:00');
        $this->actingAs($staff)->post("/dokumen/{$major->id}/kirim");
        $this->actingAs($staff)->post("/dokumen/{$major->id}/ajukan");
        $this->travelTo('2026-12-16 10:30:00');
        $this->actingAs($this->u('CVE003'))->post("/persetujuan/{$major->id}", ['action' => 'approve'])->assertRedirect('/persetujuan');

        return $major->fresh();
    }

    public function test_pdf_signs_prepared_by_at_submission_and_verifier_at_verification_while_approver_stays_unsigned(): void
    {
        $major = $this->majorVerifiedByCve();

        $signed = $this->signatures($major);

        $this->assertSame([
            'prepared' => [['STF001', '2026-12-15 09:00:00']],
            'verified' => [['CVE003', '2026-12-16 10:30:00']],
            'approved' => [['AWO003', null]],
        ], $signed);
    }

    public function test_pdf_prints_signature_images_only_for_signed_personnel(): void
    {
        $major = $this->majorVerifiedByCve();

        $html = view('pdf.document', [
            'doc' => $major, 'questions' => collect(), 'answers' => collect(),
            'signoffs' => app(WorkflowService::class)->signoffSheet($major),
        ])->render();

        $this->assertStringContainsString(DummySignature::dataUri($this->u('STF001')), $html);
        $this->assertStringContainsString(DummySignature::dataUri($this->u('CVE003')), $html);
        $this->assertStringNotContainsString(DummySignature::dataUri($this->u('AWO003')), $html);
    }

    public function test_pdf_drops_signatures_of_rejected_round_and_signs_prepared_by_again_on_resubmission(): void
    {
        $staff = $this->u('STF001');
        $major = $this->newMajor($staff);
        $this->actingAs($staff)->put("/penugasan/{$major->id}", ['panels' => [
            Panel::where('number', 3)->value('id') => [$this->u('CVE003')->id, $this->u('AWO003')->id],
            Panel::where('number', 7)->value('id') => [$this->u('CVE007')->id],
        ]])->assertSessionHasNoErrors();
        $this->answerAll($major, $staff, ['D1.a']);
        $this->actingAs($staff)->post("/dokumen/{$major->id}/kirim");
        $this->actingAs($staff)->post("/dokumen/{$major->id}/ajukan");
        $this->actingAs($this->u('CVE003'))->post("/persetujuan/{$major->id}", ['action' => 'approve']);
        $this->actingAs($this->u('CVE007'))->post("/persetujuan/{$major->id}", ['action' => 'reject', 'comment' => 'Lengkapi justifikasi']);
        $returned = $this->signatures($major);
        $this->travelTo('2026-12-17 08:00:00');

        $this->actingAs($staff)->post("/dokumen/{$major->id}/kirim")->assertSessionHasNoErrors();

        $this->assertSame([
            'prepared' => [['STF001', null]],
            'verified' => [['CVE003', null], ['CVE007', null]],
            'approved' => [['AWO003', null]],
        ], $returned);
        $this->assertSame([
            'prepared' => [['STF001', '2026-12-17 08:00:00']],
            'verified' => [['CVE003', null], ['CVE007', null]],
            'approved' => [['AWO003', null]],
        ], $this->signatures($major));
    }

    public function test_form_248_pdf_carries_signatures_given_on_its_form_241(): void
    {
        $staff = $this->u('STF001');
        $this->travelTo('2026-12-15 09:00:00');
        [$major, $minor] = $this->minorChain($staff);
        $this->answerAll($minor, $staff);
        $this->actingAs($staff)->post("/dokumen/{$minor->id}/kirim");
        $this->actingAs($staff)->post("/dokumen/{$minor->id}/ajukan");
        $this->travelTo('2026-12-18 13:00:00');
        $this->actingAs($this->u('CVE003'))->post("/persetujuan/{$minor->id}", ['action' => 'approve']);
        $this->travelTo('2026-12-19 14:00:00');

        $this->actingAs($this->u('AWO003'))->post("/persetujuan/{$minor->id}", ['action' => 'approve'])->assertRedirect('/persetujuan');

        $this->assertSame([
            'prepared' => [['STF001', '2026-12-15 09:00:00']],
            'verified' => [['CVE003', '2026-12-18 13:00:00']],
            'approved' => [['AWO003', '2026-12-19 14:00:00']],
        ], $this->signatures($major));
    }

    public function test_user_edit_page_previews_that_users_dummy_signature(): void
    {
        $cve = $this->u('CVE003');

        $response = $this->actingAs($this->u('SPV001'))->get("/pengguna/{$cve->id}/edit");

        $response->assertOk();
        $response->assertSee(DummySignature::dataUri($cve), false);
    }

    public function test_only_admin_can_reclassify_form_248_that_already_created_form_241(): void
    {
        $staff = $this->u('STF001');
        [$major, $minor] = $this->minorChain($staff);
        $this->answerAll($minor, $staff);
        $this->actingAs($staff)->post("/dokumen/{$minor->id}/kirim");
        $this->actingAs($staff)->post("/dokumen/{$minor->id}/ajukan");
        $this->actingAs($this->u('CVE003'))->post("/persetujuan/{$minor->id}", ['action' => 'reject', 'comment' => 'Klasifikasi Form 248 perlu ditinjau']);
        $this->assertSame(Status::PERLU_REVISI, $major->fresh()->process_status); // Form 248 ikut dikembalikan
        $this->answerAll($major->fresh(), $staff, ['D1.a']);

        $this->actingAs($staff)->post("/dokumen/{$major->id}/kirim")
            ->assertRedirect("/dokumen/{$major->id}/isi")
            ->assertSessionHas('err', "Form 241 {$minor->booking_number} sudah dibuat dari Form 248 ini, sehingga klasifikasi tidak dapat diubah menjadi Major tanpa Admin. Hubungi Admin.");
        $this->assertSame('minor', $major->fresh()->final_status);
        $this->assertSame(Status::PERLU_REVISI, $major->fresh()->process_status);

        $this->actingAs($this->u('SPV001'))->post("/dokumen/{$major->id}/kirim")->assertRedirect("/dokumen/{$major->id}");
        $major->refresh();
        $minor->refresh();
        $this->assertSame('major', $major->final_status);
        $this->assertTrue($minor->isSuperseded());
        // Form 241 tidak dilanjutkan; persetujuan diajukan dari Form 248
        $this->actingAs($staff)->post("/dokumen/{$minor->id}/isi", ['answers' => []])->assertForbidden();
        $this->actingAs($staff)->post("/dokumen/{$major->id}/ajukan")->assertSessionHasNoErrors();
        $this->assertSame(Status::MENUNGGU_VERIFIKASI, $major->fresh()->process_status);
    }

    public function test_manager_closes_approved_coc_and_the_close_is_logged(): void
    {
        $doc = CocDocument::where('title', 'Penambahan tangki bahan bakar tambahan')->firstOrFail(); // Form 248 Major disetujui
        $mgr = $this->u('MGR001');
        $this->actingAs($mgr)->get("/dokumen/{$doc->id}")->assertOk()->assertSee('Tutup CoC');

        $response = $this->actingAs($mgr)->post("/dokumen/{$doc->id}/tutup");

        $response->assertRedirect()->assertSessionHas('ok', "CoC {$doc->booking_number} ditutup.");
        $this->assertSame(Status::DITUTUP, $doc->fresh()->process_status);
        $this->assertDatabaseHas('activity_logs', ['action' => 'document.closed', 'subject_id' => $doc->id, 'user_id' => $mgr->id]);
    }

    public function test_closing_minor_chain_closes_form_248_and_form_241(): void
    {
        $staff = $this->u('STF001');
        $mgr = $this->u('MGR001');
        [$major, $minor] = $this->minorChain($staff);
        $this->answerAll($minor, $staff);
        $this->actingAs($staff)->post("/dokumen/{$minor->id}/kirim");
        $this->actingAs($staff)->post("/dokumen/{$minor->id}/ajukan");
        $this->actingAs($this->u('CVE003'))->post("/persetujuan/{$minor->id}", ['action' => 'approve']);
        $this->actingAs($this->u('AWO003'))->post("/persetujuan/{$minor->id}", ['action' => 'approve']);

        $this->actingAs($mgr)->post("/dokumen/{$minor->id}/tutup")->assertRedirect();

        $this->assertSame(Status::DITUTUP, $major->fresh()->process_status);
        $this->assertSame(Status::DITUTUP, $minor->fresh()->process_status);
        $this->assertDatabaseHas('activity_logs', ['action' => 'document.closed', 'subject_id' => $major->id, 'user_id' => $mgr->id]);
        $this->assertDatabaseHas('activity_logs', ['action' => 'document.closed', 'subject_id' => $minor->id, 'user_id' => $mgr->id]);
    }

    public function test_supervisor_cannot_close_coc(): void
    {
        $doc = CocDocument::where('title', 'Penambahan tangki bahan bakar tambahan')->firstOrFail();
        $spv = $this->u('SPV001');
        $this->actingAs($spv)->get("/dokumen/{$doc->id}")->assertOk()->assertDontSee('Tutup CoC');

        $this->actingAs($spv)->post("/dokumen/{$doc->id}/tutup")->assertForbidden();

        $this->assertSame(Status::DISETUJUI, $doc->fresh()->process_status);
    }

    public function test_manager_cannot_close_coc_that_is_not_approved(): void
    {
        $doc = CocDocument::where('title', 'Modifikasi bracket antena VHF')->firstOrFail();

        $this->actingAs($this->u('MGR001'))->post("/dokumen/{$doc->id}/tutup")
            ->assertSessionHasErrors(['close' => 'Hanya rangkaian CoC yang seluruh dokumennya sudah disetujui yang dapat ditutup.']);

        $this->assertSame(Status::MENGERJAKAN, $doc->fresh()->process_status);
    }

    /** @return array<string, array{0: string}> */
    public static function usersOtherThanManager(): array
    {
        return ['Spv (Admin)' => ['SPV001'], 'Staff' => ['STF001'], 'CVE' => ['CVE003']];
    }

    #[DataProvider('usersOtherThanManager')]
    public function test_settings_are_forbidden_for_users_other_than_manager(string $nik): void
    {
        $user = $this->u($nik);

        $this->actingAs($user)->get('/pengaturan')->assertForbidden();
        $this->actingAs($user)->put('/pengaturan', ['max_per_panel' => 1] + $this->defaultSettings())->assertForbidden();

        $this->assertSame(0, Setting::count());
    }

    public function test_manager_saves_settings_that_apply_to_assignment_limits(): void
    {
        $mgr = $this->u('MGR001');
        $this->actingAs($mgr)->get('/pengaturan')->assertOk()->assertSee('Maks. personel per panel');

        $this->actingAs($mgr)->put('/pengaturan', ['max_per_panel' => 1] + $this->defaultSettings())
            ->assertRedirect('/pengaturan')
            ->assertSessionHas('ok', 'Pengaturan tersimpan (1 nilai diubah).');

        $this->assertSame(1, Setting::where('key', 'max_per_panel')->value('value'));
        $this->assertSame(1, Setting::count());
        $this->assertDatabaseHas('activity_logs', ['action' => 'settings.updated', 'user_id' => $mgr->id]);
        $doc = $this->newMajor($this->u('STF001'));
        $p3 = Panel::where('number', 3)->first();
        $this->actingAs($this->u('SPV001'))->put("/penugasan/{$doc->id}", ['panels' => [$p3->id => [$this->u('CVE003')->id, $this->u('AWO003')->id]]])
            ->assertSessionHasErrors(['panels' => 'Panel 3: maksimal 1 personel.']);
        $this->assertSame(0, $doc->panelAssignments()->count());
    }

    public function test_saving_default_value_removes_stored_setting(): void
    {
        $mgr = $this->u('MGR001');
        $this->actingAs($mgr)->put('/pengaturan', ['max_per_panel' => 1] + $this->defaultSettings());

        $this->actingAs($mgr)->put('/pengaturan', $this->defaultSettings())->assertSessionHas('ok', 'Pengaturan tersimpan (1 nilai diubah).');

        $this->assertSame(0, Setting::count());
        // batas kembali ke nilai bawaan config/coc.php (2 personel per panel)
        $doc = $this->newMajor($this->u('STF001'));
        $p3 = Panel::where('number', 3)->first();
        $this->actingAs($this->u('SPV001'))->put("/penugasan/{$doc->id}", ['panels' => [$p3->id => [$this->u('CVE003')->id, $this->u('AWO003')->id]]])
            ->assertSessionHasNoErrors();
        $this->assertSame(2, $doc->panelAssignments()->count());
    }

    public function test_settings_reject_value_outside_allowed_range(): void
    {
        $this->actingAs($this->u('MGR001'))->put('/pengaturan', ['max_per_panel' => 0] + $this->defaultSettings())
            ->assertSessionHasErrors(['max_per_panel' => 'The Penugasan – Maks. personel per panel field must be between 1 and 10.']);

        $this->assertSame(0, Setting::count());
    }

    public function test_all_pages_render(): void
    {
        $admin = $this->u('SPV001');
        $d = CocDocument::where('form_type', 'major')->first();
        $m = CocDocument::where('form_type', 'minor')->first();
        $t = Template::first();
        foreach (['/', '/dokumen', '/dokumen/baru', "/dokumen/{$d->id}", "/dokumen/{$d->id}/isi", "/dokumen/{$d->id}/edit", '/penugasan', "/penugasan/{$d->id}",
            "/dokumen/{$m->id}", "/dokumen/{$m->id}/isi", "/dokumen/{$m->id}/pdf", '/persetujuan',
            '/monitoring', '/arsip', '/form', "/form/{$t->id}", "/form/{$t->id}/pratinjau", '/pengguna', '/pengguna/baru', '/notifikasi', "/dokumen/{$d->id}/pdf"] as $url) {
            $this->actingAs($admin)->get($url)->assertOk();
        }
        foreach (['/', '/pengaturan', '/dokumen'] as $url) {
            $this->actingAs($this->u('MGR001'))->get($url)->assertOk();
        }
        foreach (['STF001', 'CVE003', 'AWO003'] as $nik) {
            foreach (['/', '/tugas-saya', '/persetujuan', '/notifikasi'] as $url) {
                $this->actingAs($this->u($nik))->get($url)->assertOk();
            }
        }
        $this->actingAs($this->u('STF001'))->get('/penugasan')->assertOk();
    }
}
