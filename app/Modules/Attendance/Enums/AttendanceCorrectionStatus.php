<?php

namespace App\Modules\Attendance\Enums;

enum AttendanceCorrectionStatus: string
{
    case Pending = 'pending';

    case Approved = 'approved';

    case Rejected = 'rejected';
}