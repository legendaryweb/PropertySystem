<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\TaxRules\RuleProposalStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\DecideRuleProposalRequest;
use App\Http\Requests\Api\V1\StoreRuleProposalRequest;
use App\Http\Resources\Api\V1\RuleProposalResource;
use App\Models\RuleProposal;
use App\Services\RuleProposalService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * The proposal/approval workflow (K §13). Proposals are written PENDING_REVIEW
 * only; the admin-only decision endpoint is the sole path to an ACTIVE rule.
 */
class RuleProposalController extends Controller
{
    public function __construct(private readonly RuleProposalService $proposals)
    {
    }

    public function store(StoreRuleProposalRequest $request): RuleProposalResource
    {
        $proposal = $this->proposals->propose($request->validated(), $request->user());

        return new RuleProposalResource($proposal);
    }

    public function index(Request $request): AnonymousResourceCollection
    {
        $query = RuleProposal::query()->latest();

        if ($request->filled('status')) {
            $query->where('status', $request->query('status'));
        }

        return RuleProposalResource::collection(
            $query->paginate($request->integer('per_page', 25)),
        );
    }

    public function decide(DecideRuleProposalRequest $request, string $proposal): RuleProposalResource
    {
        $model = RuleProposal::query()->findOrFail($proposal);

        if ($model->status !== RuleProposalStatus::PendingReview) {
            abort(409, 'This proposal has already been decided.');
        }

        $decided = $this->proposals->decide(
            $model,
            $request->validated('decision'),
            $request->user(),
        );

        return new RuleProposalResource($decided);
    }
}
