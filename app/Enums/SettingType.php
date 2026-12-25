<?php

namespace App\Enums;

enum SettingType: string
{
    case Int = 'int';
    case String = 'string';
    case Bool = 'bool';
    case Time = 'time';
    case List = 'list';
    case Json = 'json';
}
