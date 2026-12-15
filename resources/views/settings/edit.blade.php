@extends('layouts.app')
@section('title', 'Pengaturan')
@section('content')
@php
    $tz = config('coc.timezone');
    $groupNotes = [
        'Booking Number' => 'Format PTD/XXX/CC/MM/YYYY untuk dokumen yang dibuat berikutnya.',
        'Serial Number' => 'Nomor urut SN-0001 dibuat saat Form 248 dibuat; Form 241 memakai Serial Number Form 248 asalnya.',
        'Penugasan' => 'Batas personel dan penyalinan penugasan saat sistem membuat Form 241.',
        'Pengisian & persetujuan' => 'Aturan justification, tahap persetujuan AWO, dan zona waktu.',
    ];
    $display = fn (array $f, mixed $value) => match ($f['type']) {
        'toggle' => $value ? 'Ya' : 'Tidak',
        'checkboxes' => collect($value)->map(fn ($v) => $f['options'][$v] ?? $v)->implode(', ') ?: 'Tidak ada',
        'select' => $f['options'][$value] ?? $value,
        default => (string) $value,
    };
@endphp

<x-page-header title="Pengaturan" description="Nilai pengaturan CoC (config/coc.php) yang masih menunggu konfirmasi PTDI. Nilai yang diubah disimpan di database dan menimpa nilai bawaan." />

<form method="post" action="{{ route('settings.update') }}" class="card max-w-4xl" data-unsaved-guard>
    @csrf
    @method('PUT')

    <div class="divide-y divide-line">
        @foreach ($groups as $group => $fields)
            <fieldset class="grid gap-x-8 gap-y-5 p-5 lg:grid-cols-3 lg:p-6">
                <legend class="sr-only">{{ $group }}</legend>
                <div>
                    <h2 class="text-sm font-semibold text-fg">{{ $group }}</h2>
                    <p class="mt-1 text-[13px] text-muted">{{ $groupNotes[$group] ?? '' }}</p>
                </div>
                <div class="grid gap-4 sm:grid-cols-2 lg:col-span-2">
                    @foreach ($fields as $f)
                        @php($name = $f['field'])
                        @php($hint = trim(($f['hint'] ?? '').' Bawaan: '.$display($f, $f['default']).'.'))
                        @switch($f['type'])
                            @case('select')
                                <div>
                                    <label class="label" for="{{ $name }}">{{ $f['label'] }}</label>
                                    <select id="{{ $name }}" name="{{ $name }}">
                                        @foreach ($f['options'] as $value => $label)
                                            <option value="{{ $value }}" @selected(old($name, $f['value']) == $value)>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                    <p class="hint">{{ $hint }}</p>
                                    @error($name)<p class="field-error">{{ $message }}</p>@enderror
                                </div>
                                @break
                            @case('toggle')
                                <div class="sm:col-span-2">
                                    <input type="hidden" name="{{ $name }}" value="0">
                                    <label class="choice w-fit">
                                        <input type="checkbox" name="{{ $name }}" value="1" @checked(old($name, $f['value']))>
                                        {{ $f['label'] }}
                                    </label>
                                    <p class="hint">{{ $hint }}</p>
                                    @error($name)<p class="field-error">{{ $message }}</p>@enderror
                                </div>
                                @break
                            @case('checkboxes')
                                <div class="sm:col-span-2">
                                    <p class="label">{{ $f['label'] }}</p>
                                    <div class="flex flex-wrap gap-2">
                                        @foreach ($f['options'] as $value => $label)
                                            <label class="choice">
                                                <input type="checkbox" name="{{ $name }}[]" value="{{ $value }}" @checked(in_array($value, old($name, $f['value']) ?? [], true))>
                                                {{ $label }}
                                            </label>
                                        @endforeach
                                    </div>
                                    <p class="hint">{{ $hint }}</p>
                                    @error($name)<p class="field-error">{{ $message }}</p>@enderror
                                    @error($name.'.*')<p class="field-error">{{ $message }}</p>@enderror
                                </div>
                                @break
                            @default
                                <div>
                                    <label class="label" for="{{ $name }}">{{ $f['label'] }}</label>
                                    <input type="{{ $f['type'] === 'number' ? 'number' : 'text' }}" id="{{ $name }}" name="{{ $name }}" value="{{ old($name, $f['value']) }}" required @class(['font-mono' => $f['type'] === 'text'])>
                                    <p class="hint">{{ $hint }}</p>
                                    @error($name)<p class="field-error">{{ $message }}</p>@enderror
                                </div>
                        @endswitch
                    @endforeach
                </div>
            </fieldset>
        @endforeach
    </div>

    <div class="card-footer rounded-b-xl bg-surface-2/60">
        <p class="text-xs text-muted">
            @if ($lastChange)
                Terakhir diubah {{ $lastChange->editor?->name ? 'oleh '.$lastChange->editor->name.', ' : '' }}{{ $lastChange->updated_at->timezone($tz)->translatedFormat('d M Y H:i') }}
            @else
                Semua nilai masih memakai bawaan config/coc.php.
            @endif
        </p>
        <div class="flex flex-wrap items-center gap-2">
            <a class="btn btn-ghost" href="{{ route('settings.edit') }}">Batal</a>
            <button class="btn btn-primary"><x-icon name="save" /> Simpan Pengaturan</button>
        </div>
    </div>
</form>
@endsection
