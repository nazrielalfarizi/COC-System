<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Archive;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/** FR-19: Finished CoC Database */
class ArchiveController extends Controller
{
    public function index(Request $request)
    {
        $items = Archive::with('document.parent', 'document.minorForm')
            ->whereHas('document', fn ($q) => $q->search($request->q)
                ->when($request->final, fn ($w, $f) => $w->where('final_status', $f)))
            ->latest('archived_at')->paginate(20)->withQueryString();

        return view('archives.index', compact('items'));
    }

    public function download(Archive $archive)
    {
        abort_unless(Storage::disk('local')->exists($archive->file_path), 404, 'File PDF arsip tidak ditemukan.');
        ActivityLog::record('archive.downloaded', 'Mengunduh PDF arsip '.$archive->document->booking_number, $archive->document);

        return Storage::disk('local')->download($archive->file_path, basename($archive->file_path));
    }
}
