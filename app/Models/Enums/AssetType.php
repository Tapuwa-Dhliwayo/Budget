<?php

namespace App\Models\Enums;

enum AssetType: string
{
    case BankAccount = 'BANK_ACCOUNT';
    case EmergencyFund = 'EMERGENCY_FUND';
    case Cash = 'CASH';
    case Investment = 'INVESTMENT';
    case Retirement = 'RETIREMENT';
    case Property = 'PROPERTY';
    case Vehicle = 'VEHICLE';
    case Business = 'BUSINESS';
    case Other = 'OTHER';
}
