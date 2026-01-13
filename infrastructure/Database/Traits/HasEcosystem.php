<?php

namespace Infrastructure\Database\Traits;

use Infrastructure\Database\Scopes\EcosystemScope;
use Infrastructure\Context\RequestContext;

trait HasEcosystem
{
    protected string $ecosystemKeyName = 'ecosystem_id';

    protected static function bootHasEcosystem()
    {
        static::addGlobalScope(new EcosystemScope);

        // Eloquent event when a model is created.
        static::saving(function ($model) {

            // logger()->debug('HasEcosystem', [
            //     'ecosystem' => RequestContext::ecosystemId(),
            //     'model' => get_class($model),
            // ]);

            // Permite bypass explícito (jobs, seeds, super-admin, etc)
            if (RequestContext::bypassScopes()) {
                return;
            }

            // Si el modelo NO tiene la columna, no hacemos nada
            if (! static::hasEcosystemColumn($model)) {
                return;
            }

            // Forzado absoluto
            $model->setAttribute('ecosystem_id', RequestContext::ecosystemId());
        });
    }

    protected static function hasEcosystemColumn($model): bool
    {
        static $cache = [];

        $table = $model->getTable();
        $connection = $model->getConnectionName() ?? config('database.default');

        $key = "{$connection}.{$table}";

        if (! array_key_exists($key, $cache)) {
            $cache[$key] = \Schema::connection($connection)
                ->hasColumn($table, 'ecosystem_id');
        }

        return $cache[$key];
    }

    public function getEcosystemKeyName(): string
    {
        return $this->ecosystemKeyName;
    }
}
