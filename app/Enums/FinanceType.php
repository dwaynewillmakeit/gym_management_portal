<?php

namespace App\Enums;

/**
 * Single-entry finance records (decisions R21): an entry and its category are
 * either income or expense.
 */
enum FinanceType: string
{
    case Income = 'income';
    case Expense = 'expense';

    public function label(): string
    {
        return match ($this) {
            self::Income => 'Income',
            self::Expense => 'Expense',
        };
    }

    /** Noun used in permission names, e.g. "view income", "view expenses". */
    public function permissionNoun(): string
    {
        return match ($this) {
            self::Income => 'income',
            self::Expense => 'expenses',
        };
    }

    /** Who the money came from / went to. */
    public function partyLabel(): string
    {
        return match ($this) {
            self::Income => 'Received from',
            self::Expense => 'Paid to',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Income => 'bg-label-success',
            self::Expense => 'bg-label-danger',
        };
    }
}
