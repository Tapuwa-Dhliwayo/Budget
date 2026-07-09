<?php

namespace App\Models\Enums;

enum GoalType: string
{
    case EmergencyFund = 'EMERGENCY_FUND';
    case DebtPayoff = 'DEBT_PAYOFF';
    case EssentialItem = 'ESSENTIAL_ITEM';
    case RentDeposit = 'RENT_DEPOSIT';
    case HolidayTravel = 'HOLIDAY_TRAVEL';
    case SchoolFees = 'SCHOOL_FEES';
    case HomeImprovement = 'HOME_IMPROVEMENT';
    case Investment = 'INVESTMENT';
    case Custom = 'CUSTOM';
}
