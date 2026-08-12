<?php

namespace App\Domain\Knowledge;

enum ObservationType: string
{
    case Inspection = 'inspection';
    case PhoneCall = 'phone_call';
    case ResidentFeedback = 'resident_feedback';
    case AgentDiscussion = 'agent_discussion';
    case Visit = 'visit';
    case NeighbourInterview = 'neighbour_interview';
    case AiSummary = 'ai_summary';
    case Other = 'other';
}
