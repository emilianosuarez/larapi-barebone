<?php

namespace Infrastructure\Http;

abstract class Service
{
    public function getAuthUser()
    {
        return $this->auth->user();
    }

    protected function setAppliedById($data)
    {
        try {
            $authUser = $this->getAuthUser();
            $data['applied_by_id'] = $authUser ? $authUser->id : null;
            return $data;
        } catch (\Exception $e) {
            return $data;
        }
    }
}
