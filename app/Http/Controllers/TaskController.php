<?php

namespace App\Http\Controllers;

use App\Models\CocDocument;
use Illuminate\Http\Request;

/** FR-11: Tugas Saya / List of Relevant CoC */
class TaskController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $docs = CocDocument::with(['template', 'parent', 'panelAssignments.panel', 'personnel'])
            ->visibleTo($user)->search($request->q)->orderByDesc('id')->get();

        return view('tasks.index', compact('docs', 'user'));
    }
}
