<?php

namespace App\Domain\Knowledge;

enum TimelineEventType: string
{
    case PropertyListed = 'property_listed';
    case PriceReduced = 'price_reduced';
    case PriceIncreased = 'price_increased';
    case OfferSubmitted = 'offer_submitted';
    case Sold = 'sold';
    case LevyIncreased = 'levy_increased';
    case SpecialLevy = 'special_levy';
    case Agm = 'agm';
    case RoofReplacement = 'roof_replacement';
    case ManagingAgentChanged = 'managing_agent_changed';
    case CourtCase = 'court_case';
    case CrimeIncident = 'crime_incident';
    case MaintenanceCompleted = 'maintenance_completed';
    case FactCreated = 'fact_created';
    case FactSuperseded = 'fact_superseded';
    case ObservationRecorded = 'observation_recorded';
    case DocumentIngested = 'document_ingested';
    case CalculationRun = 'calculation_run';
    case DealDiscovered = 'deal_discovered';
    case DealScored = 'deal_scored';
    case Other = 'other';
}
