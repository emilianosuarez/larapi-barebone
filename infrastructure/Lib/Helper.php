<?php

namespace Infrastructure\Lib;

use Api\Ecosystems\Models\Ecosystem;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Infrastructure\Context\Exceptions\UnknownEcosystemException;
use Infrastructure\Context\RequestContext;

class Helper
{
    private static $currentEcosystem;

    /**
     * TTL is a safety-net expiry only — the real invalidation mechanism is
     * Api\Ecosystems\Listeners\InvalidateEcosystemCache, which forgets the
     * relevant key(s) immediately on create/update/delete. See
     * specs/006-ecosystem-caching/research.md.
     */
    private const ECOSYSTEM_CACHE_TTL_SECONDS = 3600;

    public static function ecosystemCacheKeyById($ecosystemId): string
    {
        return "ecosystem:id:{$ecosystemId}";
    }

    public static function ecosystemCacheKeyByName(string $ecosystemName): string
    {
        return "ecosystem:name:{$ecosystemName}";
    }

    public static function aclEnabled()
    {
        return config('app.acl_enabled');
    }

    private static function getEcosystem($ecosystemId)
    {
        // Cache::remember() never durably caches a null result: if the
        // stored value is null, the next call's is-it-null check fails and
        // the callback re-runs — so an unknown id is never falsely served
        // as "found" from a stale cache entry (see research.md R5).
        $ecosystem = Cache::remember(
            self::ecosystemCacheKeyById($ecosystemId),
            self::ECOSYSTEM_CACHE_TTL_SECONDS,
            fn () => Ecosystem::find($ecosystemId)
        );

        if (! $ecosystem) {
            throw new UnknownEcosystemException();
        }
        return $ecosystem;
    }

    public static function getCurrentEcosystem()
    {
        return self::$currentEcosystem;
    }

    public static function setEcosystemById($ecosystemId, $product = null)
    {
        $ecosystem = self::getEcosystem($ecosystemId);
        self::setEcosystemSettings($ecosystem, $product);
        return $ecosystem;
    }

    public static function setEcosystemSettings($ecosystem = null, $product = null)
    {
        if (! $ecosystem) {
            return;
        }

        RequestContext::setEcosystemId($ecosystem->id);
        self::$currentEcosystem = $ecosystem;
        self::setBranding($ecosystem, $product);
    }

    public static function getEcosystemId()
    {
        return RequestContext::ecosystemId();
    }

    public static function setEcosystemFromUser($user, $product = null)
    {
        if ($user) {
            self::setEcosystemById($user->ecosystem_id, $product);
        }
    }

    public static function setEcosystemFromName($name, $product = null)
    {
        $ecosystemId = self::getEcosystemIdFromName($name);
        return self::setEcosystemById($ecosystemId, $product);
    }

    protected static function setBranding($ecosystem, $product = null)
    {
        $branding = $ecosystem->getBrandingSettings($product);
    }

    public static function getAuthUser()
    {
        if (Auth::hasUser()) {
            return Auth::user();
        }
        return null;
    }

    private static function getEcosystemIdFromName($ecosystemName)
    {
        return Cache::remember(
            self::ecosystemCacheKeyByName($ecosystemName),
            self::ECOSYSTEM_CACHE_TTL_SECONDS,
            fn () => Ecosystem::getByName($ecosystemName)?->id
        );
    }
}
