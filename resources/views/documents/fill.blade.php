@extends('layouts.app')
@section('title', 'Form Pengisian Dokumen')
@section('content')
@php
    $sectionsById = $doc->template->sections()->get()->keyBy('id');
    $isAdmin = auth()->user()->isAdmin();
    $prevGroup = null;
    $justifiedFor = collect(config('coc.justification_required_for'))->map(fn ($d) => \App\Models\Answer::DECISIONS[$d] ?? $d)->implode(', ');
@endphp

<x-page-header title="Form Pengisian Dokumen" :description="'Lengkapi pengisian '.$doc->formName().' pada panel yang ditugaskan kepada Anda.'">
    <x-slot:breadcrumbs>
        <a href="{{ $isAdmin ? route('documents.index') : route('tasks.index') }}">{{ $isAdmin ? 'Dokumen CoC' : 'Tugas Saya' }}</a>
        <x-icon name="chevron-right" />
        <a href="{{ route('documents.show', $doc) }}" class="font-mono">{{ $doc->booking_number }}</a>
        <x-icon name="chevron-right" />
        <span>Pengisian {{ $doc->formLabel() }}</span>
    </x-slot:breadcrumbs>
    <x-slot:actions>
        @if ($canOpen['minor'])
            <a class="btn btn-primary" href="{{ route('documents.show', $doc->minorForm) }}"><x-icon name="file-text" /> Buka Form 241</a>
        @elseif ($canOpen['parent'])
            <a class="btn" href="{{ route('documents.show', $doc->parent) }}"><x-icon name="file-text" /> Lihat Form 248</a>
        @endif
    </x-slot:actions>
</x-page-header>

<section class="card mb-5" aria-labelledby="doc-info-title">
    <div class="card-header">
        <div class="flex items-center gap-3">
            <span class="tone-chip tone-blue"><x-icon name="file-text" /></span>
            <div>
                <h2 id="doc-info-title" class="card-title">Informasi Dokumen</h2>
                <p class="card-description">{{ $doc->template->versionLabel() }}</p>
            </div>
        </div>
        <div class="flex flex-wrap items-center justify-end gap-2">
            @if ($doc->final_status)
                <x-final-badge :value="$doc->final_status" />
            @endif
            <x-status-badge :status="$doc->process_status" />
        </div>
    </div>
    <dl class="meta-grid">
        <div><dt>Booking Number</dt><dd class="font-mono">{{ $doc->booking_number }}</dd></div>
        <div><dt>Jenis Dokumen</dt><dd>{{ $doc->formName() }}</dd></div>
        <div class="col-span-2"><dt>Judul Dokumen</dt><dd>{{ $doc->title }}</dd></div>
        <div><dt>Produk</dt><dd>{{ $doc->product_type }}</dd></div>
        <div><dt>Serial Number</dt><dd class="font-mono">{{ $doc->serial_number }}</dd></div>
        <div><dt>Tanggal Pembuatan</dt><dd>{{ $doc->created_date->translatedFormat('d M Y') }}</dd></div>
        <div><dt>Revisi</dt><dd class="font-mono">{{ str_pad($doc->revision, 2, '0', STR_PAD_LEFT) }}</dd></div>
        @if ($doc->minorForm)
            <div><dt>Form 241 lanjutan</dt><dd class="font-mono">{{ $doc->minorForm->booking_number }}</dd></div>
        @endif
        @if ($doc->form_type === 'minor')
            <div><dt>D. Reference (Form 248)</dt><dd class="font-mono">{{ $doc->reference_number ?: '–' }}</dd></div>
        @endif
        <div class="col-span-2"><dt>Panel Anda</dt><dd>{{ $canManage ? 'Semua panel (Admin/Staff)' : ($myPanels ?: '–') }}</dd></div>
    </dl>
    <div class="flex flex-wrap items-center gap-x-4 gap-y-2 border-t border-line px-5 py-3.5">
        <span class="text-[13px] font-medium text-fg-2">Kelengkapan pengisian</span>
        <div class="meter min-w-40 flex-1" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $progress['percent'] }}" aria-label="Kelengkapan pengisian">
            <span style="width: {{ $progress['percent'] }}%"></span>
        </div>
        <span class="text-[13px] text-muted tabular-nums"><b class="font-semibold text-fg">{{ $progress['percent'] }}%</b> · {{ $progress['done'] }}/{{ $progress['total'] }} pertanyaan wajib</span>
    </div>
</section>

@if ($missing)
    <div class="alert alert-error" role="alert">
        <x-icon name="circle-alert" />
        <div>
            <p class="font-semibold">Form belum dapat dikirim. Lengkapi jawaban berikut:</p>
            <ul>
                @foreach ($missing as $m)
                    <li>{{ $m }}</li>
                @endforeach
            </ul>
        </div>
    </div>
@endif
@if ($doc->isSuperseded())
    <div class="alert alert-warning">
        <x-icon name="triangle-alert" />
        <p>Form 248 <span class="font-mono">{{ $doc->parent->booking_number }}</span> diklasifikasi ulang menjadi <b>Major</b> oleh Admin, sehingga Form 241 ini tidak dilanjutkan. Jawaban ditampilkan hanya-baca.</p>
    </div>
@elseif ($readonly)
    <div class="alert alert-success">
        <x-icon name="lock" />
        <p>Form sudah dikirim ({{ \App\Support\Status::label($doc->process_status) }}). Jawaban ditampilkan hanya-baca.</p>
    </div>
@endif
@if ($doc->form_type === 'major' && ! $readonly)
    <div class="alert alert-info">
        <x-icon name="info" />
        <p><b>Ada Yes → Major · Semua No/N/A → lanjut ke Form 241.</b> Minimal satu jawaban Yes pada bagian D menghasilkan klasifikasi <b>Major Changes to Type Design</b>; setelah dikirim, ajukan persetujuan dari dokumen ini. Seluruh jawaban No/N/A menghasilkan <b>Minor Changes to Type Design</b> dan sistem membuat Form 241 (Booking Number baru, Serial Number sama, D. Reference = Booking Number Form 248 ini). Justification wajib untuk jawaban {{ $justifiedFor }}.</p>
    </div>
    @if ($doc->minorForm)
        <div class="alert alert-warning">
            <x-icon name="triangle-alert" />
            <p>Form 241 <span class="font-mono">{{ $doc->minorForm->booking_number }}</span> sudah dibuat dari Form 248 ini. Klasifikasi hanya dapat diubah menjadi Major (ada jawaban Yes) bila form dikirim oleh Admin; Form 241 tersebut kemudian tidak dilanjutkan.</p>
        </div>
    @endif
@elseif ($doc->form_type === 'minor' && ! $readonly)
    <div class="alert alert-info">
        <x-icon name="info" />
        <p>Form 241 ini lanjutan Form 248 <span class="font-mono">{{ $doc->reference_number }}</span> yang berklasifikasi Minor. Admin/Staff memilih bagian <b>E</b> (Repair/Alteration) untuk menentukan bagian F atau G. Bagian H. Classification: ada Yes → <b>"Major"</b>, semua No/N/A → <b>"Minor"</b> Repair/Alteration Design. Justification wajib untuk jawaban {{ $justifiedFor }}. Setelah dikirim, ajukan persetujuan: CVE memverifikasi, lalu AWO menyetujui.</p>
    </div>
@endif

<form method="post" action="{{ route('documents.save', $doc) }}" id="fillform" @unless ($readonly) data-unsaved-guard @endunless>
    @csrf

    @if ($doc->form_type === 'minor')
        <h2 class="section-title">E. Classification of Alteration and Repair</h2>
        <div class="crit-card">
            <div class="crit-head">
                <span class="crit-num">E</span>
                <div>
                    <p class="text-sm font-semibold text-fg">Criteria</p>
                    <p class="mt-0.5 text-[13px] leading-relaxed text-fg-2">Eliminating of damage and/or restoration to an airworthy condition with the original function and follow to initial release into service?</p>
                </div>
            </div>
            <div class="grid gap-4 px-5 py-4 md:grid-cols-[minmax(0,1fr)_minmax(15rem,1.1fr)]">
                @if ($canManage && ! $readonly)
                    <div class="flex flex-wrap content-start gap-2" role="radiogroup" aria-label="Jenis perubahan">
                        @foreach (\App\Models\CocDocument::CHANGE_KINDS as $value => $label)
                            <label class="choice"><input type="radio" name="change_kind" value="{{ $value }}" @checked($doc->change_kind === $value)> {{ $label }}</label>
                        @endforeach
                    </div>
                    <textarea name="change_kind_justification" rows="2" placeholder="Tulis justification…" aria-label="Justification jenis perubahan">{{ $doc->change_kind_justification }}</textarea>
                @else
                    <div>
                        <span class="badge {{ $doc->change_kind ? 'badge-blue' : 'badge-gray' }}">{{ $doc->change_kind ? \App\Models\CocDocument::CHANGE_KINDS[$doc->change_kind] : 'Belum dipilih' }}</span>
                    </div>
                    <div class="readonly-box">{{ $doc->change_kind_justification ?: 'Tanpa justification' }}</div>
                @endif
            </div>
            <div class="border-t border-line bg-surface-2 px-5 py-3 text-[13px] leading-relaxed text-fg-2">
                If the decision is Alteration, continue the process per item F. Alteration, and if decision is Repair, continue the process to item G. Repair.
                @unless ($doc->change_kind)
                    <p class="mt-1.5 font-medium text-amber-700 dark:text-amber-300">Belum dipilih: bagian F dan G ditampilkan. {{ $canManage ? 'Pilih lalu Simpan Draft.' : 'Admin/Staff akan memilihnya.' }}</p>
                @endunless
            </div>
        </div>
    @endif

    @forelse ($questions as $sectionId => $byCriterion)
        @php($sec = $sectionsById[$sectionId])
        <h2 class="section-title">{{ $sec->label() }}</h2>
        @foreach ($byCriterion as $criterionId => $qs)
            @php($crit = $qs->first()->criterion)
            @if ($crit->group_label && $prevGroup !== $sec->id.$crit->group_label)
                <p class="mb-2.5 ml-1 text-xs font-semibold tracking-wide text-muted">{{ $crit->group_label }}</p>
            @endif
            @php($prevGroup = $sec->id.$crit->group_label)
            <div class="crit-card">
                <div class="crit-head">
                    <span class="crit-num">{{ $crit->number ?: $sec->code }}</span>
                    <div>
                        <p class="text-sm font-semibold text-fg">{{ $crit->name }}</p>
                        <p class="mt-0.5 text-xs text-muted">Jawab setiap pertanyaan dengan Yes, No, atau N/A dan sertakan justification bila diperlukan.</p>
                    </div>
                </div>
                @if ($crit->description)
                    <div class="crit-desc">{{ $crit->description }}</div>
                @endif
                @foreach ($qs as $q)
                    @if ($q->is_heading)
                        <div class="q-row q-heading lv{{ $q->level }}">{{ $q->number }}. {{ $q->text }}</div>
                        @continue
                    @endif
                    @php($a = $answers->get($q->id))
                    @php($canEdit = ! $readonly && in_array($q->id, $editable, true))
                    @php($isMissing = collect($missing)->contains(fn ($m) => str_starts_with($m, $q->locationLabel().':')))
                    <div @class(['q-row', 'lv'.$q->level, 'is-missing' => $isMissing, 'is-locked' => ! $readonly && ! $canEdit]) @if ($canEdit) data-question @endif>
                        <span class="q-num">{{ $q->number }}</span>
                        <div class="min-w-0">
                            <p class="q-text">{{ $q->text }} @if ($q->is_required)<span class="req" aria-label="wajib">*</span>@endif</p>
                            <div class="q-meta">
                                @if ($q->panel)
                                    <span class="chip py-0.5">{{ $q->panel->label() }}</span>
                                @endif
                                @if ($a?->filler)
                                    <span>terakhir diisi {{ $a->filler->name }}, {{ $a->updated_at->timezone(config('coc.timezone'))->translatedFormat('d M Y H:i') }}</span>
                                @endif
                                @if (! $readonly && ! $canEdit)
                                    <span class="inline-flex items-center gap-1"><x-icon name="lock" size="12" /> bukan panel Anda</span>
                                @endif
                            </div>
                        </div>
                        @if (! $canEdit)
                            <div>
                                @php($decisionTone = ['yes' => 'badge-red', 'no' => 'badge-blue', 'na' => 'badge-gray'][$a?->decision] ?? 'badge-outline')
                                <span class="badge {{ $decisionTone }}">{{ $a?->decision ? \App\Models\Answer::DECISIONS[$a->decision] : '–' }}</span>
                            </div>
                            <div class="readonly-box">{{ $a?->justification ?: 'Tanpa justification' }}</div>
                        @else
                            <div class="segmented" role="radiogroup" aria-label="Jawaban {{ $q->number }}">
                                @foreach (\App\Models\Answer::DECISIONS as $value => $label)
                                    <label class="{{ $value }}"><input type="radio" name="answers[{{ $q->id }}][decision]" value="{{ $value }}" @checked($a?->decision === $value)>{{ $label }}</label>
                                @endforeach
                            </div>
                            <textarea name="answers[{{ $q->id }}][justification]" rows="1" placeholder="Tulis justification…" aria-label="Justification {{ $q->number }}">{{ $a?->justification }}</textarea>
                        @endif
                    </div>
                @endforeach
            </div>
        @endforeach
    @empty
        <div class="card">
            <x-empty-state icon="clipboard-list" title="Tidak ada pertanyaan" text="Tidak ada pertanyaan pada panel yang ditugaskan kepada Anda." />
        </div>
    @endforelse

    <div class="action-bar">
        <x-back-to-documents class="btn-ghost" />
        @if (! $readonly)
            <p class="hidden text-[13px] text-muted sm:block" aria-live="polite">
                Terjawab di halaman ini: <b class="font-semibold text-fg tabular-nums" data-answer-progress="fillform">–</b>
            </p>
            <div class="flex flex-wrap items-center gap-2">
                <button class="btn" name="then" value="save"><x-icon name="save" /> Simpan Draft</button>
                @if ($canSubmit)
                    <button class="btn btn-primary" name="then" value="submit" data-confirm="{{ $doc->form_type === 'major' ? 'Kirim form? Sistem menentukan klasifikasi dari seluruh jawaban: ada Yes → Major, semua No/N/A → sistem membuat Form 241.' : 'Kirim form? Sistem menentukan status akhir Major/Minor dari seluruh jawaban.' }}" data-confirm-ok="Kirim Form"><x-icon name="send" /> Kirim Form</button>
                @endif
            </div>
        @else
            <a class="btn" href="{{ route('documents.pdf', $doc) }}" target="_blank" rel="noopener" data-no-prefetch><x-icon name="file-down" /> PDF</a>
        @endif
    </div>
</form>
@endsection
