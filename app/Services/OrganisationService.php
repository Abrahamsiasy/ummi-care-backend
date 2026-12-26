<?php

namespace App\Services;

use App\Exceptions\DomainException;
use App\Models\Organisation;

class OrganisationService
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): Organisation
    {
        return Organisation::query()->create($data);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Organisation $organisation, array $data): Organisation
    {
        $organisation->update($data);

        return $organisation->refresh();
    }

    public function delete(Organisation $organisation): void
    {
        if ($organisation->facilities()->exists()) {
            throw new DomainException(__('settings.organisation_in_use'));
        }

        $organisation->delete();
    }
}
