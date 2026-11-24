<?php

namespace App\Support\Enums;

enum ActiveStatus: string
{
    case Active = 'active';
    case Inactive = 'inactive';
}