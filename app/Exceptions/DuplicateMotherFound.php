<?php

namespace App\Exceptions;

use Illuminate\Support\Collection;

class DuplicateMotherFound extends DomainException
{
    /**
     * @param  Collection<int, array<string, mixed>>  $candidates
     */
    public function __construct(public Collection $candidates)
    {
        parent::__construct(__('mothers.duplicate_found'), 409);
    }
}
