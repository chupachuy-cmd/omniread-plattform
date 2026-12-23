<?php

namespace App\Support;

use App\Models\User;

class AdminViewMode
{
    public const SESSION_KEY = 'admin_view_mode';

    public const MODE_ADMIN = 'admin';

    public const MODE_AUTHOR_SIMPLE = User::CLIENT_TYPE_AUTHOR_SIMPLE;

    public const MODE_PUBLISHER = User::CLIENT_TYPE_PUBLISHER;

    /**
     * @var list<string>
     */
    public const MODES = [
        self::MODE_ADMIN,
        self::MODE_AUTHOR_SIMPLE,
        self::MODE_PUBLISHER,
    ];

    /**
     * Resolve the active view mode for the given user.
     * Non-admin users always fall back to their real client_type.
     */
    public static function current(?User $user): string
    {
        if ($user === null) {
            return self::MODE_AUTHOR_SIMPLE;
        }

        if (! $user->isAdmin()) {
            return $user->client_type ?? self::MODE_AUTHOR_SIMPLE;
        }

        $mode = session(self::SESSION_KEY, self::MODE_ADMIN);

        return in_array($mode, self::MODES, true) ? $mode : self::MODE_ADMIN;
    }

    /**
     * Store the active admin view mode in session.
     */
    public static function set(string $mode): void
    {
        if (! in_array($mode, self::MODES, true)) {
            $mode = self::MODE_ADMIN;
        }

        session([self::SESSION_KEY => $mode]);
    }

    /**
     * Determine whether an admin is currently previewing a client perspective.
     */
    public static function isPreviewing(?User $user): bool
    {
        return $user !== null
            && $user->isAdmin()
            && self::current($user) !== self::MODE_ADMIN;
    }

    /**
     * Determine whether the user is currently operating with full admin UI & scope.
     */
    public static function isEffectiveAdmin(?User $user): bool
    {
        return $user !== null
            && $user->isAdmin()
            && self::current($user) === self::MODE_ADMIN;
    }

    /**
     * Determine whether the publisher manuscript workflow (editorial profiles, ISBN/DOI, etc.) applies.
     */
    public static function usesPublisherFlow(?User $user): bool
    {
        if ($user === null) {
            return false;
        }

        if ($user->isAdmin()) {
            return in_array(self::current($user), [self::MODE_ADMIN, self::MODE_PUBLISHER], true);
        }

        return $user->isPublisher();
    }

    /**
     * Human-readable labels for the view mode switcher and preview banner.
     *
     * @return array<string, string>
     */
    public static function labels(): array
    {
        return [
            self::MODE_ADMIN => 'Admin',
            self::MODE_AUTHOR_SIMPLE => 'Autor Exprés',
            self::MODE_PUBLISHER => 'Editorial con catálogo',
        ];
    }
}
