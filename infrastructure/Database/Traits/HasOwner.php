<?php

namespace Infrastructure\Database\Traits;

use Infrastructure\Database\Scopes\OwnerScope;
use Infrastructure\Context\RequestContext;

trait HasOwner
{
    protected string $ownerKeyName = 'user_id';

    protected static function bootHasOwner()
    {
        static::addGlobalScope(new OwnerScope);

        static::saving(function ($model) {
            if (RequestContext::bypassScopes()) {
                return;
            }

            if ($model->hasAttribute('user_id') && empty($model->user_id)) {
                $model->user_id = RequestContext::userId();
            }
        });
    }

    public function getOwnerKeyName(): string
    {
        return $this->ownerKeyName;
    }
}
