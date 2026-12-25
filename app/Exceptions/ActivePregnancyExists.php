<?php

namespace App\Exceptions;

class ActivePregnancyExists extends DomainException
{
    public function __construct()
    {
        parent::__construct(__('mothers.active_pregnancy_exists'), 409);
    }
}
