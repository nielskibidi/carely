<?php

namespace App\Services;

use App\Enums\RoleName;
use App\Models\User;

/**
 * Resolves the start page and the sidebar menu for a user's role.
 *
 * Only destinations that already exist are returned. Role-specific pages
 * (patient home, counter registration, reports, ...) are added in the phases
 * that build those pages, so this class stays the single mapping to update.
 */
final class RoleNavigationService
{
    /**
     * Deterministic order when a user somehow holds more than one role.
     *
     * @var array<int, RoleName>
     */
    private const ROLE_PRIORITY = [
        RoleName::Admin,
        RoleName::Management,
        RoleName::Registrar,
        RoleName::Nurse,
        RoleName::Patient,
    ];

    /**
     * Return the highest-priority Carely role held by the user.
     *
     * Unrecognized Spatie role names are ignored on purpose, so leftover or
     * mistyped roles fall back to the safe default instead of guessing.
     */
    public function primaryRole(?User $user): ?RoleName
    {
        if ($user === null) {
            return null;
        }

        foreach (self::ROLE_PRIORITY as $role) {
            if ($user->hasRole($role->value)) {
                return $role;
            }
        }

        return null;
    }

    public function hasKnownRole(?User $user): bool
    {
        return $this->primaryRole($user) !== null;
    }

    /**
     * The safe landing page after authentication.
     *
     * Every Carely role currently shares the dashboard because it is the only
     * authenticated page that exists. The public landing page is the fallback
     * for accounts without a recognized role.
     */
    public function homeUrl(?User $user): string
    {
        return $this->hasKnownRole($user)
            ? route('dashboard', absolute: false)
            : route('home', absolute: false);
    }

    /**
     * The sidebar menu items the user is allowed to see.
     *
     * @return array<int, array{key: string, title: string, href: string}>
     */
    public function menuFor(?User $user): array
    {
        return match ($this->primaryRole($user)) {
            RoleName::Patient => [
                [
                    'key' => 'home',
                    'title' => 'Beranda',
                    'href' => route('dashboard', absolute: false),
                ],
                [
                    'key' => 'account',
                    'title' => 'Akun',
                    'href' => route('profile.edit', absolute: false),
                ],
            ],
            RoleName::Admin => [
                [
                    'key' => 'dashboard',
                    'title' => 'Dashboard',
                    'href' => route('dashboard', absolute: false),
                ],
                [
                    'key' => 'clinics',
                    'title' => 'Poli',
                    'href' => route('admin.clinics.index', absolute: false),
                ],
                [
                    'key' => 'doctors',
                    'title' => 'Dokter',
                    'href' => route('admin.doctors.index', absolute: false),
                ],
                [
                    'key' => 'schedules',
                    'title' => 'Jadwal & Kuota',
                    'href' => route('admin.schedules.index', absolute: false),
                ],
            ],
            RoleName::Registrar => [
                [
                    'key' => 'dashboard',
                    'title' => 'Dashboard',
                    'href' => route('dashboard', absolute: false),
                ],
                [
                    'key' => 'patients',
                    'title' => 'Pasien',
                    'href' => route('staff.patients.index', absolute: false),
                ],
            ],
            RoleName::Nurse,
            RoleName::Management => [
                [
                    'key' => 'dashboard',
                    'title' => 'Dashboard',
                    'href' => route('dashboard', absolute: false),
                ],
            ],
            null => [],
        };
    }
}
