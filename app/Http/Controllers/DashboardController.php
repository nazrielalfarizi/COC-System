<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Approval;
use App\Models\CocDocument;
use App\Support\Status;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user()->load('affiliations.panel');

        if ($user->isAdmin()) {
            $counts = CocDocument::selectRaw('process_status, count(*) as total')->groupBy('process_status')->pluck('total', 'process_status');
            $stats = [
                'total' => CocDocument::count(),
                'unassigned' => $counts[Status::BELUM_DITUGASKAN] ?? 0,
                'working' => ($counts[Status::DITUGASKAN] ?? 0) + ($counts[Status::MENGERJAKAN] ?? 0) + ($counts[Status::PERLU_REVISI] ?? 0),
                'minor_working' => CocDocument::where('form_type', 'minor')->whereIn('process_status', [Status::DITUGASKAN, Status::MENGERJAKAN, Status::PERLU_REVISI])->count(),
            ];
            $attention = [
                ['icon' => 'user-x', 'tone' => 'gray', 'label' => 'Dokumen belum memiliki penugasan', 'count' => $stats['unassigned'], 'url' => route('documents.index', ['status' => Status::BELUM_DITUGASKAN])],
                ['icon' => 'square-pen', 'tone' => 'amber', 'label' => 'Form 241 (Minor) sedang diisi', 'count' => $stats['minor_working'], 'url' => route('documents.index', ['form' => 'minor'])],
                ['icon' => 'shield-check', 'tone' => 'indigo', 'label' => 'Menunggu verifikasi CVE', 'count' => $counts[Status::MENUNGGU_VERIFIKASI] ?? 0, 'url' => route('documents.index', ['status' => Status::MENUNGGU_VERIFIKASI])],
                ['icon' => 'hourglass', 'tone' => 'purple', 'label' => 'Menunggu persetujuan AWO', 'count' => $counts[Status::MENUNGGU_PERSETUJUAN] ?? 0, 'url' => route('documents.index', ['status' => Status::MENUNGGU_PERSETUJUAN])],
                ['icon' => 'rotate-ccw', 'tone' => 'red', 'label' => 'Dikembalikan untuk revisi', 'count' => $counts[Status::PERLU_REVISI] ?? 0, 'url' => route('documents.index', ['status' => Status::PERLU_REVISI])],
            ];
            $monthStart = now(config('coc.timezone'))->startOfMonth()->toDateString();
            $monthTotal = CocDocument::where('created_date', '>=', $monthStart)->count();
            $monthDone = CocDocument::where('created_date', '>=', $monthStart)->whereIn('process_status', Status::APPROVED)->count();
            $completion = $monthTotal ? (int) round($monthDone / $monthTotal * 100) : 0;
            $recent = CocDocument::latest('id')->limit(6)->get();
            // Sebaran dokumen per status proses, dalam urutan alur kerja (grafik "Alur Dokumen")
            $pipeline = collect(Status::LABELS)->map(fn ($label, $key) => [
                'key' => $key, 'label' => $label, 'tone' => Status::COLORS[$key], 'count' => (int) ($counts[$key] ?? 0),
            ])->values();
            $activities = ActivityLog::with('user')->where('subject_type', CocDocument::class)->latest('id')->limit(6)->get();

            return view('dashboard.admin', compact('stats', 'attention', 'recent', 'completion', 'monthTotal', 'monthDone', 'pipeline', 'activities'));
        }

        $tasks = CocDocument::with(['template', 'panelAssignments.panel'])->visibleTo($user)
            ->whereIn('process_status', Status::EDITABLE)->orderBy('created_date')->get();
        $approvals = Approval::with('document')->where('user_id', $user->id)->where('action', 'pending')->get();
        $finished = CocDocument::visibleTo($user)->whereNotIn('process_status', Status::EDITABLE)->count();
        $notifications = $user->cocNotifications()->limit(5)->get();

        return view('dashboard.user', compact('user', 'tasks', 'approvals', 'finished', 'notifications'));
    }
}
