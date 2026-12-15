@extends('layouts.app')
@section('title', 'Pratinjau '.$template->versionLabel())
@section('content')
<x-page-header :title="'Pratinjau · '.$template->typeLabel().' v'.$template->version" description="Bentuk pertanyaan yang diterima User (hanya pertanyaan aktif).">
    <x-slot:breadcrumbs>
        <a href="{{ route('templates.index') }}">Manajemen Form</a>
        <x-icon name="chevron-right" />
        <a href="{{ route('templates.show', $template) }}">{{ $template->versionLabel() }}</a>
        <x-icon name="chevron-right" />
        <span>Pratinjau</span>
    </x-slot:breadcrumbs>
    <x-slot:actions>
        <a class="btn" href="{{ route('templates.show', $template) }}"><x-icon name="arrow-left" /> Kembali</a>
    </x-slot:actions>
</x-page-header>

<section class="card mb-6" aria-label="Kop dokumen">
    <dl class="meta-grid">
        <div><dt>No.</dt><dd class="font-mono">PTD/XXX/CC/MM/YYYY</dd></div>
        <div><dt>Revision</dt><dd>–</dd></div>
        <div><dt>Date</dt><dd>–</dd></div>
        <div><dt>Form</dt><dd class="font-mono">{{ $template->form_code }}</dd></div>
    </dl>
</section>

@foreach ($questions as $sectionId => $byCrit)
    @php($sec = $template->sections->firstWhere('id', $sectionId))
    <h2 class="section-title">
        {{ $sec->label() }}
        @if ($sec->branch)
            <span class="font-normal tracking-normal text-muted normal-case">({{ $sec->branch === 'repair' ? 'bila E = Repair' : 'bila E = Alteration' }})</span>
        @endif
    </h2>
    @foreach ($byCrit as $qs)
        @php($crit = $qs->first()->criterion)
        <div class="crit-card">
            <div class="crit-head">
                <span class="crit-num">{{ $crit->number ?: $sec->code }}</span>
                <div>
                    @if ($crit->group_label)
                        <p class="text-[11px] font-semibold tracking-wide text-muted">{{ $crit->group_label }}</p>
                    @endif
                    <p class="text-sm font-semibold text-fg">{{ $crit->label() }}</p>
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
                <div class="q-row lv{{ $q->level }}">
                    <span class="q-num">{{ $q->number }}</span>
                    <div class="min-w-0">
                        <p class="q-text">{{ $q->text }} @if ($q->is_required)<span class="req">*</span>@endif</p>
                        @if ($q->panel)
                            <div class="q-meta"><span class="chip py-0.5">Panel {{ $q->panel->number }}</span></div>
                        @endif
                    </div>
                    <div class="segmented opacity-70" aria-hidden="true">
                        @foreach (\App\Models\Answer::DECISIONS as $label)
                            <label><input type="radio" disabled>{{ $label }}</label>
                        @endforeach
                    </div>
                    <textarea disabled rows="1" placeholder="Justification" aria-label="Justification (pratinjau)"></textarea>
                </div>
            @endforeach
        </div>
    @endforeach
@endforeach
@endsection
