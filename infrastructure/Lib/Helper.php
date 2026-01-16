<?php

namespace Infrastructure\Lib;

use Api\Ecosystems\Models\Ecosystem;
use Illuminate\Support\Facades\Auth;
use Infrastructure\Context\RequestContext;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class Helper
{
    private static $currentEcosystem;

    public static function aclEnabled()
    {
        return config('app.acl_enabled');
    }

    private static function getEcosystem($ecosystemId)
    {
        $ecosystem = Ecosystem::find($ecosystemId);
        if (! $ecosystem) {
            throw new NotFoundHttpException(__("Ecosystem not found"));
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
        return config('app.ecosystems.current');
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

    public static function getEcosystemIdFromName($client = null)
    {
        if (! $client) {
            return self::getDefaultEcosystemId();
        }

        $ecosystem = Ecosystem::getByName($client);

        return $ecosystem ? $ecosystem->id : null;
    }

    public static function getDefaultEcosystemId()
    {
        return Ecosystem::getDefault();
    }
}