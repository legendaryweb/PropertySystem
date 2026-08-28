<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class BondReconciliationItem extends Model
{
    use HasUuids;

    protected $fillable = [
        'ownership_entity_id',
        'bond_id',
        'bond_statement_id',
        'schedule_closing_cents',
        'statement_closing_cents',
        'difference_cents',
        'message',
    ];
}
