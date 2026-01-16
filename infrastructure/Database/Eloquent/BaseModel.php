<?php

namespace Infrastructure\Database\Eloquent;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

abstract class BaseModel extends Model
{
    protected static function booted()
    {
        static::addGlobalScope('ecosystem', function (Builder $builder) {
            if (app()->bound('ecosystem_id')) {
                $builder->where('ecosystem_id', app('ecosystem_id'));
            }
        });

        static::addGlobalScope('owner', function (Builder $builder) {
            if (app()->bound('owner_id')) {
                $builder->where('user_id', app('owner_id'));
            }
        });
    }
}
