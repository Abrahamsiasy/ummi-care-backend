<?php

namespace App\Enums;

enum SyncMutationStatus: string
{
    case Applied = 'applied';
    case Rejected = 'rejected';
    case MissingParent = 'missing_parent';
    case DuplicateSuspected = 'duplicate_suspected';
    case Conflict = 'conflict';
}
