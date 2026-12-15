<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** TH_Penugasan_Panel: personel CVE/AWO yang ditugaskan pada satu panel sebuah dokumen */
class PanelAssignment extends Model
{
    protected $fillable = ['coc_document_id', 'panel_id', 'user_id', 'affiliation', 'status', 'assigned_by'];

    public function document(): BelongsTo { return $this->belongsTo(CocDocument::class, 'coc_document_id'); }
    public function panel(): BelongsTo { return $this->belongsTo(Panel::class); }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
}
