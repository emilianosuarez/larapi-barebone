<?php

namespace Infrastructure\Database\Scopes;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;
use Infrastructure\Context\RequestContext;

class OwnerScope implements Scope
{
    public function apply(Builder $builder, Model $model)
    {
        $table = $model->getTable();
        // Si el modelo no tiene ecosystem_id, no hacemos nada
        if (! $this->hasUserColumn($table)) {
            return;
        }

        if (! RequestContext::hasUser()) {
            logger()->debug('OwnerScope', [
                'ecosystem' => RequestContext::ecosystemId(),
                'hasUser' => false,
            ]);
            return;
        }

        if (RequestContext::isSuperAdmin()) {
            logger()->debug('OwnerScope', [
                'ecosystem' => RequestContext::ecosystemId(),
                'isSuperAdmin' => true,
            ]);
            return;
        }

        $builder->where(
            $model->getTable() . '.user_id',
            RequestContext::userId()
        );
    }

    public function hasUserColumn($table): bool
    {
        static $cache = [];

        if (! array_key_exists($table, $cache)) {
            $cache[$table] = \Schema::hasColumn($table, 'user_id');
        }

        return $cache[$table];
    }
}
