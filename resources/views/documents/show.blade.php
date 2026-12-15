@extends('layouts.app')
@section('title', $doc->booking_number)
@section('content')
@php
    $me = auth()->user();
    $tz = config('coc.timezone');
    $byPanel = $doc->panelAssignments->groupBy('panel_id');
    $formPanels = $doc->formPanels();
    $assigned = $doc->assignedPanelCount();
    $totalPanels = $doc->totalPanelCount();
    $isApproved = in_array($doc->process_status, \App\Support\Status::APPROVED, true);
    $continuesToMinor = $doc->form_type === 'major' && $doc->final_status === 'minor' && $doc->minorForm;
    // Riwayat persetujuan rangkaian: Form 248 Minor diajukan dari Form 241-nya
    $history = $approvalDoc->is($doc) ? $doc->approvals : $doc->approvals->concat($approvalDoc->approvals)->sortBy('id')->values();
@endphp

<x-page-header :title="$doc->booking_number" :description="$doc->title" class="[&_.page-title]:font-mono [&_.page-title]:tracking-tight">
    <x-slot:breadcrumbs>
        <a href="{{ $me->isAdmin() ? route('documents.index') : route('tasks.index') }}">{{ $me->isAdmin() ? 'Dokumen CoC' : 'Tugas Saya' }}</a>
        <x-icon name="chevron-right" />
        <span>Detail dokumen</span>
    </x-slot:breadcrumbs>
    <div class="mt-3 flex flex-wrap items-center gap-2">
        <x-form-type :doc="$doc" />
        <x-status-badge :status="$doc->process_status" />
        @if ($doc->final_status)
            <x-final-badge :value="$doc->final_status" />
        @endif
        <span class="chip">{{ $doc->template->versionLabel() }}</span>
    </div>
    <x-slot:actions>
        @if ($canAssign && $doc->isEditable())
            <a class="btn" href="{{ route('assignments.edit', $doc) }}"><x-icon name="users" /> Penugasan</a>
        @endif
        @if ($canManage && $doc->isEditable())
            <a class="btn" href="{{ route('documents.edit', $doc) }}"><x-icon name="pencil" /> Ubah Identitas</a>
        @endif
        <a class="btn" href="{{ route('documents.pdf', $doc) }}" target="_blank" rel="noopener" data-no-prefetch><x-icon name="file-down" /> PDF{{ $isApproved ? '' : ' (draft)' }}</a>
        @if ($canClose)
            <form method="post" action="{{ route('documents.close', $doc) }}">
                @csrf
                <button class="btn" data-confirm="Tutup CoC {{ $doc->booking_number }}? Seluruh dokumen dalam rangkaian ini (Form 248 beserta Form 241-nya bila ada) berstatus Ditutup dan tidak dapat diubah lagi." data-confirm-ok="Tutup CoC"><x-icon name="lock" /> Tutup CoC</button>
            </form>
        @endif
        @if ($canRequestApproval)
            <form method="post" action="{{ route('documents.request-approval', $doc) }}">
                @csrf
                <button class="btn btn-primary" data-confirm="Ajukan persetujuan untuk dokumen {{ $doc->booking_number }}? Personel Verified By (CVE) memverifikasi lebih dulu, lalu Approved By (AWO) menyetujui." data-confirm-ok="Ajukan"><x-icon name="send" /> Ajukan Persetujuan</button>
            </form>
        @endif
        @if ($continuesToMinor && $canOpen['minor'])
            <a @class(['btn', 'btn-primary' => ! $doc->isEditable()]) href="{{ route('documents.show', $doc->minorForm) }}"><x-icon name="arrow-right" /> Lanjut ke Form 241</a>
        @endif
        @if ($canFill)
            <a class="btn btn-primary" href="{{ route('documents.fill', $doc) }}"><x-icon name="square-pen" /> Isi Form</a>
        @elseif (! $doc->isEditable())
            <a class="btn" href="{{ route('documents.fill', $doc) }}"><x-icon name="eye" /> Lihat Jawaban</a>
        @endif
    </x-slot:actions>
</x-page-header>

<div class="flex flex-col gap-4 lg:gap-5">
    @if ($doc->isSuperseded())
        <div class="alert alert-warning mb-0" role="status">
            <x-icon name="triangle-alert" />
            <p>Form 248 <x-doc-number :doc="$doc->parent" :link="$canOpen['parent']" /> diklasifikasi ulang menjadi <b>Major</b> oleh Admin, sehingga Form 241 ini tidak dilanjutkan. Persetujuan diajukan dari Form 248.</p>
        </div>
    @elseif ($approvalHint)
        <div class="alert alert-info mb-0" role="status">
            <x-icon name="info" />
            <p>{{ $approvalHint }}</p>
        </div>
    @endif

    @if ($pendingApproval)
        @php($isVerify = $pendingApproval->kind === 'verified')
        <section @class(['card overflow-hidden ring-2', 'ring-indigo-500/25 dark:ring-indigo-400/25' => $isVerify, 'ring-violet-500/25 dark:ring-violet-400/25' => ! $isVerify]) aria-labelledby="approve-title">
            <form method="post" action="{{ route('approvals.act', $doc) }}">
                @csrf
                <div class="card-header">
                    <div class="flex items-start gap-3">
                        <span @class(['tone-chip', 'tone-indigo' => $isVerify, 'tone-purple' => ! $isVerify])><x-icon :name="$isVerify ? 'shield-check' : 'stamp'" /></span>
                        <div>
                            <h2 id="approve-title" class="card-title">{{ $isVerify ? 'Tindakan verifikasi Anda (Verified By)' : 'Tindakan persetujuan Anda (Approved By)' }}</h2>
                            <p class="card-description">{{ $isVerify
                                ? 'Periksa jawaban dokumen, lalu verifikasi atau kembalikan untuk revisi. Setelah semua Verified By (CVE) memverifikasi, dokumen diteruskan ke Approved By (AWO).'
                                : 'Seluruh Verified By (CVE) sudah memverifikasi. Tinjau jawaban dokumen, lalu setujui atau kembalikan untuk revisi.' }}</p>
                            @if ($doc->form_type === 'minor' && $doc->parent)
                                <p class="card-description">Tindakan ini juga berlaku untuk Form 248 <x-doc-number :doc="$doc->parent" :link="$canOpen['parent']" /> (klasifikasi Minor).</p>
                            @endif
                        </div>
                    </div>
                    <a class="card-link" href="{{ route('documents.fill', $doc) }}">Lihat jawaban <x-icon name="arrow-right" /></a>
                </div>
                <div class="card-body">
                    <label class="label" for="comment">Komentar <span class="font-normal text-muted">({{ $isVerify ? 'wajib jika menolak verifikasi' : 'wajib jika tidak setuju' }})</span></label>
                    <textarea id="comment" name="comment" rows="2" placeholder="Tulis komentar untuk tim…"></textarea>
                </div>
                <div class="card-footer justify-end">
                    @if ($isVerify)
                        <button class="btn btn-danger" name="action" value="reject" data-confirm="Tolak verifikasi dan kembalikan dokumen ini untuk revisi?" data-confirm-ok="Tolak Verifikasi" data-confirm-tone="danger"><x-icon name="rotate-ccw" /> Tolak Verifikasi (kembalikan untuk revisi)</button>
                        <button class="btn btn-success" name="action" value="approve" data-confirm="Verifikasi dokumen {{ $doc->booking_number }}?" data-confirm-ok="Verifikasi"><x-icon name="shield-check" /> Verifikasi</button>
                    @else
                        <button class="btn btn-danger" name="action" value="reject" data-confirm="Kembalikan dokumen ini untuk revisi?" data-confirm-ok="Tidak Setuju" data-confirm-tone="danger"><x-icon name="rotate-ccw" /> Tidak Setuju (kembalikan untuk revisi)</button>
                        <button class="btn btn-success" name="action" value="approve" data-confirm="Setujui dokumen {{ $doc->booking_number }}?" data-confirm-ok="Setuju"><x-icon name="check" /> Setuju</button>
                    @endif
                </div>
            </form>
        </section>
    @endif

    {{-- Ringkasan status --}}
    <section class="card grid gap-px overflow-hidden bg-line sm:grid-cols-2 xl:grid-cols-4" aria-label="Ringkasan status">
        <div class="bg-surface p-5">
            <p class="text-xs font-medium text-muted">Status Proses</p>
            <div class="mt-2"><x-status-badge :status="$doc->process_status" /></div>
            <p class="mt-2 text-xs text-muted">Usia dokumen {{ $doc->ageInDays() }} hari</p>
        </div>
        <div class="bg-surface p-5">
            <p class="text-xs font-medium text-muted">Status Akhir</p>
            <div class="mt-2"><x-final-badge :value="$doc->final_status" /></div>
            @if ($doc->classificationLabel())
                <p class="mt-2 text-xs text-muted">{{ $doc->form_type === 'minor' ? 'H' : 'F' }}. Classification: {{ $doc->classificationLabel() }}</p>
            @endif
            @if ($doc->form_type === 'major')
                <p class="mt-1 text-xs text-muted">Ada Yes → Major · Semua No/N/A → lanjut ke Form 241</p>
            @endif
        </div>
        <div class="bg-surface p-5">
            <p class="text-xs font-medium text-muted">Progres pengisian</p>
            <x-progress :p="$progress" class="mt-3" />
        </div>
        <div class="bg-surface p-5">
            <p class="text-xs font-medium text-muted">Panel ditugaskan</p>
            <p class="mt-1.5 text-2xl font-semibold tracking-tight text-fg tabular-nums">{{ $assigned }}<span class="text-base font-medium text-muted">/{{ $totalPanels }}</span></p>
            <p class="mt-1 text-xs text-muted">{{ $assigned }} dari {{ $totalPanels }} panel</p>
        </div>
    </section>

    <div class="grid items-start gap-4 lg:gap-5 xl:grid-cols-3">
        <div class="flex min-w-0 flex-col gap-4 lg:gap-5 xl:col-span-2">
            <section class="card" aria-labelledby="identity-title">
                <div class="card-header">
                    <div>
                        <h2 id="identity-title" class="card-title">Identitas Dokumen</h2>
                        <p class="card-description">{{ $doc->formName() }}: data utama dokumen dan rujukannya</p>
                    </div>
                </div>
                <dl class="dl-grid p-5">
                    <div><dt>Booking Number</dt><dd class="font-mono">{{ $doc->booking_number }}</dd></div>
                    <div><dt>Serial Number</dt><dd class="font-mono">{{ $doc->serial_number }}</dd></div>
                    <div><dt>Produk (Type)</dt><dd>{{ $doc->product_type }}</dd></div>
                    <div><dt>Revisi</dt><dd class="font-mono">{{ str_pad($doc->revision, 2, '0', STR_PAD_LEFT) }}</dd></div>
                    <div class="sm:col-span-2"><dt>Alasan</dt><dd class="font-normal leading-relaxed">{{ $doc->reason ?: '–' }}</dd></div>
                    <div><dt>Target Approval</dt><dd>{{ $doc->approval_target ?: '–' }}</dd></div>
                    @if ($doc->form_type === 'minor')
                        <div><dt>D. Reference (Form 248)</dt><dd>{{ $doc->reference_number ?: '–' }}</dd></div>
                        <div><dt>E. Alteration / Repair</dt><dd>{{ $doc->change_kind ? \App\Models\CocDocument::CHANGE_KINDS[$doc->change_kind] : 'Belum dipilih' }}</dd></div>
                    @endif
                    <div><dt>Dibuat oleh</dt><dd>{{ $doc->creator->name }}</dd></div>
                    <div><dt>Tanggal Pembuatan</dt><dd>{{ $doc->created_date->translatedFormat('d M Y') }}</dd></div>
                    @if ($doc->parent)
                        <div><dt>Form 248 asal</dt><dd><x-doc-number :doc="$doc->parent" :link="$canOpen['parent']" /></dd></div>
                    @endif
                    @if ($doc->minorForm)
                        <div><dt>Form 241 lanjutan</dt><dd><x-doc-number :doc="$doc->minorForm" :link="$canOpen['minor']" /></dd></div>
                    @endif
                    @if ($doc->submitted_at)
                        <div><dt>Dikirim</dt><dd>{{ $doc->submitted_at->timezone($tz)->translatedFormat('d M Y H:i') }}</dd></div>
                    @endif
                    @if ($doc->archive)
                        <div><dt>Arsip</dt><dd>Finished CoC Database · {{ $doc->archive->archived_at->timezone($tz)->translatedFormat('d M Y') }}</dd></div>
                    @endif
                </dl>
            </section>

            <section class="card overflow-hidden" aria-labelledby="panels-title">
                <div class="card-header">
                    <div>
                        <h2 id="panels-title" class="card-title">Penugasan Panel</h2>
                        <p class="card-description">Personel CVE/AWO yang mengisi tiap Questioner Panel</p>
                    </div>
                    @if ($canAssign && $doc->isEditable())
                        <a class="card-link" href="{{ route('assignments.edit', $doc) }}">Atur <x-icon name="arrow-right" /></a>
                    @endif
                </div>
                <div class="divide-y divide-line">
                    @forelse ($formPanels as $p)
                        <div class="flex flex-wrap items-center gap-x-4 gap-y-2 px-5 py-3">
                            <span class="w-20 shrink-0 text-[13px] font-semibold text-fg">{{ $p->label() }}</span>
                            <div class="flex min-w-0 flex-1 flex-wrap gap-1.5">
                                @forelse ($byPanel[$p->id] ?? [] as $a)
                                    <span class="chip"><span class="avatar size-4 text-[9px]">{{ strtoupper(mb_substr($a->user->name, 0, 1)) }}</span>{{ $a->user->name }} <span class="text-muted">{{ strtoupper($a->affiliation) }}</span></span>
                                @empty
                                    <span class="inline-flex items-center gap-1.5 text-[13px] text-muted"><x-icon name="user-x" size="14" /> Belum ditugaskan</span>
                                @endforelse
                            </div>
                        </div>
                    @empty
                        <p class="px-5 py-6 text-[13px] text-muted">{{ $doc->form_type === 'minor' && ! $doc->change_kind ? 'Pilih bagian E (Repair/Alteration) terlebih dahulu.' : 'Tidak ada panel pada form ini.' }}</p>
                    @endforelse
                </div>
            </section>
        </div>

        <div class="flex min-w-0 flex-col gap-4 lg:gap-5">
            <section class="card" aria-labelledby="signoff-title">
                <div class="card-header">
                    <div>
                        <h2 id="signoff-title" class="card-title">Personel Sign-off</h2>
                        <p class="card-description">Mengikuti penugasan panel: CVE menjadi Verified By dan memverifikasi, lalu AWO menjadi Approved By dan menyetujui. Penetapan nama bukan bukti persetujuan telah dilakukan (BR-18).</p>
                    </div>
                </div>
                <div class="flex flex-col gap-4 p-5">
                    @foreach (\App\Models\PersonnelAssignment::KINDS as $kind => $label)
                        <div>
                            <p class="text-xs font-medium text-muted">{{ $label }}</p>
                            <div class="mt-1.5 flex flex-wrap gap-1.5">
                                @forelse ($doc->personnel->where('kind', $kind) as $p)
                                    <span class="chip">{{ $p->user->name }}{{ $p->is_creator ? ' (pembuat)' : '' }}</span>
                                @empty
                                    <span class="text-[13px] text-subtle">Belum ditetapkan</span>
                                @endforelse
                            </div>
                        </div>
                    @endforeach
                </div>
            </section>

            <section class="card" aria-labelledby="approval-history-title">
                <div class="card-header">
                    <div>
                        <h2 id="approval-history-title" class="card-title">Riwayat Persetujuan</h2>
                        @if ($approvalDoc->isNot($doc))
                            <p class="card-description">Rangkaian ini diajukan dari Form 241 <x-doc-number :doc="$approvalDoc" :link="$canOpen['minor']" />.</p>
                        @endif
                    </div>
                </div>
                <div class="card-body">
                    @forelse ($history as $a)
                        <div class="timeline-item">
                            <span class="avatar avatar-sm">{{ strtoupper(mb_substr($a->user->name, 0, 1)) }}</span>
                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-x-2 gap-y-1">
                                    <p class="text-[13px] font-medium text-fg">{{ $a->user->name }}</p>
                                    @php($actionTone = ['pending' => $a->kind === 'verified' ? 'badge-indigo' : 'badge-purple', 'approve' => 'badge-green'][$a->action] ?? 'badge-red')
                                    <span class="badge {{ $actionTone }}">{{ $a->actionLabel() }}</span>
                                </div>
                                <p class="mt-0.5 text-xs text-muted">{{ collect([$a->kindLabel(), 'Putaran '.$a->round, (int) $a->coc_document_id !== $doc->id ? 'Form 241' : null, $a->acted_at?->timezone($tz)->translatedFormat('d M Y H:i')])->filter()->implode(' · ') }}</p>
                                @if ($a->comment)
                                    <p class="mt-2 rounded-lg bg-surface-2 px-3 py-2 text-[13px] text-fg-2 ring-1 ring-line ring-inset">“{{ $a->comment }}”</p>
                                @endif
                            </div>
                        </div>
                    @empty
                        <x-empty-state icon="stamp" title="Belum ada permintaan persetujuan" class="py-4" />
                    @endforelse
                </div>
            </section>

            <section class="card" aria-labelledby="activity-title">
                <div class="card-header">
                    <div>
                        <h2 id="activity-title" class="card-title">Riwayat Aktivitas</h2>
                    </div>
                    <span class="badge badge-outline tabular-nums">{{ $logs->count() }}</span>
                </div>
                <div class="card-body max-h-[32rem] overflow-y-auto" style="scrollbar-width: thin">
                    @forelse ($logs as $l)
                        <div class="timeline-item">
                            @if ($l->user)
                                <span class="avatar avatar-sm">{{ strtoupper(mb_substr($l->user->name, 0, 1)) }}</span>
                            @else
                                <span class="avatar avatar-sm avatar-muted"><x-icon name="layers" size="14" /></span>
                            @endif
                            <div class="min-w-0 flex-1">
                                <p class="text-[13px] leading-snug text-fg">{{ $l->summary }}</p>
                                <p class="mt-1 text-xs text-muted">{{ $l->user?->name ?? 'Sistem' }} · <time datetime="{{ $l->created_at->toIso8601String() }}">{{ $l->created_at->timezone($tz)->translatedFormat('d M Y H:i') }}</time></p>
                            </div>
                        </div>
                    @empty
                        <x-empty-state icon="history" title="Belum ada aktivitas" class="py-4" />
                    @endforelse
                </div>
            </section>
        </div>
    </div>
</div>

<div class="action-bar">
    <x-back-to-documents class="btn-ghost" />
    <p class="hidden min-w-0 flex-1 truncate text-right text-[13px] text-muted sm:block">
        <span class="font-mono font-medium text-fg">{{ $doc->booking_number }}</span> · {{ $doc->title }}
    </p>
</div>
@endsection
