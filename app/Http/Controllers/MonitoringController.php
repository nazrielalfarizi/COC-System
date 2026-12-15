<?php

namespace App\Http\Controllers;

use App\Models\CocDocument;
use Illuminate\Http\Request;

/** FR-16: usia dokumen tidak dipakai sebagai indikator overdue */
class MonitoringController extends Controller
{
    public function index(Request $request)
    {
        $docs = CocDocument::with(['template', 'parent', 'panelAssignments.user', 'panelAssignments.panel'])
            ->search($request->q)
            ->when($request->status, fn ($q, $s) => $q->where('process_status', $s))
            ->when($request->form, fn ($q, $f) => $q->where('form_type', $f))
            ->orderBy('created_date')->paginate(20)->withQueryString();

        return view('monitoring.index', compact('docs'));
    }
}
