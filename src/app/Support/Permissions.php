<?php

namespace App\Support;

final class Permissions
{
    public const VIEW_REPORTS = 'view reports';

    public const VIEW_CASHBOOK = 'view cashbook';

    public const CREATE_CASHBOOK_TRANSACTIONS = 'create cashbook transactions';

    public const VOID_CASHBOOK_TRANSACTIONS = 'void cashbook transactions';

    public const CREATE_INVOICES = 'create invoices';

    public const EDIT_INVOICES = 'edit invoices';

    public const APPROVE_JOURNAL_ENTRIES = 'approve journal entries';

    public const MANAGE_USERS = 'manage users';

    public const MANAGE_CHART_OF_ACCOUNTS = 'manage chart of accounts';

    public const MANAGE_SETTINGS = 'manage settings';

    /** @var array<int, string> */
    public const ALL = [
        self::VIEW_REPORTS,
        self::VIEW_CASHBOOK,
        self::CREATE_CASHBOOK_TRANSACTIONS,
        self::VOID_CASHBOOK_TRANSACTIONS,
        self::CREATE_INVOICES,
        self::EDIT_INVOICES,
        self::APPROVE_JOURNAL_ENTRIES,
        self::MANAGE_USERS,
        self::MANAGE_CHART_OF_ACCOUNTS,
        self::MANAGE_SETTINGS,
    ];
}
