<?php

namespace Infrastructure\Lib;

use Illuminate\Support\Facades\Log as LogFacade;

class Log extends LogFacade
{
    public static function emergency($message)
    {
        try {
            parent::emergency($message, self::getContext());
        } catch (\Exception $e) {
            self::handleException($e);
        }
    }

    public static function alert($message)
    {
        try {
            parent::alert($message, self::getContext());
        } catch (\Exception $e) {
            self::handleException($e);
        }
    }

    public static function critical($message)
    {
        try {
            parent::critical($message, self::getContext());
        } catch (\Exception $e) {
            self::handleException($e);
        }
    }

    public static function error($message)
    {
        try {
            parent::error($message, self::getContext());
        } catch (\Exception $e) {
            self::handleException($e);
        }
    }

    public static function warning($message)
    {
        try {
            parent::warning($message, self::getContext());
        } catch (\Exception $e) {
            self::handleException($e);
        }
    }

    public static function notice($message)
    {
        try {
            parent::notice($message, self::getContext());
        } catch (\Exception $e) {
            self::handleException($e);
        }
    }

    public static function info($message)
    {
        try {
            parent::info($message, self::getContext());
        } catch (\Exception $e) {
            self::handleException($e);
        }
    }

    public static function debug($message)
    {
        try {
            parent::debug($message, self::getContext());
        } catch (\Exception $e) {
            self::handleException($e);
        }
    }

    public static function audit($record)
    {
        try {
            parent::channel('audit')->info($record, self::getContext());
        } catch (\Exception $e) {
            self::handleException($e);
        }
    }

    private static function getRequestId()
    {
        try {
            $remoteAddr = isset($_SERVER["REMOTE_ADDR"]) ? $_SERVER["REMOTE_ADDR"] : "";
            $remotePort = isset($_SERVER["REMOTE_PORT"]) ? $_SERVER["REMOTE_PORT"] : "";
            $requestTime = $_SERVER["REQUEST_TIME"];

            return sprintf("%08x", abs(crc32("{$remoteAddr}{$requestTime}{$remotePort}")));
        } catch (\Exception $e) {
            return "";
        }
    }

    private static function handleException(\Exception $e)
    {
        try {
 
        } catch (\Exception $e) {
            // Nothing to do
        }
    }

    public static function getExceptionMessageFormatted(\Error | \Exception $exception)
    {
        return json_encode([
            'message' => $exception->getMessage(),
            'code' => $exception->getCode(),
            'file' => $exception->getFile(),
            'line' => $exception->getLine(),
        ]);
    }

    public static function getContext()
    {
        return [
            'request_id' => self::getRequestId(),
        ];
    }
}
