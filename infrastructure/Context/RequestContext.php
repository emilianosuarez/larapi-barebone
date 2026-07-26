<?php

namespace Infrastructure\Context;
use Illuminate\Http\Request;
use Infrastructure\Context\Exceptions\InvalidEcosystemIdentifierException;
use Infrastructure\Context\Exceptions\MissingEcosystemIdentifierException;
use Infrastructure\Lib\Helper;

class RequestContext
{
    protected static ?int $ecosystemId = null;
    protected static ?int $userId = null;
    protected static array $roles = [];

    /* =========================
     |  Ecosystem
     ========================= */

    /**
     * Set Ecosystem from an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return void
     */
    public static function setEcosystemFromRequest(Request $request): void
    {
        $appNameRequestHeader = config('app.app_name_request_header');

        $ecosystemId = $request->header("x-{$appNameRequestHeader}-ecosystem-id", null);
        $ecosystemName = $request->header("x-{$appNameRequestHeader}-ecosystem-name", null);
        if (!$ecosystemName) {
            $ecosystemName = $request->input("x-{$appNameRequestHeader}-ecosystem-name", null);
        }
        $product = $request->input("x-{$appNameRequestHeader}-product", null);

        if ($ecosystemId) {
            // Validated here, not inside Helper::setEcosystemById(), because
            // that method is also called internally via setEcosystemFromName()
            // with an already-resolved (or null) id — never raw client text —
            // so validating there would misclassify an unknown ecosystem name
            // as a malformed id. See specs/002-ecosystem-resolution-validation/research.md R2.
            if (! preg_match('/^\d+$/', (string) $ecosystemId)) {
                throw new InvalidEcosystemIdentifierException();
            }
            $ecosystem = Helper::setEcosystemById($ecosystemId, $product);
        } elseif ($ecosystemName) {
            $ecosystem = Helper::setEcosystemFromName($ecosystemName, $product);
        } else {
            // No ecosystem-identifying header at all. Every route in this
            // application requires ecosystem resolution (Constitution Principle
            // II) — silently proceeding here would let ecosystem-scoped queries
            // (EcosystemScope) run unfiltered across every tenant.
            throw new MissingEcosystemIdentifierException();
        }

        // Helper::setEcosystemById()/setEcosystemFromName() already throw
        // UnknownEcosystemException when the identifier doesn't match any
        // Ecosystem, so $ecosystem is always resolved here.
        self::setEcosystemId($ecosystem->id);
    }

    public static function setEcosystemId(int $ecosystemId): void
    {
        self::$ecosystemId = $ecosystemId;
    }

    public static function ecosystemId(): ?int
    {
        return self::$ecosystemId;
    }

    public static function hasEcosystem(): bool
    {
        return ! is_null(self::$ecosystemId);
    }

    /* =========================
     |  User
     ========================= */

    public static function setUserId(int $userId): void
    {
        self::$userId = $userId;
    }

    public static function userId(): ?int
    {
        return self::$userId;
    }

    public static function hasUser(): bool
    {
        return ! is_null(self::$userId);
    }

    /* =========================
     |  Roles
     ========================= */

    public static function setRoles(array $roles): void
    {
        self::$roles = $roles;
    }

    public static function roles(): array
    {
        return self::$roles;
    }

    public static function hasRole(string $role): bool
    {
        return in_array($role, self::$roles, true);
    }

    public static function isSuperAdmin(): bool
    {
        return self::hasRole('super-admin');
    }

    /* =========================
     |  Reset (tests / jobs)
     ========================= */

    public static function clear(): void
    {
        self::$ecosystemId = null;
        self::$userId = null;
        self::$roles = [];
    }

    public static function bypassScopes()
    {
        // TODO: definir que roles permiten el bypass
        return false;
    }
}
