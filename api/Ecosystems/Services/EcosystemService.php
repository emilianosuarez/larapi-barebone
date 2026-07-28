<?php

namespace Api\Ecosystems\Services;

use Api\Ecosystems\Events\EcosystemWasCreated;
use Api\Ecosystems\Events\EcosystemWasDeleted;
use Api\Ecosystems\Events\EcosystemWasUpdated;
use Api\Ecosystems\Exceptions\EcosystemNotFoundException;
use Api\Ecosystems\Exceptions\EcosystemExistsException;
use Api\Ecosystems\Repositories\EcosystemRepository;
use Illuminate\Auth\AuthManager;
use Illuminate\Database\DatabaseManager;
use Illuminate\Events\Dispatcher;
use Infrastructure\Http\Service;

class EcosystemService extends Service
{
    private $auth;
    private $database;
    private $dispatcher;
    private $ecosystemRepository;

    public function __construct(
        AuthManager $auth,
        DatabaseManager $database,
        Dispatcher $dispatcher,
        EcosystemRepository $ecosystemRepository
    ) {
        $this->auth = $auth;
        $this->database = $database;
        $this->dispatcher = $dispatcher;
        $this->ecosystemRepository = $ecosystemRepository;
    }

    public function getAll($options = [])
    {
        return $this->ecosystemRepository->get($options);
    }

    public function getById($ecosystemId, array $options = [])
    {
        $ecosystem = $this->getRequestedEcosystem($ecosystemId);

        return $ecosystem;
    }

    private function checkIfExists($name)
    {
        $ecosystem = $this->ecosystemRepository->getByName($name);
        if ($ecosystem) {
            throw new EcosystemExistsException();
        }
    }

    public function create($data)
    {
        $this->checkIfExists($data['name']);
        $ecosystem = $this->ecosystemRepository->create($data);

        $this->dispatcher->dispatch(new EcosystemWasCreated($ecosystem));

        return $ecosystem;
    }

    public function update($ecosystemId, array $data)
    {
        $ecosystem = $this->getRequestedEcosystem($ecosystemId);
        $previousName = $ecosystem->name;

        $this->ecosystemRepository->update($ecosystem, $data);

        $this->dispatcher->dispatch(new EcosystemWasUpdated($ecosystem, $previousName));

        return $ecosystem;
    }

    public function delete($ecosystemId)
    {
        $ecosystem = $this->getRequestedEcosystem($ecosystemId);

        $this->ecosystemRepository->delete($ecosystemId);

        $this->dispatcher->dispatch(new EcosystemWasDeleted($ecosystem));
    }

    private function getRequestedEcosystem($ecosystemId)
    {
        $ecosystem = $this->ecosystemRepository->getById($ecosystemId);

        if (is_null($ecosystem)) {
            throw new EcosystemNotFoundException();
        }

        return $ecosystem;
    }
}
