<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\TaxYearResource;
use App\Models\TaxYear;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class TaxYearController extends Controller
{
    /**
     * The tax-year catalogue is shared reference data, not tenant data — every
     * authorised caller sees the same years (K §14.4). Read-only.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        return TaxYearResource::collection(
            $this->paginateOrAll(TaxYear::query()->orderBy('start_date'), $request)
        );
    }

    public function show(TaxYear $taxYear): TaxYearResource
    {
        return new TaxYearResource($taxYear);
    }
}
