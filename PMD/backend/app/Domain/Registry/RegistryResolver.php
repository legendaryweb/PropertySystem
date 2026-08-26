<?php

namespace App\Domain\Registry;

interface RegistryResolver
{
    /**
     * @param  array{erf_number?: ?string, scheme_name?: ?string, scheme_number?: ?string, unit_number?: ?string, title_deed_number?: ?string, suburb?: ?string}  $claims
     */
    public function resolve(array $claims): RegistryResolution;
}
