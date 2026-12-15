<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserAffiliation extends Model
{
    protected $fillable = ['user_id', 'type', 'panel_id'];

    public const TYPES = ['staff' => 'SE2K Staff', 'spv' => 'SE2K Spv', 'mgr' => 'SE2K Mgr', 'cve' => 'CVE (Design Office)', 'awo' => 'AWO (Airworthiness Office)'];

    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function panel(): BelongsTo { return $this->belongsTo(Panel::class); }
}
