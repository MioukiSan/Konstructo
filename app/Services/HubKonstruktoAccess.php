<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Log;

/**
 * Single source of truth for Konstrukto role and position authorization derived from Ligao Hub claims.
 */
class HubKonstruktoAccess
{
    /**
     * Map of Hub department codes to allowed Konstrukto staff positions.
     * The first position in each list is the default position when none is set.
     *
     * @var array<string, list<string>>
     */
    public const DEPARTMENT_POSITIONS = [
        'ENGINEERING' => ['engineer', 'architect', 'administrative_aide'],
        'CPDO' => ['cpdo'],
        'BFP' => ['BFP'],
        'CTO' => ['treasurer'],
        'TREASURY' => ['treasurer'],
        'ASSESSOR' => ['assessor'],
        'OCM' => ['mayor'],
        'MAYOR' => ['mayor'],
        'MONITORING' => ['monitoring'],
    ];

    /**
     * Normalize department codes from a Hub OAuth or introspect payload.
     *
     * @param  array<string, mixed>  $payload
     * @return list<string>
     */
    public static function extractDepartments(array $payload): array
    {
        $raw = $payload['departments'] ?? null;
        if (! is_array($raw)) {
            $single = trim((string) ($payload['department'] ?? ''));
            $raw = $single !== '' ? [$single] : [];
        }

        $departments = [];
        foreach ($raw as $dept) {
            $normalized = strtoupper(trim((string) $dept));
            if ($normalized !== '') {
                $departments[] = $normalized;
            }
        }

        return array_values(array_unique($departments));
    }

    /**
     * Return allowed Konstrukto staff departments.
     *
     * @return list<string>
     */
    public static function allowedStaffDepartments(): array
    {
        return array_keys(self::DEPARTMENT_POSITIONS);
    }

    /**
     * Normalize a position string (preserving canonical uppercase 'BFP').
     */
    public static function normalizePosition(string $position): string
    {
        $trimmed = trim($position);

        return strtolower($trimmed) === 'bfp' ? 'BFP' : strtolower($trimmed);
    }

    /**
     * Compute allowed positions for the given Hub departments.
     *
     * @param  list<string>  $hubDepartments
     * @return list<string>
     */
    public static function allowedPositionsForDepartments(array $hubDepartments): array
    {
        $allowed = [];
        foreach ($hubDepartments as $department) {
            $key = strtoupper(trim($department));
            foreach (self::DEPARTMENT_POSITIONS[$key] ?? [] as $position) {
                if (! in_array($position, $allowed, true)) {
                    $allowed[] = $position;
                }
            }
        }

        return $allowed;
    }

    /**
     * Compute default position for the first matching Konstrukto department.
     *
     * @param  list<string>  $hubDepartments
     */
    public static function defaultPositionForDepartments(array $hubDepartments): ?string
    {
        foreach ($hubDepartments as $department) {
            $key = strtoupper(trim($department));
            $positions = self::DEPARTMENT_POSITIONS[$key] ?? [];
            if ($positions !== []) {
                return $positions[0];
            }
        }

        return null;
    }

    /**
     * Resolve local Konstrukto role strictly from Hub roles and Hub departments.
     * Never preserves stale elevated roles when Hub revokes them.
     *
     * @param  list<string>  $hubRoles
     * @param  list<string>  $hubDepartments
     */
    public static function resolveRole(array $hubRoles, array $hubDepartments): string
    {
        $configuredAdminRoles = (array) config('services.hub.admin_roles', ['hub_superadmin']);
        if (count(array_intersect($hubRoles, $configuredAdminRoles)) > 0) {
            return 'admin';
        }

        $configuredStaffRoles = (array) config('services.hub.staff_roles', ['staff', 'department_admin']);
        $hasStaffRole = count(array_intersect($hubRoles, $configuredStaffRoles)) > 0;
        $hasAllowedDepartment = count(array_intersect($hubDepartments, self::allowedStaffDepartments())) > 0;

        if ($hasStaffRole && $hasAllowedDepartment) {
            return 'staff';
        }

        return 'applicant';
    }

    /**
     * Synchronize the user's staff position with their authorized Hub departments.
     * Clears the position when the user is no longer staff.
     *
     * @param  list<string>  $hubDepartments
     */
    public static function syncStaffPosition(User $user, array $hubDepartments): void
    {
        try {
            if ($user->role !== 'staff') {
                if ($user->profile && $user->profile->position !== null) {
                    $user->profile->update(['position' => null]);
                }

                return;
            }

            $allowed = self::allowedPositionsForDepartments($hubDepartments);
            $current = $user->profile?->position;

            if (is_string($current) && trim($current) !== '') {
                $normalizedCurrent = self::normalizePosition($current);
                if (in_array($normalizedCurrent, $allowed, true)) {
                    if ($current !== $normalizedCurrent) {
                        $user->profile->update(['position' => $normalizedCurrent]);
                    }

                    return;
                }
            }

            $defaultPosition = self::defaultPositionForDepartments($hubDepartments);
            if ($defaultPosition !== null) {
                $user->profile()->updateOrCreate(
                    ['user_id' => $user->id],
                    ['position' => $defaultPosition]
                );
            } elseif ($user->profile && $user->profile->position !== null) {
                $user->profile->update(['position' => null]);
            }
        } catch (\Throwable $e) {
            Log::warning('Konstrukto Hub Access: Unable to sync staff position from Hub departments.', [
                'user_id' => $user->id,
                'departments' => $hubDepartments,
                'exception' => $e::class,
            ]);
        }
    }
}
