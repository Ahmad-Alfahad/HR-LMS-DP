<?php

namespace App\Modules\Attendance\Enums;

enum AttendanceDayStatus: string
{
    case Present = 'present';

    case Late = 'late';

    case EarlyLeave = 'early_leave';

    case LateAndEarlyLeave = 'late_and_early_leave';

    case Absent = 'absent';

    case Holiday = 'holiday';

    case DayOff = 'day_off';

    case Incomplete = 'incomplete';
}