<?php

namespace App\Support;

use App\Models\User;

final class GobioRoles
{
    public const SUPER_ADMIN = 'super-admin';

    public const OWNER = 'owner';

    public const ADMIN = 'admin';

    public const EDITOR = 'editor';

    public const UMUM = 'umum';

    /**
     * @var array<string, int>
     */
    public const RANK = [
        self::SUPER_ADMIN => 100,
        self::OWNER => 80,
        self::ADMIN => 60,
        self::EDITOR => 60,
        self::UMUM => 10,
    ];

    /**
     * @var array<string, string>
     */
    public const LABELS = [
        self::SUPER_ADMIN => 'Super Admin',
        self::OWNER => 'Owner',
        self::ADMIN => 'Admin',
        self::EDITOR => 'Editor',
        self::UMUM => 'Umum',
    ];

    public static function rank(string $role): int
    {
        return self::RANK[$role] ?? 0;
    }

    public static function label(string $role): string
    {
        return self::LABELS[$role] ?? $role;
    }

    /**
     * @return list<string>
     */
    public static function staff(): array
    {
        return [self::SUPER_ADMIN, self::OWNER, self::ADMIN, self::EDITOR];
    }

    /**
     * @return list<string>
     */
    public static function categoryManagers(): array
    {
        return [self::SUPER_ADMIN, self::OWNER, self::ADMIN];
    }

    public static function canManageCategories(?User $actor): bool
    {
        return $actor !== null && $actor->hasAnyRole(...self::categoryManagers());
    }

    public static function isSuperAdmin(?User $actor): bool
    {
        return $actor !== null && $actor->hasRole(self::SUPER_ADMIN);
    }

    public static function primary(?User $actor): ?string
    {
        if ($actor === null) {
            return null;
        }

        $actor->loadMissing('roles');
        $role = $actor->roles->sortByDesc(fn ($role) => self::rank($role->name))->first();

        return $role?->name;
    }

    public static function canSeeSuperAdmin(User $actor): bool
    {
        return self::isSuperAdmin($actor);
    }

    /**
     * @return array<string, string>
     */
    public static function labelsFor(User $actor): array
    {
        if (self::canSeeSuperAdmin($actor)) {
            return self::LABELS;
        }

        return array_filter(
            self::LABELS,
            fn (string $name): bool => $name !== self::SUPER_ADMIN,
            ARRAY_FILTER_USE_KEY,
        );
    }

    public static function isHiddenFrom(User $actor, string $role): bool
    {
        return $role === self::SUPER_ADMIN && ! self::canSeeSuperAdmin($actor);
    }

    /**
     * @return array<string, string>
     */
    public static function labelsForWebLogs(): array
    {
        return array_filter(
            self::LABELS,
            fn (string $name): bool => $name !== self::SUPER_ADMIN,
            ARRAY_FILTER_USE_KEY,
        );
    }
}
