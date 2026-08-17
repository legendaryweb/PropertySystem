<?php

namespace App\Models;

use App\Domain\Auth\GrantLevel;
use Database\Factories\ProfileGrantFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property string $tax_profile_id
 * @property int $user_id
 * @property GrantLevel $grant_level
 */
class ProfileGrant extends Model
{
    /** @use HasFactory<ProfileGrantFactory> */
    use HasFactory, HasUuids;

    protected $fillable = [
        'tax_profile_id',
        'user_id',
        'grant_level',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'grant_level' => GrantLevel::class,
        ];
    }

    public function profile(): BelongsTo
    {
        return $this->belongsTo(TaxProfile::class, 'tax_profile_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
