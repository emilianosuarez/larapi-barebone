<?php

namespace Api\Users\Repositories;

use Api\Users\Models\User;
use Api\Roles\Models\Role;
use Illuminate\Support\Facades\DB;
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

    public function setRoles(User $user, array $addRoles, array $removeRoles = [])
    {
        DB::beginTransaction();
        try {
            foreach ($removeRoles as $roleId) {
                $role = Role::find($roleId);
                $user->removeRole($role);
            }

            foreach ($addRoles as $roleId) {
                $role = Role::find($roleId);
                $user->assignRole($role);
            }
        } catch (Exception $e) {
            DB::rollBack();
            throw $e;
        }
        DB::commit();
    }
}
