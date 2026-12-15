<?php

namespace App\Services;

use App\Models\Answer;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Container\Attributes\Singleton;
use Illuminate\Support\Arr;

/**
 * Pengaturan Mgr untuk nilai di config/coc.php. Nilai yang diubah disimpan di tabel settings dan
 * menimpa config('coc.*') pada setiap request (middleware ApplyCocSettings); kunci yang tidak
 * tersimpan memakai nilai config/coc.php. Singleton supaya nilai bawaan dicatat sebelum ditimpa.
 */
#[Singleton]
class SettingService
{
    /** @var array<string, mixed>|null isi config('coc') sebelum ditimpa pengaturan tersimpan */
    private ?array $defaults = null;

    /**
     * Kunci (jalur di config coc) yang dapat diubah lewat halaman Pengaturan.
     *
     * @return array<string, array{group: string, label: string, type: string, rules: array<int, string>, options?: array<string, string>, hint?: string}>
     */
    public function definitions(): array
    {
        return [
            'booking.prefix' => ['group' => 'Booking Number', 'label' => 'Awalan', 'type' => 'text', 'rules' => ['required', 'string', 'max:10', 'alpha_num:ascii'], 'hint' => 'Bagian PTD pada PTD/XXX/CC/MM/YYYY.'],
            'booking.code' => ['group' => 'Booking Number', 'label' => 'Kode', 'type' => 'text', 'rules' => ['required', 'string', 'max:10', 'alpha_num:ascii'], 'hint' => 'Bagian CC pada PTD/XXX/CC/MM/YYYY.'],
            'booking.pad' => ['group' => 'Booking Number', 'label' => 'Jumlah digit nomor urut', 'type' => 'number', 'rules' => ['required', 'integer', 'between:1,6'], 'hint' => 'Bagian XXX; 3 = 001.'],
            'booking.reset' => ['group' => 'Booking Number', 'label' => 'Reset nomor urut', 'type' => 'select', 'rules' => ['required', 'in:yearly,monthly,never'], 'options' => ['yearly' => 'Setiap tahun', 'monthly' => 'Setiap bulan', 'never' => 'Tidak pernah']],
            'serial.prefix' => ['group' => 'Serial Number', 'label' => 'Awalan', 'type' => 'text', 'rules' => ['required', 'string', 'max:10', 'alpha_num:ascii'], 'hint' => 'Bagian SN pada SN-0001.'],
            'serial.pad' => ['group' => 'Serial Number', 'label' => 'Jumlah digit nomor urut', 'type' => 'number', 'rules' => ['required', 'integer', 'between:1,8'], 'hint' => '4 = 0001.'],
            'max_per_panel' => ['group' => 'Penugasan', 'label' => 'Maks. personel per panel', 'type' => 'number', 'rules' => ['required', 'integer', 'between:1,10'], 'hint' => 'Batas CVE/AWO pada satu Questioner Panel.'],
            'copy_assignments_to_minor' => ['group' => 'Penugasan', 'label' => 'Salin penugasan Form 248 ke Form 241', 'type' => 'toggle', 'rules' => ['boolean'], 'hint' => 'Hanya panel yang juga ada di Form 241; Verified/Approved By mengikutinya.'],
            'justification_required_for' => ['group' => 'Pengisian & persetujuan', 'label' => 'Justification wajib untuk jawaban', 'type' => 'checkboxes', 'rules' => ['array'], 'options' => Answer::DECISIONS],
            'approval_rule' => ['group' => 'Pengisian & persetujuan', 'label' => 'Persetujuan AWO selesai bila', 'type' => 'select', 'rules' => ['required', 'in:all,any'], 'options' => ['all' => 'Semua Approved By setuju', 'any' => 'Satu Approved By setuju'], 'hint' => 'Verifikasi CVE selalu menunggu seluruh Verified By.'],
            'timezone' => ['group' => 'Pengisian & persetujuan', 'label' => 'Zona waktu operasional', 'type' => 'select', 'rules' => ['required', 'timezone:all'], 'options' => ['Asia/Jakarta' => 'WIB (Asia/Jakarta)', 'Asia/Makassar' => 'WITA (Asia/Makassar)', 'Asia/Jayapura' => 'WIT (Asia/Jayapura)']],
        ];
    }

    /** Nama field form untuk satu kunci; titik diganti karena dibaca validator sebagai array bersarang */
    public function field(string $key): string
    {
        return str_replace('.', '_', $key);
    }

    /** @return array<string, array<int, string>> */
    public function rules(): array
    {
        $rules = [];
        foreach ($this->definitions() as $key => $def) {
            $rules[$this->field($key)] = $def['type'] === 'checkboxes' ? ['nullable', ...$def['rules']] : $def['rules'];
            if ($def['type'] === 'checkboxes') {
                $rules[$this->field($key).'.*'] = ['in:'.implode(',', array_keys($def['options']))];
            }
        }

        return $rules;
    }

    /** @return array<string, string> */
    public function attributeNames(): array
    {
        return collect($this->definitions())->mapWithKeys(fn ($def, $key) => [$this->field($key) => $def['group'].' – '.$def['label']])->all();
    }

    /** Terapkan nilai tersimpan ke config('coc.*'); kunci yang tidak tersimpan memakai nilai config/coc.php */
    public function apply(): void
    {
        $this->defaults ??= config('coc');
        $config = $this->defaults;
        $definitions = $this->definitions();

        foreach (Setting::pluck('value', 'key') as $key => $value) {
            if (array_key_exists($key, $definitions)) {
                Arr::set($config, $key, $value);
            }
        }

        config(['coc' => $config]);
    }

    /** Nilai config/coc.php untuk satu kunci, sebelum ditimpa pengaturan tersimpan */
    public function default(string $key): mixed
    {
        $this->defaults ??= config('coc');

        return Arr::get($this->defaults, $key);
    }

    /**
     * Simpan nilai yang berbeda dari config/coc.php; nilai yang sama dengan bawaan dihapus dari tabel.
     *
     * @param  array<string, mixed>  $input  data tervalidasi dengan nama field dari field()
     * @return array<int, string> label pengaturan yang berubah
     */
    public function save(array $input, User $editor): array
    {
        $changed = [];
        foreach ($this->definitions() as $key => $def) {
            $value = $this->cast($def['type'], $input[$this->field($key)] ?? null);
            if ($value !== $this->cast($def['type'], config('coc.'.$key))) {
                $changed[] = $def['group'].' – '.$def['label'];
            }
            if ($value === $this->cast($def['type'], $this->default($key))) {
                Setting::where('key', $key)->delete();
            } else {
                Setting::updateOrCreate(['key' => $key], ['value' => $value, 'updated_by' => $editor->id]);
            }
        }
        $this->apply();

        return $changed;
    }

    private function cast(string $type, mixed $value): mixed
    {
        return match ($type) {
            'number' => (int) $value,
            'toggle' => (bool) $value,
            'checkboxes' => collect($value ?? [])->map(fn ($v) => (string) $v)->unique()->sort()->values()->all(),
            default => (string) $value,
        };
    }
}
