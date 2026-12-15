<?php

namespace Database\Seeders;

use App\Models\CocDocument;
use App\Models\User;
use App\Services\WorkflowService;
use App\Support\Status;
use Illuminate\Database\Seeder;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Data dummy tambahan: dua dokumen untuk setiap status proses (18 dokumen dari 16 rangkaian CoC).
 * Dokumen dibuat lewat WorkflowService seperti di aplikasi, memakai akun demo DatabaseSeeder, dan hanya
 * menambah data (tidak menghapus apa pun), sehingga aman untuk database yang sedang dipakai:
 *
 *     php artisan db:seed --class=DummyDocumentSeeder
 *
 * Bila dokumen dummy sudah ada, seeder tidak menambahkannya lagi.
 */
class DummyDocumentSeeder extends Seeder
{
    /** Justification untuk setiap Decision; selalu diisi agar lolos pengaturan wajib justification apa pun */
    private const JUSTIFICATIONS = [
        'yes' => 'Perubahan memengaruhi karakteristik yang dinilai pada butir ini.',
        'no' => 'Tidak terdampak oleh perubahan ini.',
        'na' => 'Tidak berlaku untuk konfigurasi ini.',
    ];

    /** Komentar saat personel memverifikasi (Verified By) atau menyetujui (Approved By) */
    private const APPROVAL_COMMENTS = [
        'verified' => 'Jawaban dan justification sudah diperiksa.',
        'approved' => 'Sesuai.',
    ];

    /** @var array<string, User> */
    private array $users = [];

    public function __construct(private WorkflowService $workflow) {}

    public function run(): void
    {
        $documents = $this->documents();
        if (CocDocument::whereIn('title', array_column($documents, 'title'))->exists()) {
            $this->command?->warn('Dokumen dummy sudah ada, sehingga tidak ditambahkan lagi.');

            return;
        }
        $lastId = (int) CocDocument::max('id');

        try {
            DB::transaction(function () use ($documents) {
                foreach ($documents as $coc) {
                    $this->build($coc);
                }
            });
        } finally {
            Auth::forgetUser();
        }

        $this->command?->table(['Booking Number', 'Form', 'Status', 'Judul'], CocDocument::where('id', '>', $lastId)->orderBy('id')->get()
            ->map(fn (CocDocument $d) => [$d->booking_number, $d->formLabel(), Status::LABELS[$d->process_status], $d->title])->all());
    }

    /**
     * Rangkaian CoC dummy, dari yang paling jauh di alur. 'status' = status akhir yang dituju; 'panels' = nomor
     * panel => NIK (CVE menjadi Verified By, AWO menjadi Approved By). 'minor' = Form 248 dijawab No/N/A semua
     * sehingga sistem membuat Form 241; alurnya berlanjut di Form 241 sampai 'status' di dalamnya, sedangkan
     * Form 248 menunggu di Pengisian Selesai lalu ikut disetujui bersama Form 241.
     *
     * @return array<int, array{title: string, product: string, reason: string, by: string, status?: string, panels?: array<int, string|array<int, string>>, answered?: array<int, int>, verified?: int, rejected_by?: string, comment?: string, minor?: array{change_kind: string, justification: string, panels: array<int, string|array<int, string>>, status: string}}>
     */
    private function documents(): array
    {
        return [
            // Ditutup: Form 248 Major disetujui lalu ditutup Mgr
            ['title' => 'Pemasangan sistem TCAS II', 'product' => 'CN235-220', 'reason' => 'Persyaratan operator untuk rute dengan lalu lintas padat', 'by' => 'STF001',
                'panels' => [1 => ['CVE001', 'AWO001'], 3 => 'CVE003', 7 => 'CVE007'], 'status' => Status::DITUTUP],
            ['title' => 'Modifikasi ruang kargo untuk evakuasi medis', 'product' => 'NC212i', 'reason' => 'Permintaan pelanggan untuk misi medevac', 'by' => 'STF002',
                'panels' => [0 => 'CVE000', 2 => ['CVE002', 'AWO002'], 8 => 'CVE008'], 'status' => Status::DITUTUP],

            // Disetujui: rangkaian Minor (Form 248 + Form 241 Alteration) disetujui sekaligus dari Form 241
            ['title' => 'Penggantian karpet kabin dengan material tahan api', 'product' => 'N219', 'reason' => 'Material lama tidak diproduksi lagi oleh pemasok', 'by' => 'STF001',
                'panels' => [0 => 'CVE000', 3 => ['CVE003', 'AWO003'], 6 => 'CVE006', 8 => 'CVE008'],
                'minor' => ['change_kind' => 'alteration', 'justification' => 'Perubahan desain material kabin, bukan perbaikan kerusakan.', 'panels' => [4 => 'CVE004'], 'status' => Status::DISETUJUI]],

            // Perlu Revisi: ditolak saat verifikasi CVE dan saat persetujuan AWO
            ['title' => 'Penambahan antena SATCOM pada fuselage atas', 'product' => 'CN235-220', 'reason' => 'Kebutuhan komunikasi satelit untuk operasi jarak jauh', 'by' => 'STF002',
                'panels' => [1 => 'CVE001', 2 => 'CVE002', 7 => ['CVE007', 'AWO007']], 'status' => Status::PERLU_REVISI, 'rejected_by' => 'verified',
                'comment' => 'Justification belum menjelaskan dampak beban antena terhadap struktur fuselage. Mohon dilengkapi.'],
            ['title' => 'Perubahan konfigurasi kursi kabin VIP', 'product' => 'NC212i', 'reason' => 'Konversi pesawat untuk transportasi VIP', 'by' => 'STF001',
                'panels' => [0 => 'CVE000', 6 => ['CVE006', 'AWO006'], 8 => 'CVE008'], 'status' => Status::PERLU_REVISI, 'rejected_by' => 'approved',
                'comment' => 'Perlu analisis tambahan untuk jalur evakuasi darurat pada konfigurasi kursi baru.'],

            // Menunggu Persetujuan: seluruh CVE sudah memverifikasi, AWO belum memutuskan
            ['title' => 'Pemasangan kamera pengawas EO/IR', 'product' => 'CN235-220 MPA', 'reason' => 'Kebutuhan misi patroli maritim', 'by' => 'STF001',
                'panels' => [1 => 'CVE001', 3 => ['CVE100', 'AWO003'], 7 => 'CVE007'], 'status' => Status::MENUNGGU_PERSETUJUAN],
            ['title' => 'Pemasangan tangki bahan bakar feri', 'product' => 'N219', 'reason' => 'Penerbangan feri jarak jauh ke lokasi pelanggan', 'by' => 'STF002',
                'panels' => [2 => ['CVE002', 'AWO002'], 6 => 'CVE006'], 'status' => Status::MENUNGGU_PERSETUJUAN],

            // Menunggu Verifikasi: Form 248 Major (satu dari tiga CVE sudah memverifikasi) dan Form 241 Repair.
            // Pengisian Selesai: Form 248 rangkaian Minor tersebut, dan Form 248 Major yang belum diajukan.
            ['title' => 'Pemasangan weather radar generasi baru', 'product' => 'NC212i', 'reason' => 'Peningkatan keselamatan operasi pada cuaca buruk', 'by' => 'SPV001',
                'panels' => [0 => ['CVE000', 'AWO000'], 1 => 'CVE001', 8 => 'CVE008'], 'status' => Status::MENUNGGU_VERIFIKASI, 'verified' => 1],
            ['title' => 'Perbaikan korosi pada floor beam kabin', 'product' => 'CN235-220', 'reason' => 'Temuan korosi saat inspeksi berkala', 'by' => 'STF002',
                'panels' => [3 => ['CVE003', 'AWO003'], 6 => 'CVE006', 7 => 'CVE007'],
                'minor' => ['change_kind' => 'repair', 'justification' => 'Mengembalikan floor beam ke kondisi laik terbang sesuai desain asal.', 'panels' => [4 => 'CVE004', 5 => ['CVE005', 'AWO005']], 'status' => Status::MENUNGGU_VERIFIKASI]],
            ['title' => 'Pemasangan sistem ADS-B Out', 'product' => 'N219', 'reason' => 'Memenuhi ketentuan pengawasan ruang udara', 'by' => 'STF001',
                'panels' => [1 => ['CVE001', 'AWO001'], 2 => 'CVE002', 7 => 'CVE007'], 'status' => Status::PENGISIAN_SELESAI],

            // Mengerjakan Form: baru sebagian panel yang mengisi
            ['title' => 'Modifikasi bracket lampu pendaratan', 'product' => 'NC212i', 'reason' => 'Retak berulang pada bracket lama', 'by' => 'STF002',
                'panels' => [3 => 'CVE003', 7 => ['CVE007', 'AWO007']], 'status' => Status::MENGERJAKAN, 'answered' => [3]],
            ['title' => 'Penambahan port pengisian USB di kabin penumpang', 'product' => 'CN235-220', 'reason' => 'Peningkatan kenyamanan penumpang', 'by' => 'STF001',
                'panels' => [6 => 'CVE006', 8 => ['CVE008', 'AWO008']], 'status' => Status::MENGERJAKAN, 'answered' => [6]],

            // Diberikan Penugasan Pengisian: panel sudah ditugaskan, belum ada jawaban
            ['title' => 'Penggantian sabuk pengaman kursi awak kokpit', 'product' => 'N219', 'reason' => 'Komponen lama mencapai batas umur pakai', 'by' => 'STF001',
                'panels' => [0 => 'CVE000', 1 => ['CVE001', 'AWO001']], 'status' => Status::DITUGASKAN],
            ['title' => 'Pemasangan ELT 406 MHz', 'product' => 'NC212i', 'reason' => 'ELT lama tidak lagi didukung pemasok', 'by' => 'SPV001',
                'panels' => [3 => 'CVE100', 6 => 'CVE006', 8 => ['CVE008', 'AWO008']], 'status' => Status::DITUGASKAN],

            // Belum Diberikan Penugasan
            ['title' => 'Penggantian wiper kaca depan kokpit', 'product' => 'CN235-220', 'reason' => 'Usulan peningkatan visibilitas saat hujan', 'by' => 'STF002',
                'status' => Status::BELUM_DITUGASKAN],
            ['title' => 'Perubahan livery dan marking eksterior', 'product' => 'N219', 'reason' => 'Identitas visual operator baru', 'by' => 'STF001',
                'status' => Status::BELUM_DITUGASKAN],
        ];
    }

    /** @param  array<string, mixed>  $coc  satu entri documents() */
    private function build(array $coc): void
    {
        $doc = $this->create($coc);
        if (($coc['status'] ?? null) === Status::BELUM_DITUGASKAN) {
            return;
        }
        $doc = $this->assign($doc, $coc['panels']);
        if (! isset($coc['minor'])) {
            $this->advance($doc, $coc);

            return;
        }

        // Semua jawaban No/N/A: sistem membuat Form 241, lalu Staff memilih bagian E dan melengkapi penugasannya
        $this->answer($doc);
        $minor = $this->submit($doc) ?? throw new RuntimeException("{$doc->booking_number} tidak berlanjut ke Form 241.");
        $minor->update(['change_kind' => $coc['minor']['change_kind'], 'change_kind_justification' => $coc['minor']['justification']]);
        $this->advance($this->assign($minor->fresh(), $coc['panels'] + $coc['minor']['panels']), $coc['minor']);
    }

    /**
     * Jalankan alur dokumen yang sudah ditugaskan sampai status yang dituju.
     *
     * @param  array<string, mixed>  $flow  entri documents() atau bagian 'minor'-nya
     */
    private function advance(CocDocument $doc, array $flow): void
    {
        $target = $flow['status'];
        if ($target === Status::DITUGASKAN) {
            return;
        }
        if ($target === Status::MENGERJAKAN) {
            $this->answer($doc, panels: $flow['answered']);

            return;
        }
        $this->answer($doc, yes: $doc->form_type === 'major');
        $this->submit($doc);
        if ($target === Status::PENGISIAN_SELESAI) {
            return;
        }

        Auth::setUser($doc->creator);
        $this->workflow->requestApproval($doc->fresh());
        if ($target === Status::MENUNGGU_VERIFIKASI) {
            $this->act($doc, count: $flow['verified'] ?? 0);

            return;
        }
        if ($target === Status::PERLU_REVISI && $flow['rejected_by'] === 'verified') {
            $this->act($doc, 'reject', 1, $flow['comment']);

            return;
        }
        $this->act($doc); // seluruh Verified By (CVE) memverifikasi
        if ($target === Status::MENUNGGU_PERSETUJUAN) {
            return;
        }
        if ($target === Status::PERLU_REVISI) {
            $this->act($doc, 'reject', 1, $flow['comment']);

            return;
        }
        $this->act($doc); // Approved By (AWO) menyetujui
        if ($target === Status::DITUTUP) {
            Auth::setUser($this->user('MGR001'));
            $this->workflow->close($doc->fresh());
        }
    }

    /** @param  array<string, mixed>  $coc */
    private function create(array $coc): CocDocument
    {
        $creator = $this->user($coc['by']);
        Auth::setUser($creator);

        return $this->workflow->createMajorForm([
            'title' => $coc['title'], 'revision' => '0', 'reason' => $coc['reason'],
            'product_type' => $coc['product'], 'approval_target' => 'Internal DOA',
        ], $creator);
    }

    /**
     * Penugasan panel seperti halaman Penugasan; Verified By (CVE) dan Approved By (AWO) mengikutinya.
     * Panel yang sudah ditugaskan (disalin dari Form 248) dan panel yang tidak ada di form dilewati.
     *
     * @param  array<int, string|array<int, string>>  $byPanel  nomor panel => NIK atau daftar NIK
     */
    private function assign(CocDocument $doc, array $byPanel): CocDocument
    {
        $doc->load('panelAssignments');
        foreach ($doc->formPanels() as $panel) {
            if ($doc->panelAssignments->contains('panel_id', $panel->id)) {
                continue;
            }
            foreach (Arr::wrap($byPanel[$panel->number] ?? []) as $nik) {
                $user = $this->user($nik);
                $doc->panelAssignments()->create([
                    'panel_id' => $panel->id, 'user_id' => $user->id, 'assigned_by' => $doc->created_by,
                    'affiliation' => $panel->affiliationOf($user) ?? throw new RuntimeException("{$nik} bukan CVE/AWO Panel {$panel->number}."),
                ]);
            }
        }
        $this->workflow->syncSignoffFromPanels($doc);
        $this->workflow->refreshAssignmentStatus($doc);

        return $doc->fresh();
    }

    /**
     * Jawaban diisi personel panelnya; pertanyaan pada panel yang tidak ditugaskan diisi pembuat dokumen.
     *
     * @param  bool  $yes  Yes pada pertanyaan pertama sehingga form berklasifikasi Major
     * @param  array<int, int>|null  $panels  hanya pertanyaan panel ini (pengisian yang belum selesai)
     */
    private function answer(CocDocument $doc, bool $yes = false, ?array $panels = null): void
    {
        $doc->load(['panelAssignments.user', 'creator']);
        $fillers = $doc->panelAssignments->sortBy('id')->groupBy('panel_id')->map(fn ($rows) => $rows->first()->user);
        $byFiller = [];
        foreach ($doc->answerableQuestions() as $i => $question) {
            if ($panels !== null && ! in_array($question->panel?->number, $panels, true)) {
                continue;
            }
            $decision = $yes && $i === 0 ? 'yes' : ($i % 3 === 0 ? 'na' : 'no');
            $filler = $fillers->get($question->panel_id) ?? $doc->creator;
            $byFiller[$filler->id]['user'] = $filler;
            $byFiller[$filler->id]['answers'][$question->id] = ['decision' => $decision, 'justification' => self::JUSTIFICATIONS[$decision]];
        }
        foreach ($byFiller as ['user' => $filler, 'answers' => $answers]) {
            Auth::setUser($filler);
            $this->workflow->saveAnswers($doc, $filler, $answers, array_keys($answers));
        }
    }

    private function submit(CocDocument $doc): ?CocDocument
    {
        $doc = $doc->fresh();
        Auth::setUser($doc->creator);

        return $this->workflow->submit($doc, $doc->creator);
    }

    /**
     * Personel yang tugas verifikasi/persetujuannya sedang menunggu bertindak, urut sesuai tugas dibuat.
     *
     * @param  int|null  $count  jumlah personel yang bertindak; null = seluruh personel pada tahap ini
     */
    private function act(CocDocument $doc, string $action = 'approve', ?int $count = null, ?string $comment = null): void
    {
        $tasks = $doc->approvals()->where('action', 'pending')->with('user')->oldest('id')->get();
        foreach ($tasks->take($count ?? $tasks->count()) as $task) {
            Auth::setUser($task->user);
            $this->workflow->act($doc->fresh(), $task->user, $action, $comment ?? self::APPROVAL_COMMENTS[$task->kind]);
        }
    }

    private function user(string $nik): User
    {
        return $this->users[$nik] ??= User::with('affiliations')->where('nik', $nik)->firstOrFail();
    }
}
