<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>{{ $doc->booking_number }}</title>
{{-- Tata letak mengikuti contoh EST/Form 248 (Form Major) dan EST/Form 241 (Form Minor) --}}
<style>
    @page { margin: 92px 48px 48px 48px; }
    body { font-family: Helvetica, "DejaVu Sans", sans-serif; font-size: 10px; line-height: 1.25; color: #000; }
    table { width: 100%; border-collapse: collapse; }
    td { border: 1px solid #000; padding: 3px 5px; vertical-align: top; }
    .t { margin-top: -1px; }
    .hdr { position: fixed; top: -57px; left: 0; right: 0; }
    .hdr td { height: 50px; vertical-align: middle; }
    .hdr .company { width: 15%; text-align: center; font-weight: bold; font-size: 8.5px; }
    .hdr .title { text-align: center; font-weight: bold; font-size: 12px; }
    .hdr .form-code { font-size: 9px; font-weight: normal; padding-top: 3px; }
    .hdr .meta { width: 33%; font-size: 9px; }
    .plain td { border: 0; padding: 0; height: auto; vertical-align: top; }
    .plain .key { width: 46px; }
    .plain .colon { width: 9px; }
    .pagenum:before { content: counter(page); }
    footer { position: fixed; bottom: -34px; left: 0; right: 0; font-size: 7px; color: #555; }
    .wm { position: fixed; top: 38%; left: 14%; font-size: 110px; font-weight: bold; color: rgba(200, 0, 0, .08); transform: rotate(-30deg); }
    .sec { font-weight: bold; font-size: 10.5px; }
    .code { float: left; width: 20px; }
    .normal { font-weight: normal; font-size: 10px; }
    .value { padding: 3px 0 2px 20px; }
    .head td { text-align: center; }
    .w-criteria { width: 52%; }
    .w-decision { width: 12%; }
    .center { text-align: center; }
    .middle { vertical-align: middle; }
    .bold { font-weight: bold; }
    .description { margin-top: 1px; text-align: justify; }
    .level-1 { padding-left: 16px; }
    .level-2 { padding-left: 28px; }
    .tick { width: 20px; text-align: center; vertical-align: middle; font-weight: bold; }
    .option { width: 94%; margin: 3px 0 5px; }
    .option td { padding: 2px 5px; }
    .tall td { height: 26px; vertical-align: middle; }
    .note { font-size: 6.5px; font-style: italic; }
    .summary td { height: 40px; }
    .slot td { height: 34px; }
    .signature { height: 28px; }
</style>
</head>
<body>
@php
    $isMajor = $doc->form_type === 'major';
    $finalStatus = $doc->final_status;
    $changeKind = $doc->change_kind;
    $approvalCode = $isMajor ? 'G' : 'I';
    $timezone = config('coc.timezone');
    // [label baris, kantor, kelompok pada catatan "see next page for multidiscipline ..."]
    $signers = [
        'prepared' => ['Prepared by:', null, ($isMajor ? '' : 'persons ').'design engineer and/or airworthiness office staff'],
        'verified' => ['Verified by:', 'CVE', 'CVE verification'],
        'approved' => ['Approved by:', 'AWO', 'AWO approval'],
    ];
    // Tanda tangan dummy dan tanggal hanya dicetak untuk tindakan yang sudah tercatat (lihat WorkflowService::signoffSheet)
    $signatureOf = fn (?array $row) => $row && $row['signed_at'] && $row['user'] ? \App\Support\DummySignature::dataUri($row['user']) : null;
    $dateOf = fn (?array $row) => $row && $row['signed_at'] ? $row['signed_at']->timezone($timezone)->translatedFormat('d M Y') : '';
@endphp

@unless (in_array($doc->process_status, \App\Support\Status::APPROVED, true))
    <div class="wm">DRAFT</div>
@endunless

{{-- Kotak kepala form diulang di setiap halaman --}}
<table class="hdr">
    <tr>
        <td class="company">PT DIRGANTARA<br>INDONESIA</td>
        <td class="title">CLASSIFICATION OF CHANGES<div class="form-code">{{ $doc->template->form_code }}</div></td>
        <td class="meta">
            <table class="plain">
                <tr><td class="key">No.</td><td class="colon">:</td><td>{{ $doc->booking_number }}</td></tr>
                <tr><td class="key">Revision</td><td class="colon">:</td><td>{{ $doc->revision }}</td></tr>
                <tr><td class="key">Date</td><td class="colon">:</td><td>{{ $doc->created_date->translatedFormat('d M Y') }}</td></tr>
                <tr><td class="key">Page</td><td class="colon">:</td><td><span class="pagenum"></span></td></tr>
            </table>
        </td>
    </tr>
</table>
<footer>
    Dibuat oleh Sistem CoC dari data tersimpan · {{ now($timezone)->translatedFormat('d M Y H:i') }} · template {{ $doc->template->versionLabel() }} ·
    Tanda tangan adalah tanda tangan dummy buatan sistem untuk tindakan yang tercatat (kirim form, verifikasi CVE, persetujuan AWO), bukan tanda tangan elektronik tersertifikasi.
</footer>

<table class="t">
    <tr>
        <td style="width: 46%"><div class="sec"><span class="code">A.</span>TITLE</div><div class="value">{{ $doc->title }}</div></td>
        <td><div class="sec"><span class="code">B.</span>REASON FOR REVISION</div><div class="value">{{ $doc->reason ?: '-' }}</div></td>
    </tr>
    <tr>
        <td colspan="2">
            <div class="sec"><span class="code">C.</span>PRODUCT IDENTIFICATION</div>
            <table class="plain value">
                <tr><td style="width: 52%">Type: {{ $doc->product_type }}</td><td>Serial Number: {{ $doc->serial_number }}</td></tr>
            </table>
        </td>
    </tr>
    @unless ($isMajor)
        <tr><td colspan="2"><div class="sec"><span class="code">D.</span>REFERENCE <span class="normal">(EST/Form 248): {{ $doc->reference_number }}</span></div></td></tr>
    @endunless
</table>

@unless ($isMajor)
    <table class="t">
        <tr><td colspan="3" class="sec"><span class="code">E.</span>CLASSIFICATION OF ALTERATION AND REPAIR</td></tr>
        <tr class="head"><td style="width: 44%">CRITERIA</td><td style="width: 24%">Decision</td><td>Justification</td></tr>
        <tr>
            <td>Eliminating of damage and/or restoration to an airworthy condition with the original function and follow to initial release into service?</td>
            <td>
                @foreach (['repair' => 'YES / REPAIR', 'alteration' => 'NO / ALTERATION'] as $value => $label)
                    <table class="option"><tr><td class="tick">{{ $changeKind === $value ? 'X' : '' }}</td><td>{{ $label }}</td></tr></table>
                @endforeach
            </td>
            <td>{{ $doc->change_kind_justification }}</td>
        </tr>
        <tr><td colspan="3">If the decision is Alteration, continue the process per item F. Alteration, and if decision is Repair, continue the process to item G. Repair.</td></tr>
    </table>
@endunless

{{-- Form 248: bagian D dibagi GENERAL/SPECIFIC CRITERIA; Form 241: bagian F atau G sesuai pilihan E.
     Baris thead diulang otomatis di setiap halaman lanjutan, seperti contoh form. --}}
@foreach ($questions as $sectionId => $byCriterion)
    @php($section = $doc->template->sections->firstWhere('id', $sectionId))
    @foreach ($byCriterion->groupBy(fn ($rows) => $rows->first()->criterion->group_label ?: 'CRITERIA', true) as $groupLabel => $criteria)
        <table class="t">
            <thead>
                @if ($isMajor && $loop->first)
                    <tr><td colspan="3" class="sec"><span class="code">{{ $section->code }}.</span>{{ $section->title }}</td></tr>
                @endif
                <tr class="head"><td class="w-criteria">{{ $groupLabel }}</td><td class="w-decision">Decision</td><td>Justification</td></tr>
            </thead>
            <tbody>
                @if (! $isMajor && $loop->first)
                    <tr><td colspan="3" class="sec"><span class="code">{{ $section->code }}.</span>{{ $section->title }}</td></tr>
                @endif
                @foreach ($criteria as $rows)
                    @php($criterion = $rows->first()->criterion)
                    @if ($criterion->name !== $criterion->group_label)
                        <tr>
                            <td colspan="3">
                                <div @class(['bold' => ! $isMajor])>{{ $criterion->label() }}</div>
                                @if ($criterion->description)<div class="description">{{ $criterion->description }}</div>@endif
                            </td>
                        </tr>
                    @endif
                    @foreach ($rows as $q)
                        @php($indent = 'level-'.min(2, $q->level + ($isMajor && $criterion->number ? 1 : 0)))
                        @if ($q->is_heading)
                            <tr><td colspan="3" class="{{ $indent }}">{{ $q->number }}. {{ $q->text }}</td></tr>
                        @else
                            @php($answer = $answers->get($q->id))
                            <tr>
                                <td class="{{ $indent }}">{{ $q->number }}. {{ $q->text }}</td>
                                <td class="center">{{ $answer?->decision ? \App\Models\Answer::DECISIONS[$answer->decision] : '' }}</td>
                                <td>{{ $answer?->justification }}</td>
                            </tr>
                        @endif
                    @endforeach
                @endforeach
            </tbody>
        </table>
    @endforeach
@endforeach

@if ($isMajor)
    <table class="t">
        <tr><td colspan="3" style="height: 30px"><div class="sec"><span class="code">E.</span>TARGET APPROVAL: <span class="normal">{{ $doc->approval_target }}</span></div></td></tr>
        <tr><td colspan="3" class="sec"><span class="code">F.</span>CLASSIFICATION</td></tr>
        <tr class="tall">
            <td style="width: 21%">Major Changes to Type Design</td>
            <td class="tick">{{ $finalStatus === 'major' ? 'X' : '' }}</td>
            <td>Remarks:</td>
        </tr>
        <tr class="tall">
            <td>Minor Changes to Type Design</td>
            <td class="tick">{{ $finalStatus === 'minor' ? 'X' : '' }}</td>
            <td>Continue for classifying the minor changes to type design with document No: {{ $doc->minorForm?->booking_number ?? '..............................' }} <i>(Ref. EST/Form 241 Revision NE)</i></td>
        </tr>
    </table>
@else
    <table class="t">
        <tr><td colspan="5" class="sec"><span class="code">H.</span>CLASSIFICATION</td></tr>
        @foreach (['repair' => 'Repair', 'alteration' => 'Alteration'] as $value => $label)
            <tr class="tall">
                <td style="width: 27%">“Major” {{ $label }} Design</td>
                <td class="tick">{{ $finalStatus === 'major' && $changeKind === $value ? 'X' : '' }}</td>
                <td style="text-align: right">“Minor” {{ $label }} Design</td>
                <td class="tick">{{ $finalStatus === 'minor' && $changeKind === $value ? 'X' : '' }}</td>
                <td style="width: 16%"></td>
            </tr>
        @endforeach
    </table>
@endif

{{-- Ringkasan APPROVAL; satu orang langsung ditandatangani di sini, beberapa orang dirinci di halaman berikutnya --}}
<table class="t">
    <tr><td colspan="5" class="sec"><span class="code">{{ $approvalCode }}.</span>APPROVAL</td></tr>
    @foreach ($signers as $signerKind => [$label, $office, $team])
        @php($rows = $signoffs[$signerKind])
        @php($single = count($rows) === 1 ? $rows[0] : null)
        <tr class="summary">
            <td style="width: 19%" class="middle">{{ $label }}</td>
            @if ($office)<td style="width: 9%" class="center middle">{{ $office }}</td>@endif
            <td @unless ($office) colspan="2" @endunless>
                Name: {{ collect($rows)->map(fn ($row) => $row['user']?->name)->filter()->implode(', ') }}
                <div class="note">(see next page for multidiscipline {{ $team }})</div>
            </td>
            <td style="width: 24%">Signature:@if ($signatureOf($single))<br><img class="signature" src="{{ $signatureOf($single) }}" alt="">@endif</td>
            <td style="width: 17%">Date: {{ $dateOf($single) }}</td>
        </tr>
    @endforeach
</table>

<table class="t" style="page-break-before: always">
    <tr><td colspan="5" class="sec"><span class="code">{{ $approvalCode }}.</span>APPROVAL</td></tr>
    @foreach ($signers as $signerKind => [$label, $office])
        @php($rows = $signoffs[$signerKind])
        @php($slots = max(5, count($rows)))
        <tr>
            <td rowspan="{{ $slots + 1 }}" style="width: 19%" class="middle">{{ $label }}</td>
            @if ($office)<td rowspan="{{ $slots + 1 }}" style="width: 9%" class="center middle">{{ $office }}</td>@endif
            <td @unless ($office) colspan="2" @endunless>Name:</td>
            <td style="width: 24%">Signature:</td>
            <td style="width: 17%">Date:</td>
        </tr>
        @for ($i = 0; $i < $slots; $i++)
            @php($row = $rows[$i] ?? null)
            <tr class="slot">
                <td @unless ($office) colspan="2" @endunless>{{ $i + 1 }}. {{ $row ? $row['user']?->name : '' }}</td>
                <td class="center middle">@if ($signatureOf($row))<img class="signature" src="{{ $signatureOf($row) }}" alt="">@endif</td>
                <td class="middle">{{ $dateOf($row) }}</td>
            </tr>
        @endfor
    @endforeach
</table>
</body>
</html>
