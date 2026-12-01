<?php

namespace App\Enums;

enum OdpPortStatus: string
{
    case Available = 'available';
    case Occupied = 'occupied';
    case Reserved = 'reserved';
    case Damaged = 'damaged';
}
