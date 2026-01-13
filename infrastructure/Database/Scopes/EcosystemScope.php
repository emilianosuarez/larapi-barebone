<?php

namespace Infrastructure\Database\Scopes;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;
use Infrastructure\Context\RequestContext;

class EcosystemScope implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        $table = $model->getTable();
        // Si el modelo no tiene ecosystem_id, no hacemos nada
        if (! $this->hasEcosystemColumn($table)) {
            return;
        }

        // logger()->debug('EcosystemScope', [
        //     'ecosystem' => RequestContext::ecosystemId(),
        // ]);

        // Si no hay ecosystem en contexto (ej: CLI, tests)
        if (! RequestContext::hasEcosystem()) {
            return;
        }

        // if (RequestContext::isSuperAdmin()) {
        //     return;
        // }

        // Si el modelo explícitamente deshabilita el scope
        if (method_exists($model, 'disableEcosystemScope') && $model->disableEcosystemScope()) {
            return;
        }

        $builder->where(
            $model->getTable() . '.ecosystem_id',
            RequestContext::ecosystemId()
        );
    }

    public function hasEcosystemColumn($table): bool
    {
        static $cache = [];

        if (! array_key_exists($table, $cache)) {
            $cache[$table] = \Schema::hasColumn($table, 'ecosystem_id');
        }

        return $cache[$table];
    }
}
