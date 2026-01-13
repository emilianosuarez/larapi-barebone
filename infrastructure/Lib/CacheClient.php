<?php

namespace Infrastructure\Lib;

class CacheClient
{
    public static function get($key)
    {
        try {
            $cacheConnection = self::getConnexion($key);
            $value = $cacheConnection->get($key);
            return is_null($value) ? null : unserialize($value);
        } catch (\Exception $e) {
            return null;
        }
    }

    public static function set($key, $value)
    {
        try {
            $cacheConnection = self::getConnexion($key);
            return $cacheConnection->set($key, serialize($value));
        } catch (\Exception $e) {
            return null;
        }
    }

    public static function del($key)
    {
        try {
            $cacheConnection = self::getConnexion($key);
            $keyHasWildCard = (strpos($key, '*') !== false);
            if ($keyHasWildCard) {
                $key = $cacheConnection->keys(addslashes($key));
            }
            return $cacheConnection->del($key);
        } catch (\TypeError | \Exception $e) {
            return null;
        }
    }

    public static function keys($key)
    {
        try {
            $cacheConnection = self::getConnexion($key);
            return $cacheConnection->keys(addslashes($key));
        } catch (\Exception $e) {
            return [];
        }
    }

    private static function getConnexion($key)
    {
        $isLocalKey = preg_match(config('cache.localKeysPrefixPattern'), $key);
        $connection = $isLocalKey ? null : config('cache.redis_connection');
        return \RedisManager::connection($connection);
    }
}
