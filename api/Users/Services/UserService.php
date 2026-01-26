<?php

namespace Api\Users\Services;

use Exception;
use Illuminate\Auth\AuthManager;
use Illuminate\Database\DatabaseManager;
use Illuminate\Events\Dispatcher;
use Illuminate\Database\Eloquent\Collection;
use Api\Users\Exceptions\UserNotFoundException;
use Api\Users\Exceptions\UserAlreadyRegistered;
use Api\Users\Exceptions\InvalidRoleException;
use Api\Users\Events\UserWasCreated;
use Api\Users\Events\UserWasDeleted;
use Api\Users\Events\UserWasUpdated;
use Api\Users\Repositories\UserRepository;
use Api\Roles\Repositories\RoleRepository;
use Infrastructure\Http\Service;

class UserService extends Service
{
    private $auth;
    private $database;
    private $dispatcher;
    private $userRepository;
    private $roleRepository;

    public function __construct(
        AuthManager $auth,
        DatabaseManager $database,
        Dispatcher $dispatcher,
        UserRepository $userRepository,
        RoleRepository $roleRepository,
    ) {
        $this->auth = $auth;
        $this->database = $database;
        $this->dispatcher = $dispatcher;
        $this->userRepository = $userRepository;
        $this->roleRepository = $roleRepository;
    }

    public function getAll($options = [])
    {
        return $this->userRepository->get($options);
    }

    public function getById($userId, array $options = [])
    {
        $user = $this->getRequestedUser($userId);

        return $user;
    }

    public function create($data)
    {
        $this->checkEmailTaken($data['email']);
        $user = $this->userRepository->create($data);

        $this->dispatcher->dispatch(new UserWasCreated($user));

        return $user;
    }

    private function checkEmailTaken($email)
    {
        $user = $this->userRepository->getByEmail($email);
        if ($user) {
            throw new UserAlreadyRegistered();
        }
    }

    public function update($userId, array $data)
    {
        $user = $this->getRequestedUser($userId);

        $this->userRepository->update($user, $data);

        $this->dispatcher->dispatch(new UserWasUpdated($user));

        return $user;
    }

    public function delete($userId)
    {
        $user = $this->getRequestedUser($userId);

        $this->userRepository->delete($userId);

        $this->dispatcher->dispatch(new UserWasDeleted($user));
    }

    private function getRequestedUser($userId)
    {
        $user = $this->userRepository->getById($userId);

        if (!$user) {
            throw new UserNotFoundException();
        }

        return $user;
    }

    public function addRoles($userId, array $roleIds)
    {
        $user = $this->getRequestedUser($userId);

        $currentRoles = $user->roles->pluck('id')->toArray();
        $roles = $this->checkValidityOfRoles($roleIds);
        $this->userRepository->setRoles($user, $roleIds);

        $roles->filter(function ($role) use ($currentRoles) {
                return !in_array($role->id, $currentRoles);
        })->each(function ($role) use ($user) {
            $user->roles->add($role);
        });

        return $user;
    }

    public function setRoles($userId, array $roleIds)
    {
        $user = $this->getRequestedUser($userId);

        $currentRoles = $user->roles->pluck('id')->toArray();
        $roles = $this->checkValidityOfRoles($roleIds);
        $remove = array_diff($currentRoles, $roleIds);
        $add = array_diff($roleIds, $currentRoles);
        $this->userRepository->setRoles($user, $add, $remove);
        $user->setRelation('roles', new Collection($roles));

        return $user;
    }

    public function removeRoles($userId, array $roleIds)
    {
        $user = $this->getRequestedUser($userId);

        $roles = $this->checkValidityOfRoles($roleIds);

        $this->userRepository->setRoles($user, [], $roleIds);
        $updatedRoleCollection = $user->roles->filter(function ($role) use ($roleIds) {
            return !in_array($role->id, $roleIds);
        });

        $user->setRelation('roles', $updatedRoleCollection);

        return $user;
    }

    private function checkValidityOfRoles(array $roleIds = [])
    {
        $roles = $this->roleRepository->getWhereIn('id', $roleIds);

        if (count($roleIds) !== $roles->count()) {
            $missing = array_diff($roleIds, $roles->pluck('id')->toArray());
            throw new InvalidRoleException($missing[0]);
        }

        return $roles;
    }
}
