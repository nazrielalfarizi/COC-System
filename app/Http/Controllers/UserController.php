<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Panel;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** FR-02 Management Pengguna */
class UserController extends Controller
{
    public function index(Request $request)
    {
        $users = User::with('affiliations.panel')
            ->when($request->q, fn ($q, $t) => $q->where(fn ($w) => $w->where('name', 'like', "%$t%")->orWhere('nik', 'like', "%$t%")->orWhere('email', 'like', "%$t%")))
            ->when($request->aff, fn ($q, $a) => $q->whereHas('affiliations', fn ($w) => $w->where('type', $a)))
            ->orderBy('name')->paginate(20)->withQueryString();
        return view('users.index', compact('users'));
    }

    public function create()
    {
        return view('users.form', ['user' => new User(['role' => 'user', 'is_active' => true]), 'panels' => Panel::orderBy('number')->get()]);
    }

    public function edit(User $user)
    {
        return view('users.form', ['user' => $user->load('affiliations'), 'panels' => Panel::orderBy('number')->get()]);
    }

    public function store(Request $request)
    {
        return $this->save($request, new User());
    }

    public function update(Request $request, User $user)
    {
        return $this->save($request, $user);
    }

    private function save(Request $request, User $user)
    {
        $data = $request->validate([
            'nik' => ['required', 'string', 'max:30', Rule::unique('users')->ignore($user->id)],
            'name' => 'required|string|max:255',
            'email' => ['required', 'email', Rule::unique('users')->ignore($user->id)],
            'role' => 'required|in:admin,user',
            'is_active' => 'boolean',
            'password' => [$user->exists ? 'nullable' : 'required', 'nullable', 'string', 'min:8'],
            'aff' => 'array',
            'aff.*' => 'in:staff,spv,mgr',
            'cve_panels' => 'array', 'cve_panels.*' => 'exists:panels,id',
            'awo_panels' => 'array', 'awo_panels.*' => 'exists:panels,id',
        ], [], ['nik' => 'NIK', 'name' => 'nama']);

        $aff = $data['aff'] ?? [];
        // BR-02: Spv/Mgr = Admin; Staff/CVE/AWO = User
        if ($data['role'] === 'user' && array_intersect($aff, ['spv', 'mgr'])) {
            throw ValidationException::withMessages(['role' => 'Afiliasi SE2K Spv/Mgr memegang peran Admin.']);
        }
        if (! $aff && empty($data['cve_panels']) && empty($data['awo_panels'])) {
            throw ValidationException::withMessages(['aff' => 'Pilih minimal satu afiliasi.']);
        }

        DB::transaction(function () use ($user, $data, $aff, $request) {
            $user->fill(collect($data)->only(['nik', 'name', 'email', 'role'])->all());
            $user->is_active = $request->boolean('is_active');
            if (! empty($data['password'])) $user->password = $data['password'];
            $user->save();
            $user->affiliations()->delete();
            foreach ($aff as $t) $user->affiliations()->create(['type' => $t]);
            foreach ($data['cve_panels'] ?? [] as $p) $user->affiliations()->create(['type' => 'cve', 'panel_id' => $p]);
            foreach ($data['awo_panels'] ?? [] as $p) $user->affiliations()->create(['type' => 'awo', 'panel_id' => $p]);
        });
        ActivityLog::record('user.saved', "Menyimpan data pengguna {$user->name}", $user);
        return redirect()->route('users.index')->with('ok', "Data {$user->name} tersimpan.");
    }
}
