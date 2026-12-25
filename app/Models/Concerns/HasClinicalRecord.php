<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\SoftDeletes;

trait HasClinicalRecord
{
    use Auditable, HasUuid, HasVersion, SoftDeletes, TracksAuthor;
}
