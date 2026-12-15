<?php

namespace App\Http\Controllers;

use App\Models\Approval;
use App\Models\CocDocument;
use App\Services\WorkflowService;
use Illuminate\Http\Request;

/**
 * FR-17 Persetujuan dua tahap (sheet Workflow): personel Verified By (CVE) memverifikasi lebih dulu,
 * lalu Approved By (AWO) menyetujui. Halaman ini memuat tugas verifikasi dan persetujuan milik user.
 */
class ApprovalController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $pending = Approval::with('document.template', 'document.parent')->where('user_id', $user->id)->where('action', 'pending')->latest('id')->get();
        $history = Approval::with('document')->where('user_id', $user->id)->where('action', '!=', 'pending')->latest('acted_at')->limit(20)->get();
        // Riwayat tetap tampil; dokumen yang tidak lagi ditugaskan kepada user tidak ditautkan
        $viewable = CocDocument::visibleTo($user)->whereKey($history->pluck('coc_document_id'))->pluck('id');

        return view('approvals.index', compact('pending', 'history', 'viewable'));
    }

    public function act(Request $request, CocDocument $document, WorkflowService $workflow)
    {
        $data = $request->validate(['action' => 'required|in:approve,reject', 'comment' => 'nullable|string|max:2000']);
        $kind = $document->approvals()->where('user_id', $request->user()->id)->where('action', 'pending')->value('kind');
        $workflow->act($document, $request->user(), $data['action'], $data['comment'] ?? null);
        $message = match (true) {
            $data['action'] === 'reject' => 'Dokumen dikembalikan untuk revisi.',
            $kind === 'verified' => 'Verifikasi dicatat. Setelah semua Verified By memverifikasi, dokumen diteruskan ke Approved By (AWO).',
            default => 'Persetujuan dicatat.',
        };

        return redirect()->route('approvals.index')->with('ok', $message);
    }
}
