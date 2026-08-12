<?php

return [
    'thresholds' => [
        'investment_score' => (float) env('DEAL_MIN_INVESTMENT_SCORE', 70),
        'max_risk_score' => (float) env('DEAL_MAX_RISK_SCORE', 60),
        'composite_rank' => (float) env('DEAL_MIN_COMPOSITE_RANK', 65),
    ],
];
