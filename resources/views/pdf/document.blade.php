<!DOCTYPE html>
<html><head><meta charset="utf-8">
<style>
  @page { margin: 90px 36px 50px 36px; }
  body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color:#111; }
  header { position: fixed; top: -72px; left: 0; right: 0; }
  footer { position: fixed; bottom: -32px; left: 0; right: 0; font-size: 8px; color:#555; }
  table { width:100%; border-collapse: collapse; }
  td, th { border: 1px solid #444; padding: 4px 5px; vertical-align: top; }
  th { background:#e8ecf2; text-align:left; }
  .hdr td { font-size: 9px; } .title { font-size: 13px; font-weight: bold; text-align:center; }
  .panel { background:#0d2540; color:#fff; font-weight:bold; }
  .wm { position: fixed; top: 40%; left: 15%; font-size: 90px; color: rgba(200,0,0,.08); transform: rotate(-30deg); }
  .pagenum:before { content: counter(page); }
  .sec { margin-top: 10px; }
</style></head>
<body>
@if(! in_array($doc->process_status, \App\Support\Status::APPROVED, true))<div class="wm">DRAFT</div>@endif
<header>
  <table class="hdr"><tr>
    <td rowspan="2" style="width:28%"><b>PT DIRGANTARA INDONESIA</b><br>{{ $doc->template->form_code }}</td>
    <td rowspan="2" class="title">CLASSIFICATION OF CHANGES<br><span style="font-size:10px">{{ $doc->form_type === 'major' ? 'FORM MAJOR (EST/FORM 248)' : 'FORM MINOR (EST/FORM 241)' }}</span></td>
    <td style="width:26%">No.: {{ $doc->booking_number }}</td></tr>
    <tr><td>Revision: {{ $doc->revision }} · Date: {{ $doc->created_date->translatedFormat('d M Y') }} · Page: <span class="pagenum"></span></td></tr>
  </table>
</header>
<footer>Dibuat oleh Sistem CoC dari data tersimpan · {{ now(config('coc.timezone'))->translatedFormat('d M Y H:i') }} · template {{ $doc->template->versionLabel() }}</footer>

<table>
  <tr><th style="width:22%">Title</th><td colspan="3">{{ $doc->title }}</td></tr>
  <tr><th>Reason for Revision</th><td colspan="3">{{ $doc->reason ?: '-' }}</td></tr>
  <tr><th>Product Identification: Type</th><td>{{ $doc->product_type }}</td><th style="width:16%">Serial Number</th><td>{{ $doc->serial_number }}</td></tr>
  @if($doc->form_type === 'minor')<tr><th>D. Reference (EST/Form 248)</th><td colspan="3">{{ $doc->reference_number ?: '-' }}</td></tr>@endif
</table>

@if($doc->form_type === 'minor')
<table class="sec">
  <tr><td colspan="3" class="panel">E. CLASSIFICATION OF ALTERATION AND REPAIR</td></tr>
  <tr><th style="width:50%">Criteria</th><th style="width:16%">Decision</th><th>Justification</th></tr>
  <tr><td>Eliminating of damage and/or restoration to an airworthy condition with the original function and follow to initial release into service?</td>
    <td>{{ $doc->change_kind === 'repair' ? '[X]' : '[ ]' }} YES / REPAIR<br>{{ $doc->change_kind === 'alteration' ? '[X]' : '[ ]' }} NO / ALTERATION</td><td>{{ $doc->change_kind_justification }}</td></tr>
</table>
@endif

@foreach($questions as $sectionId => $byCrit)
  @php($sec = $doc->template->sections->firstWhere('id', $sectionId))
<table class="sec">
  <tr><td colspan="4" class="panel">{{ $sec->label() }}</td></tr>
  <tr><th style="width:8%">No.</th><th style="width:48%">Criteria</th><th style="width:10%">Decision</th><th>Justification</th></tr>
  @foreach($byCrit as $qs)
    @php($crit = $qs->first()->criterion)
    <tr><td colspan="4" style="background:#f1f4f8"><b>{{ $crit->group_label && $crit->group_label !== $crit->name ? $crit->group_label.' · ' : '' }}{{ $crit->label() }}</b>@if($crit->description)<br><span style="font-size:9px">{{ $crit->description }}</span>@endif</td></tr>
    @foreach($qs as $q)
      @if($q->is_heading)
        <tr><td style="{{ $q->level ? 'padding-left:14px' : '' }}">{{ $q->number }}</td><td colspan="3">{{ $q->text }}</td></tr>
        @continue
      @endif
      @php($a = $answers->get($q->id))
      <tr><td style="{{ $q->level ? 'padding-left:14px' : '' }}">{{ $q->number }}</td><td>{{ $q->text }}@if($q->panel) <span style="color:#555;font-size:8px">(Panel {{ $q->panel->number }})</span>@endif</td>
        <td style="text-align:center"><b>{{ $a?->decision ? \App\Models\Answer::DECISIONS[$a->decision] : '-' }}</b></td>
        <td>{{ $a?->justification }}</td></tr>
    @endforeach
  @endforeach
</table>
@endforeach

@php($fs = $doc->final_status)
<table class="sec">
@if($doc->form_type === 'major')
  <tr><td colspan="2" class="panel">E. TARGET APPROVAL</td></tr>
  <tr><td colspan="2">{{ $doc->approval_target ?: '-' }}</td></tr>
  <tr><td colspan="2" class="panel">F. CLASSIFICATION</td></tr>
  <tr><td style="width:35%">{{ $fs === 'major' ? '[X]' : '[ ]' }} Major Changes to Type Design</td><td>Remarks: {{ $fs === 'major' ? 'Approval Request dari Form 248 ini' : '' }}</td></tr>
  <tr><td>{{ $fs === 'minor' ? '[X]' : '[ ]' }} Minor Changes to Type Design</td><td>Continue for classifying the minor changes to type design with document No: {{ $doc->minorForm?->booking_number ?? '................' }} (Ref. EST/Form 241)</td></tr>
@else
  @php($ck = $doc->change_kind)
  <tr><td colspan="2" class="panel">H. CLASSIFICATION</td></tr>
  <tr><td style="width:50%">{{ $fs === 'major' && $ck === 'repair' ? '[X]' : '[ ]' }} "Major" Repair Design</td><td>{{ $fs === 'minor' && $ck === 'repair' ? '[X]' : '[ ]' }} "Minor" Repair Design</td></tr>
  <tr><td>{{ $fs === 'major' && $ck === 'alteration' ? '[X]' : '[ ]' }} "Major" Alteration Design</td><td>{{ $fs === 'minor' && $ck === 'alteration' ? '[X]' : '[ ]' }} "Minor" Alteration Design</td></tr>
@endif
</table>

<table class="sec">
  <tr><td colspan="4" class="panel">{{ $doc->form_type === 'minor' ? 'I' : 'G' }}. APPROVAL</td></tr>
  <tr><th style="width:18%"></th><th>Name</th><th style="width:22%">Signature / Action</th><th style="width:18%">Date</th></tr>
  {{-- Semua nama sign-off dicetak (Verified/Approved By mengikuti penugasan panel). Kolom aksi: verifikasi CVE dan persetujuan AWO pada putaran terakhir --}}
  @php($lastRound = $approvals->where('round', $approvals->max('round')))
  @foreach(\App\Models\PersonnelAssignment::KINDS as $k => $label)
    @php($people = $doc->personnel->where('kind',$k)->values())
    @for($i = 0; $i < max(1, $people->count()); $i++)
      @php($p = $people[$i] ?? null)
      @php($act = $p && $k !== 'prepared' ? $lastRound->where('kind', $k)->where('user_id', $p->user_id)->where('action', 'approve')->last() : null)
      <tr>@if($i===0)<td rowspan="{{ max(1, $people->count()) }}"><b>{{ $label }}</b></td>@endif
        <td>{{ $p?->user?->name ?? '' }}</td>
        <td>{{ $act ? ($k === 'verified' ? 'Diverifikasi di sistem' : 'Disetujui di sistem') : '' }}</td>
        <td>{{ $act ? $act->acted_at->timezone(config('coc.timezone'))->translatedFormat('d M Y') : '' }}</td></tr>
    @endfor
  @endforeach
</table>
<p style="font-size:8px;color:#555">Tanda tangan basah/elektronik tersertifikasi di luar cakupan sistem (PRD 1.4 B.2). Kolom aksi mencatat verifikasi Verified By (CVE) dan persetujuan Approved By (AWO) yang dilakukan di sistem.</p>
</body></html>
