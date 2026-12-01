<?php

namespace App\Enums;

enum CapacityStatus: string
{
    case Available = 'available';
    case NearFull = 'near_full';
    case Full = 'full';
    case Overcapacity = 'overcapacity';
}
