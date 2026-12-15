<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Setting;
use App\Services\SettingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Halaman Pengaturan SE2K Mgr: nilai config/coc.php yang disimpan di tabel settings */
class SettingController extends Controller
{
    public function __construct(private SettingService $settings) {}

    public function edit(): View
    {
        $groups = collect($this->settings->definitions())
            ->map(fn (array $def, string $key) => $def + [
                'key' => $key,
                'field' => $this->settings->field($key),
                'value' => config('coc.'.$key),
                'default' => $this->settings->default($key),
            ])
            ->groupBy('group');
        $lastChange = Setting::with('editor')->latest('updated_at')->first();

        return view('settings.edit', compact('groups', 'lastChange'));
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate($this->settings->rules(), [], $this->settings->attributeNames());
        $changed = $this->settings->save($data, $request->user());

        if (! $changed) {
            return redirect()->route('settings.edit')->with('ok', 'Tidak ada pengaturan yang berubah.');
        }
        ActivityLog::record('settings.updated', 'Mengubah pengaturan: '.implode('; ', $changed));

        return redirect()->route('settings.edit')->with('ok', 'Pengaturan tersimpan ('.count($changed).' nilai diubah).');
    }
}
