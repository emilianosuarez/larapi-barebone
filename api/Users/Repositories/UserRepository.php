<?php

namespace Api\Users\Repositories;

use Infrastructure\Auth\User;
use Infrastructure\Database\Eloquent\BaseRepository;

class UserRepository extends BaseRepository
{
    protected function getModel()
    {
        return new User();
    }

    public function create(array $data): User
    {
        $data['password'] = password_hash($data['password'], PASSWORD_BCRYPT);
        return parent::create($data);
    }

    public function getByEmail(string $email): ?User
    {
        return $this->getModel()->where('email', $email)->first();
    }
}
