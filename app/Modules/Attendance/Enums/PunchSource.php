<?php

namespace App\Modules\Attendance\Enums;

enum PunchSource: string
{
    case Manual = 'manual';
    case Excel = 'excel';
    case Biometric = 'biometric';
}