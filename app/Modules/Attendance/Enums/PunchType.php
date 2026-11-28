<?php

namespace App\Modules\Attendance\Enums;

enum PunchType: string
{
    case In = 'in';
    case Out = 'out';
}