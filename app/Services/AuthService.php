<?php

namespace App\Services;

use App\Auth\AuthContext;
use App\Models\User;
use App\Support\ApiException;
use App\Support\CaptchaImage;
use App\Support\Dates;
use App\Support\Mapper;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

/**
 * Authentication (contract §1, BACKEND_REQUIREMENTS §2):
 * single-use hashed captcha, one generic failure message, rate limit per IP + username,
 * account lockout, short-lived Sanctum access tokens and rotating hashed refresh tokens.
 */
final class AuthService
{
    public const FAILED_MESSAGE = 'Invalid credentials or captcha';

    /** @return array{captchaId: string, image: string} */
    public function issueCaptcha(): array
    {
        $length = (int) config('jubicare.captcha.length');
        $answer = app()->environment('testing') && config('jubicare.captcha.test_answer')
            ? (string) config('jubicare.captcha.test_answer')
            : CaptchaImage::randomText($length);
        $id = (string) Str::uuid();

        DB::table('captcha_challenges')->where('expires_at', '<', now()->subDay())->delete();
        DB::table('captcha_challenges')->insert([
            'id' => $id,
            'answer_hash' => hash('sha256', strtoupper($answer)),
            'expires_at' => now()->addSeconds((int) config('jubicare.captcha.ttl_seconds')),
            'used_at' => null,
        ]);

        return ['captchaId' => $id, 'image' => CaptchaImage::dataUri($answer)];
    }

    /** @return array{response: array, refreshToken: string} */
    public function login(array $body, string $ip): array
    {
        $limits = config('jubicare.login');
        $key = 'login:'.strtolower($body['username']).'|'.$ip;
        if (RateLimiter::tooManyAttempts($key, $limits['max_attempts'])) {
            throw new ApiException('RATE_LIMITED', 'Too many attempts. Please wait a few minutes and try again.');
        }

        // Wrong captchas count towards the rate limit too, without touching the account lock.
        if (! $this->consumeCaptcha($body['captchaId'], $body['captchaText'])) {
            RateLimiter::hit($key, $limits['window_minutes'] * 60);
            throw new ApiException('CAPTCHA_INVALID', self::FAILED_MESSAGE);
        }

        $user = User::query()->where('username', $body['username'])->orderBy('id')->first();
        // Always run one Argon2id verify so response time does not reveal whether the username exists.
        $passwordOk = password_verify($body['password'], $user->password_hash ?? self::dummyHash());
        if (! $user || ! $passwordOk || ! $this->isUsable($user)) {
            RateLimiter::hit($key, $limits['window_minutes'] * 60);
            $this->recordFailure($user, $limits);
            throw ApiException::unauthenticated(self::FAILED_MESSAGE);
        }

        RateLimiter::clear($key);
        $user->forceFill(['failed_login_count' => 0, 'locked_until' => null, 'last_login_at' => Dates::nowDb()])->save();
        $staff = DB::table('staff_profiles')->where('user_id', $user->id)->first();

        return [
            'response' => $this->accessToken($user) + ['user' => self::authUser($user, $staff)],
            'refreshToken' => $this->issueRefreshToken($user->id),
        ];
    }

    /** Rotation: the presented token is revoked and a new pair is issued. */
    public function refresh(?string $presented): array
    {
        if (! $presented) {
            throw ApiException::unauthenticated();
        }
        $row = DB::table('refresh_tokens')->where('token_hash', hash('sha256', $presented))->first();
        if (! $row) {
            throw ApiException::unauthenticated();
        }
        if ($row->revoked_at !== null) {
            // A revoked token was replayed: assume theft and end every session of this user.
            $this->revokeAllFor((int) $row->user_id);
            throw ApiException::unauthenticated();
        }
        $revoked = DB::table('refresh_tokens')->where('id', $row->id)->whereNull('revoked_at')
            ->where('expires_at', '>', Dates::nowDb())->update(['revoked_at' => Dates::nowDb()]);
        $user = User::find($row->user_id);
        if ($revoked !== 1 || ! $user || ! $this->isUsable($user)) {
            throw ApiException::unauthenticated();
        }

        return ['response' => $this->accessToken($user), 'refreshToken' => $this->issueRefreshToken($user->id)];
    }

    public function logout(?string $presented, ?User $user): void
    {
        if ($presented) {
            DB::table('refresh_tokens')->where('token_hash', hash('sha256', $presented))
                ->whereNull('revoked_at')->update(['revoked_at' => Dates::nowDb()]);
        }
        $user?->currentAccessToken()?->delete();
    }

    /** Used on password reset: every refresh and access token of the user stops working. */
    public function revokeAllFor(int $userId): void
    {
        DB::table('refresh_tokens')->where('user_id', $userId)->whereNull('revoked_at')->update(['revoked_at' => Dates::nowDb()]);
        DB::table('personal_access_tokens')->where('tokenable_type', User::class)->where('tokenable_id', $userId)->delete();
    }

    /** GET /auth/me: user, profile, partner branding, sponsors and resolved scope. */
    public function me(AuthContext $ctx): array
    {
        $staff = $ctx->staff;
        $p = $ctx->partner;
        $villages = $ctx->scopeVillages(DB::table('villages'), 'id')->get(['id', 'block_id', 'district_id']);
        $ids = fn (string $col) => $villages->pluck($col)->unique()->map(fn ($v) => (string) $v)->values()->all();

        return [
            'user' => self::authUser($ctx->user, $staff),
            'profile' => $staff ? [
                'fullName' => $staff->full_name,
                'contactNo' => $staff->contact_no,
                'address' => $staff->address,
                'degree' => $staff->degree,
                'registrationNo' => $staff->registration_no,
                'profileImageUrl' => Mapper::fileUrl($staff->profile_image_id),
            ] : null,
            'partner' => [
                'name' => $p->name,
                'shortName' => $p->short_name,
                'legalName' => $p->legal_name,
                'logoUrl' => $p->logo_url,
                'techPartnerName' => $p->tech_partner_name,
                'primaryColor' => $p->primary_color,
            ],
            'sponsors' => DB::table('sponsors')->where('partner_id', $p->id)->orderBy('id')->get()
                ->map(fn ($s) => ['name' => $s->name, 'logoUrl' => $s->logo_url, 'tagline' => $s->tagline])->all(),
            'scope' => ['districtIds' => $ids('district_id'), 'blockIds' => $ids('block_id'), 'villageIds' => $ids('id')],
        ];
    }

    public static function authUser(User $user, ?object $staff): array
    {
        return [
            'id' => (string) $user->id,
            'role' => $user->role,
            'name' => $staff->full_name ?? 'Admin',
            'staffId' => $staff ? (string) $staff->id : null,
            'termsAcceptedAt' => Dates::iso($user->getRawOriginal('terms_accepted_at')),
        ];
    }

    /** Records the Terms and Conditions acceptance once; later calls keep the first time. */
    public function acceptTerms(User $user): array
    {
        if ($user->getRawOriginal('terms_accepted_at') === null) {
            DB::table('users')->where('id', $user->id)->update(['terms_accepted_at' => Dates::nowDb()]);
        }

        return ['termsAcceptedAt' => Dates::iso(DB::table('users')->where('id', $user->id)->value('terms_accepted_at'))];
    }

    public static function hashPassword(string $password): string
    {
        return password_hash($password, defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_DEFAULT);
    }

    private static function dummyHash(): string
    {
        static $hash = null;

        return $hash ??= self::hashPassword(bin2hex(random_bytes(16)));
    }

    /** A captcha is valid once, before expiry, case-insensitively; any attempt burns it. */
    private function consumeCaptcha(string $id, string $text): bool
    {
        $row = DB::table('captcha_challenges')->where('id', $id)->first();
        $burned = DB::table('captcha_challenges')->where('id', $id)->whereNull('used_at')
            ->where('expires_at', '>', Dates::nowDb())->update(['used_at' => Dates::nowDb()]);

        return $row && $burned === 1
            && hash_equals($row->answer_hash, hash('sha256', strtoupper(trim($text))));
    }

    private function isUsable(User $user): bool
    {
        if (! $user->is_active || ($user->locked_until && $user->locked_until->isFuture())) {
            return false;
        }

        return DB::table('staff_profiles')->where('user_id', $user->id)->value('status') !== 'INACTIVE';
    }

    /** 10 consecutive failures lock the account for 15 minutes. */
    private function recordFailure(?User $user, array $limits): void
    {
        if (! $user) {
            return;
        }
        $failed = $user->failed_login_count + 1;
        $user->forceFill([
            'failed_login_count' => $failed,
            'locked_until' => $failed >= $limits['lock_after_failures'] ? now()->addMinutes($limits['lock_minutes']) : $user->locked_until,
        ])->save();
    }

    /** @return array{accessToken: string, expiresIn: int} */
    private function accessToken(User $user): array
    {
        $minutes = (int) config('sanctum.expiration');
        $user->tokens()->where('expires_at', '<', now())->delete();
        $token = $user->createToken('access', ['*'], now()->addMinutes($minutes));

        return ['accessToken' => $token->plainTextToken, 'expiresIn' => $minutes * 60];
    }

    private function issueRefreshToken(int $userId): string
    {
        $token = bin2hex(random_bytes(32));
        DB::table('refresh_tokens')->insert([
            'user_id' => $userId,
            'token_hash' => hash('sha256', $token),
            'expires_at' => now()->addDays((int) config('jubicare.refresh_cookie.days')),
            'revoked_at' => null,
            'created_at' => Dates::nowDb(),
        ]);

        return $token;
    }
}
