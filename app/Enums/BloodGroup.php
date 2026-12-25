<?php

namespace App\Enums;

enum BloodGroup: string
{
    case APos = 'a_pos';
    case ANeg = 'a_neg';
    case BPos = 'b_pos';
    case BNeg = 'b_neg';
    case AbPos = 'ab_pos';
    case AbNeg = 'ab_neg';
    case OPos = 'o_pos';
    case ONeg = 'o_neg';
    case Unknown = 'unknown';
}
