<?php

namespace App\Models\Enums;

enum DebtType: string
{
    case CreditCard = 'CREDIT_CARD';
    case PersonalLoan = 'PERSONAL_LOAN';
    case StoreAccount = 'STORE_ACCOUNT';
    case VehicleFinance = 'VEHICLE_FINANCE';
    case Mortgage = 'MORTGAGE';
    case FamilyFriend = 'FAMILY_FRIEND';
    case DebtReview = 'DEBT_REVIEW';
    case Other = 'OTHER';
}
