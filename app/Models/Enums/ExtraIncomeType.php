<?php

namespace App\Models\Enums;

enum ExtraIncomeType: string
{
    case Overtime = 'OVERTIME';
    case Freelance = 'FREELANCE';
    case Bonus = 'BONUS';
    case SideProject = 'SIDE_PROJECT';
    case OnceOff = 'ONCE_OFF';
    case Reimbursement = 'REIMBURSEMENT';
    case CashGift = 'CASH_GIFT';
    case SaleOfItem = 'SALE_OF_ITEM';
    case Refund = 'REFUND';
    case Other = 'OTHER';
}
