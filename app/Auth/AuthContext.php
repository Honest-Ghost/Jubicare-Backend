<?php

namespace App\Auth;

use App\Models\User;
use App\Support\ApiException;
use App\Support\Dates;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * The authenticated caller as every service sees it: user, staff profile, partner and the
 * village scope resolved ONCE per request. Services never trust a partner id from the client.
 */
final class AuthContext
{
    /** @param list<int>|null $villageIds null = whole partner (ADMIN) */
    public function __construct(
        public readonly User $user,
        public readonly ?object $staff,
        public readonly object $partner,
        public readonly ?array $villageIds,
        public readonly string $today,
    ) {}

    public static function load(User $user): self
    {
        $partner = DB::table('partners')->find($user->partner_id) ?? throw ApiException::unauthenticated();
        $staff = DB::table('staff_profiles')->where('user_id', $user->id)->first();
        // A deactivated account loses access immediately, not when its access token expires.
        if (! $user->is_active || ($staff && $staff->status === 'INACTIVE') || ! $partner->is_active) {
            throw ApiException::unauthenticated();
        }

        return new self($user, $staff, $partner, $staff ? ScopeResolver::villageIds($staff) : null, Dates::today());
    }

    public static function current(): self
    {
        return app(self::class);
    }

    public function role(): string
    {
        return $this->user->role;
    }

    public function isAdmin(): bool
    {
        return $this->user->role === 'ADMIN';
    }

    public function partnerId(): int
    {
        return (int) $this->partner->id;
    }

    public function inScope(int $villageId): bool
    {
        return $this->villageIds === null || in_array($villageId, $this->villageIds, true);
    }

    /** Field-role endpoints need a staff profile. */
    public function requireStaff(): object
    {
        return $this->staff ?? throw ApiException::forbidden('This action needs a field staff account.');
    }

    public function staffId(): ?int
    {
        return $this->staff ? (int) $this->staff->id : null;
    }

    /** Adds `village_id IN (scope)` unless the caller sees the whole partner. */
    public function scopeVillages(Builder $query, string $column): Builder
    {
        if ($this->villageIds !== null) {
            $query->whereIn($column, $this->villageIds ?: [0]);
        }

        return $query;
    }
}
