<?php

namespace App\Support;

final class Permissions
{
    public const VIEW_REPORTS = 'view reports';
    public const CREATE_INVOICES = 'create invoices';
    public const EDIT_INVOICES = 'edit invoices';
    public const APPROVE_JOURNAL_ENTRIES = 'approve journal entries';
    public const MANAGE_USERS = 'manage users';
    public const MANAGE_CHART_OF_ACCOUNTS = 'manage chart of accounts';
    public const MANAGE_SETTINGS = 'manage settings';

    /** @var array<int, string> */
    public const ALL = [
        self::VIEW_REPORTS,
        self::CREATE_INVOICES,
        self::EDIT_INVOICES,
        self::APPROVE_JOURNAL_ENTRIES,
        self::MANAGE_USERS,
        self::MANAGE_CHART_OF_ACCOUNTS,
        self::MANAGE_SETTINGS,
    ];
}
