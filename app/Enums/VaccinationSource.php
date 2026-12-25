<?php

namespace App\Enums;

enum VaccinationSource: string
{
    case GivenByProject = 'given_by_project';
    case Card = 'card';
    case Register = 'register';
    case MotherRecall = 'mother_recall';
}
