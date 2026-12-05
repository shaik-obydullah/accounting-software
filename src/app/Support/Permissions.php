<?php

namespace App\Support;

final class Permissions
{
    public const VIEW_REPORTS = 'view reports';

    public const VIEW_CASHBOOK = 'view cashbook';

    public const CREATE_CASHBOOK_TRANSACTIONS = 'create cashbook transactions';

    public const VOID_CASHBOOK_TRANSACTIONS = 'void cashbook transactions';

    public const VIEW_INVOICES = 'view invoices';

    public const CREATE_INVOICES = 'create invoices';

    public const EDIT_INVOICES = 'edit invoices';

    public const VIEW_EXPENSES = 'view expenses';

    public const CREATE_EXPENSES = 'create expenses';

    public const VIEW_JOURNALS = 'view journals';

    public const CREATE_JOURNALS = 'create journals';

    public const POST_JOURNALS = 'post journals';

    public const REVERSE_JOURNALS = 'reverse journals';

    public const APPROVE_JOURNAL_ENTRIES = 'approve journal entries';

    public const VIEW_BANK = 'view bank';

    public const MANAGE_BANK = 'manage bank';

    public const RECONCILE_BANK = 'reconcile bank';

    public const MANAGE_PERIODS = 'manage periods';

    public const VIEW_AUDIT = 'view audit log';

    public const MANAGE_USERS = 'manage users';

    public const MANAGE_CHART_OF_ACCOUNTS = 'manage chart of accounts';

    public const MANAGE_SETTINGS = 'manage settings';

    /** @var array<int, string> */
    public const ALL = [
        self::VIEW_REPORTS,
        self::VIEW_CASHBOOK,
        self::CREATE_CASHBOOK_TRANSACTIONS,
        self::VOID_CASHBOOK_TRANSACTIONS,
        self::VIEW_INVOICES,
        self::CREATE_INVOICES,
        self::EDIT_INVOICES,
        self::VIEW_EXPENSES,
        self::CREATE_EXPENSES,
        self::VIEW_JOURNALS,
        self::CREATE_JOURNALS,
        self::POST_JOURNALS,
        self::REVERSE_JOURNALS,
        self::APPROVE_JOURNAL_ENTRIES,
        self::VIEW_BANK,
        self::MANAGE_BANK,
        self::RECONCILE_BANK,
        self::MANAGE_PERIODS,
        self::VIEW_AUDIT,
        self::MANAGE_USERS,
        self::MANAGE_CHART_OF_ACCOUNTS,
        self::MANAGE_SETTINGS,
    ];
}
