<?php

namespace App\Enums;

enum UserRole: string
{
    case SuperAdmin = 'super_admin';
    case BusinessOwner = 'business_owner';
    case BranchManager = 'branch_manager';
    case Staff = 'staff';
    case Customer = 'customer';

    public function label(): string
    {
        return match ($this) {
            self::SuperAdmin => 'Super Admin',
            self::BusinessOwner => 'Business Owner',
            self::BranchManager => 'Branch Manager',
            self::Staff => 'Staff',
            self::Customer => 'Customer',
        };
    }

    public function dashboardRoute(): string
    {
        return match ($this) {
            self::SuperAdmin => 'admin.dashboard',
            self::BusinessOwner => 'merchant.dashboard',
            self::BranchManager => 'merchant.dashboard',
            self::Staff => 'staff.scanner',
            self::Customer => 'wallet.index',
        };
    }

    public function isTenantOperator(): bool
    {
        return in_array($this, [self::BusinessOwner, self::BranchManager, self::Staff], true);
    }

    public function canManageTenant(): bool
    {
        return in_array($this, [self::BusinessOwner, self::BranchManager], true);
    }
}
