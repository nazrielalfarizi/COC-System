<?php

namespace Database\Seeders;

use App\Models\CocDocument;
use App\Models\Panel;
use App\Models\Question;
use App\Models\Template;
use App\Models\User;
use App\Services\WorkflowService;
use App\Support\Status;
use Illuminate\Database\Seeder;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;

/**
 * Data contoh, BUKAN data operasional PTDI (PRD 11.1 butir 4).
 * Semua akun demo memakai password "password".
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $panels = collect(range(0, 8))->mapWithKeys(fn ($n) => [$n => Panel::create(['number' => $n, 'name' => "Panel $n"])]);

        $mk = function (string $nik, string $name, string $role, array $affs) use ($panels) {
            $u = User::create(['nik' => $nik, 'name' => $name, 'email' => strtolower($nik).'@contoh.local', 'password' => 'password', 'role' => $role]);
            foreach ($affs as $a) {
                [$type, $panel] = array_pad(explode(':', $a), 2, null);
                $u->affiliations()->create(['type' => $type, 'panel_id' => $panel !== null ? $panels[(int) $panel]->id : null]);
            }

            return $u->load('affiliations');
        };

        $spv = $mk('SPV001', 'Andi Pratama (Spv)', 'admin', ['spv']);
        $mgr = $mk('MGR001', 'Rina Wulandari (Mgr)', 'admin', ['mgr']);
        $staff = $mk('STF001', 'Dewi Lestari (Staff)', 'user', ['staff']);
        $mk('STF002', 'Budi Santoso (Staff)', 'user', ['staff']);

        $cve = [];
        $awo = [];
        $cveNames = ['Agus', 'Sari', 'Hendra', 'Fajar', 'Maya', 'Rizky', 'Yogi', 'Nina', 'Dimas'];
        $awoNames = ['Teguh', 'Lina', 'Bayu', 'Indra', 'Putri', 'Rudi', 'Wahyu', 'Citra', 'Eko'];
        foreach (range(0, 8) as $n) {
            $cve[$n] = $mk(sprintf('CVE%03d', $n), "{$cveNames[$n]} (CVE P{$n})", 'user', ["cve:$n"]);
            $awo[$n] = $mk(sprintf('AWO%03d', $n), "{$awoNames[$n]} (AWO P{$n})", 'user', ["awo:$n"]);
        }
        // contoh satu orang dengan beberapa afiliasi panel
        $mk('CVE100', 'Galih Saputra (CVE P3, P4)', 'user', ['cve:3', 'cve:4']);

        // Template B (Form Minor, EST/Form 241) & Template A (Form Major, EST/Form 248).
        // Struktur bagian, butir, sub-butir, dan "Questioner Panel n" mengikuti Excel
        // Role_and_CoC_Workflow_v.1 (sheet Form Major & Form Minor). Teks pertanyaan resmi
        // belum tersedia (PRD 11.2 butir 4), jadi teks memakai label panel seperti di Excel.
        $tB = Template::create(['type' => 'B', 'form_code' => 'EST/Form 241', 'name' => 'Form Minor', 'version' => 1, 'status' => 'active', 'published_at' => now(), 'created_by' => $spv->id]);
        $tA = Template::create(['type' => 'A', 'form_code' => 'EST/Form 248', 'name' => 'Form Major', 'version' => 1, 'status' => 'active', 'published_at' => now(), 'created_by' => $spv->id]);

        // butir: "huruf:panel" ; sub-butir diawali ">" ; judul butir tanpa jawaban: "#nomor|teks"
        $letters = fn (string $from, string $to, int $panel) => array_map(fn ($l) => "$l:$panel", range($from, $to));
        $structure = [
            [$tB, [
                ['F', 'ALTERATION', 'alteration', [
                    [null, '1', 'AIRFRAME MAJOR ALTERATION', 'Alterations of the following parts and alterations of the following types, when not listed in the aircraft specifications issued by the Authority, are airframe major alteration:',
                        ['a:3', 'b:3', 'c:3', 'd:3', 'e:4', 'f:4', 'g:3', 'h:3', 'i:4', 'j:7', 'k:3', 'l:7', 'm:3']],
                    [null, '2', 'POWER-PLANT MAJOR ALTERATION', 'The following of alterations of the power-plant when not listed in the engine specifications issued by Authority, are power plant alteration:',
                        ['a:7', 'b:3', 'c:7', 'd:7', 'e:7', 'f:7']],
                    [null, '3', 'PROPELLER MAJOR ALTERATION', 'The following alterations of a propeller when not authorized in the propeller specifications issued by the Authority are propeller major alteration:',
                        $letters('a', 'f', 7)],
                    [null, '4', 'APPLIANCE MAJOR ALTERATION', 'Alterations of the basic design not made in accordance with recommendations of the appliance manufacturer or in accordance with an Airworthiness Directive by Authority are appliance major alterations. In additions, changes in the basic design of radio communication and navigation equipment approved under type certificate or a Technical Standard Order that have affects on as follows:',
                        ['a:3', 'b:7', 'c:0', 'd:0', 'e:0', 'f:0', 'g:8', 'h:2', 'i:0', 'j:6', 'k:6']],
                    [null, '5', 'CABIN SAFETY ALTERATION', 'Alteration of the following parts and alterations of the following types, when not listed in the aircraft specifications issued by Authority',
                        ['a:8']],
                ]],
                ['G', 'REPAIR', 'repair', [
                    [null, '1', 'AIRFRAME MAJOR REPAIR', 'Repairs of the following parts of an airframe and repairs of the following types, involving the strengthening, reinforcing, splicing, and manufacturing of primary structural members or their replacement, when replacement is by fabrication such as riveting or welding, are airframe major repairs following item:',
                        array_merge($letters('a', 'z', 3), ['aa:3', 'bb:3'])],
                    [null, '2', 'POWER-PLANT MAJOR REPAIR', 'Repairs of the following parts of an engine and repairs of the following types:', $letters('a', 'c', 7)],
                    [null, '3', 'PROPELLER MAJOR REPAIR', null, $letters('a', 'm', 7)],
                    [null, '4', 'APPLIANCE MAJOR REPAIR', null, ['a:6', 'b:6', 'c:5', 'd:4', 'e:7']],
                ]],
                ['H', 'CLASSIFICATION', false, []],
            ]],
            [$tA, [
                ['D', 'RESULTS OF TYPE DESIGN CHANGES ANALYSIS', null, [
                    ['GENERAL CRITERIA', null, 'GENERAL CRITERIA', null, array_merge(
                        ['1:3', '2:3', '3:3', '4:3', '5:0', '6:2', '7:7', '8:7', '9:7', '#10|Appreciable effect on other characteristics affecting airworthiness of the product:'],
                        array_map(fn ($x) => ">$x", $letters('a', 'h', 0)))],
                    ['SPECIFIC CRITERIA', '1', 'STRUCTURE', null, $letters('a', 'd', 3)],
                    ['SPECIFIC CRITERIA', '2', 'CABIN SAFETY', null, ['a:8', '>a.1:8', '>a.2:8', '>a.3:8', '>a.4:8', '>a.5:8', '>a.6:8']],
                    ['SPECIFIC CRITERIA', '3', 'FLIGHT', null, $letters('a', 'c', 1)],
                    ['SPECIFIC CRITERIA', '4', 'SYSTEM', null, ['a:0', "#b|Failure effect is 'major' with consideration as follows:", '>b.1:6', '>b.2:6', '>b.3:6']],
                    ['SPECIFIC CRITERIA', '5', 'ROTOR AND DRIVE SYSTEM', null, $letters('a', 'd', 7)],
                    ['SPECIFIC CRITERIA', '6', 'ENVIRONMENT', null, ['a:8']],
                    ['SPECIFIC CRITERIA', '7', 'POWER-PLANT INSTALLATION', null, ['a:7', 'b:6', 'c:7']],
                ]],
                ['E', 'TARGET APPROVAL', false, []],
                ['F', 'CLASSIFICATION', false, []],
            ]],
        ];
        foreach ($structure as [$t, $sections]) {
            foreach ($sections as $si => [$code, $title, $branch, $crits]) {
                $sec = $t->sections()->create([
                    'code' => $code, 'title' => $title, 'sort_order' => $si + 1,
                    'is_assignable' => $branch !== false, 'branch' => is_string($branch) ? $branch : null,
                ]);
                foreach ($crits as $ci => [$group, $cnum, $name, $desc, $items]) {
                    $c = $sec->criteria()->create(['template_id' => $t->id, 'group_label' => $group, 'number' => $cnum, 'name' => $name, 'description' => $desc, 'sort_order' => $ci + 1]);
                    foreach ($items as $k => $item) {
                        $level = str_starts_with($item, '>') ? 1 : 0;
                        $item = ltrim($item, '>');
                        if (str_starts_with($item, '#')) {
                            [$num, $text] = explode('|', substr($item, 1), 2);
                            $row = ['number' => $num, 'text' => $text, 'is_heading' => true, 'is_required' => false, 'panel_id' => null];
                        } else {
                            [$num, $pn] = explode(':', $item);
                            $row = ['number' => $num, 'text' => "Questioner Panel $pn", 'is_heading' => false, 'is_required' => true, 'panel_id' => $panels[(int) $pn]->id];
                        }
                        Question::create($row + ['template_id' => $t->id, 'criterion_id' => $c->id, 'level' => $level, 'sort_order' => $k + 1]);
                    }
                }
            }
        }

        // Dokumen contoh melalui alur yang sama dengan aplikasi (Flowchart "CoC Phase 2")
        $wf = app(WorkflowService::class);
        Auth::setUser($staff);
        // $byPanel: [nomor panel => user atau daftar user] untuk panel yang muncul di form dokumen.
        // Seperti halaman Penugasan: Verified By = CVE dan Approved By = AWO pada panel tersebut.
        $assign = function (CocDocument $d, array $byPanel) use ($spv, $wf) {
            $d->load('panelAssignments');
            foreach ($d->formPanels() as $p) {
                if ($d->panelAssignments->contains('panel_id', $p->id)) {
                    continue;
                }
                foreach (Arr::wrap($byPanel[$p->number] ?? []) as $u) {
                    $d->panelAssignments()->create(['panel_id' => $p->id, 'user_id' => $u->id, 'affiliation' => $p->affiliationOf($u), 'assigned_by' => $spv->id]);
                }
            }
            $wf->syncSignoffFromPanels($d);
            $wf->refreshAssignmentStatus($d);
        };
        // $yes: jawab Yes pada pertanyaan pertama form (Form 248: klasifikasi Major)
        $answerAll = function (CocDocument $d, bool $yes = false) use ($wf, $staff) {
            $input = [];
            foreach ($d->answerableQuestions()->values() as $i => $q) {
                $dec = ($yes && $i === 0) ? 'yes' : ($i % 3 === 0 ? 'na' : 'no');
                $input[$q->id] = ['decision' => $dec, 'justification' => $dec === 'yes' ? 'Perubahan memengaruhi karakteristik yang dinilai pada butir ini.' : 'Tidak terdampak.'];
            }
            $wf->saveAnswers($d, $staff, $input, array_keys($input));
        };
        // Semua Verified By (CVE) memverifikasi lebih dulu, lalu Approved By (AWO) menyetujui
        $approve = function (CocDocument $d) use ($wf, $staff) {
            $wf->requestApproval($d->fresh());
            while (in_array(($doc = $d->fresh())->process_status, Status::IN_APPROVAL, true)) {
                $task = $doc->approvals()->where('action', 'pending')->with('user')->oldest('id')->firstOrFail();
                Auth::setUser($task->user);
                $wf->act($doc, $task->user, 'approve', $task->kind === 'verified' ? 'Jawaban dan justification sudah diperiksa.' : 'Sesuai.');
            }
            Auth::setUser($staff);
        };
        $base = ['revision' => '0', 'product_type' => 'CN235-220', 'approval_target' => 'Internal DOA'];
        // Setiap panel diisi CVE panelnya; Panel 3 juga AWO003, sehingga dokumen punya Approved By
        $allPanels = collect(range(0, 8))->mapWithKeys(fn ($n) => [$n => $n === 3 ? [$cve[3], $awo[3]] : [$cve[$n]]])->all();

        // Setiap CoC dimulai dari Form 248 (Template A); Serial Number SN-0001 s.d. SN-0005.
        // Form 241 yang dibuat sistem memakai Serial Number Form 248 asalnya.
        // 1) Form 248 baru dibuat, belum ditugaskan
        $wf->createMajorForm($base + ['title' => 'Penggantian lampu kabin ke LED', 'reason' => 'Usulan perubahan interior'], $staff);

        // 2) Form 248 sedang diisi: Panel 3 (CVE003 & AWO003) dan Panel 7 (CVE007) ditugaskan, CVE Panel 3 mulai mengisi
        $d2 = $wf->createMajorForm($base + ['title' => 'Modifikasi bracket antena VHF', 'product_type' => 'NC212i', 'reason' => 'Penggantian supplier bracket'], $staff);
        $assign($d2, [3 => [$cve[3], $awo[3]], 7 => $cve[7]]);
        $q = $d2->answerableQuestions()->firstWhere('panel_id', $panels[3]->id); // D. GENERAL CRITERIA 1, Panel 3
        $wf->saveAnswers($d2, $cve[3], [$q->id => ['decision' => 'no', 'justification' => 'Tidak terdampak.']], [$q->id]);

        // 3) Form 248 Major (ada Yes di bagian D): diverifikasi CVE, disetujui AWO, diarsipkan
        $d3 = $wf->createMajorForm($base + ['title' => 'Penambahan tangki bahan bakar tambahan', 'reason' => 'Permintaan pelanggan'], $staff);
        $assign($d3, $allPanels);
        $answerAll($d3->fresh(), true);
        $wf->submit($d3->fresh(), $staff);
        $approve($d3);

        // 4) Form 248 Minor (semua No/N/A) -> sistem membuat Form 241; Form 241 (Repair) sedang diisi
        $d4 = $wf->createMajorForm($base + ['title' => 'Perbaikan retak minor pada fairing', 'reason' => 'Temuan inspeksi rutin'], $staff);
        $assign($d4, $allPanels);
        $answerAll($d4->fresh());
        $m4 = $wf->submit($d4->fresh(), $staff);
        $m4->update(['change_kind' => 'repair', 'change_kind_justification' => 'Mengembalikan fairing ke kondisi laik terbang sesuai fungsi asal.']);
        $assign($m4->fresh(), $allPanels); // panel G yang tidak ada di Form 248
        $q = $m4->answerableQuestions()->firstWhere('panel_id', $panels[3]->id); // G 1.a, Panel 3
        $wf->saveAnswers($m4, $cve[3], [$q->id => ['decision' => 'no', 'justification' => 'Tidak terdampak.']], [$q->id]);

        // 5) Rangkaian Minor (Form 248 -> Form 241 Alteration) disetujui lalu ditutup Mgr (close loop)
        $d5 = $wf->createMajorForm($base + ['title' => 'Penggantian seal pintu kargo', 'product_type' => 'NC212i', 'reason' => 'Rekomendasi pemasok'], $staff);
        $assign($d5, $allPanels);
        $answerAll($d5->fresh());
        $m5 = $wf->submit($d5->fresh(), $staff);
        $m5->update(['change_kind' => 'alteration', 'change_kind_justification' => 'Bukan perbaikan kerusakan; perubahan desain seal.']);
        $assign($m5->fresh(), $allPanels);
        $answerAll($m5->fresh());
        $wf->submit($m5->fresh(), $staff);
        $approve($m5);
        Auth::setUser($mgr);
        $wf->close($m5->fresh());

        Auth::forgetUser();
    }
}
