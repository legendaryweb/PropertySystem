<?php

namespace App\Models\Registry;

use Illuminate\Database\Eloquent\Model;

/**
 * A physical property as known to the registry (deliverable E §3.2).
 *
 * Deliberately boring: identity only, no market or financial data. The registry
 * is the single writer of `uid`; PIP and PMD store it and never mint their own.
 */
class RegistryProperty extends Model
{
    protected $table = 'registry.properties';

    protected $primaryKey = 'uid';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'uid',
        'erf_number',
        'scheme_name',
        'scheme_number',
        'unit_number',
        'title_deed_number',
        'municipality',
        'suburb',
        'normalised_address',
        'erf_number_norm',
        'scheme_name_norm',
        'scheme_number_norm',
        'unit_number_norm',
        'title_deed_number_norm',
        'municipality_norm',
        'suburb_norm',
    ];
}
