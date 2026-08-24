<?php

namespace App\Domain\Tax;

/**
 * ITR12 "nature of marriage" when marital status is married.
 * Required for in-community-of-property treatment of a spouse's income.
 */
enum MarriageType: string
{
    case InCommunityOfProperty = 'in_community_of_property';
    case OutOfCommunity = 'out_of_community';
    case OutOfCommunityWithAccrual = 'out_of_community_with_accrual';
}
