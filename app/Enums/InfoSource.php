<?php

namespace App\Enums;

enum InfoSource: string
{
    case SelfReported = 'self_reported';
    case CardOrDocument = 'card_or_document';
    case TestResult = 'test_result';
    case Clinician = 'clinician';
}
