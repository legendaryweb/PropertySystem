<?php

namespace App\Console\Commands;

use App\Contracts\RegistryResolver;
use App\Models\Property;
use Illuminate\Console\Command;

/**
 * One-off reconciliation of PIP's provisional `property_uid`s against the
 * registry (deliverable E §3.6).
 *
 * Walks every PIP property, submits its identity claims to the registry with its
 * current uid as `proposed_uid`, and rewrites any uid the registry maps
 * elsewhere. The registry adopts `proposed_uid` for freshly-minted properties, so
 * uids stay stable in the normal case and only genuine duplicates are rewritten.
 */
class RegistryReconcileCommand extends Command
{
    protected $signature = 'registry:reconcile';

    protected $description = 'Reconcile PIP provisional property uids with the registry (E §3.6).';

    public function handle(RegistryResolver $registry): int
    {
        $reconciled = 0;
        $rewritten = 0;

        Property::query()
            ->withTrashed()
            ->orderBy('id')
            ->chunkById(100, function ($properties) use ($registry, &$reconciled, &$rewritten): void {
                foreach ($properties as $property) {
                    $claims = $property->registryClaims();
                    $claims['proposed_uid'] = $property->property_uid;

                    $uid = $registry->resolve($claims)['property_uid'];
                    $reconciled++;

                    if ($property->property_uid === $uid) {
                        continue;
                    }

                    // `property_uid` is a non-unique reference, so two PIP listing
                    // rows may legitimately point at the same physical unit (E §3.4).
                    $property->forceFill(['property_uid' => $uid])->save();
                    $rewritten++;
                }
            });

        $this->info("Reconciled {$reconciled} properties, rewrote {$rewritten} uid(s).");

        return self::SUCCESS;
    }
}
