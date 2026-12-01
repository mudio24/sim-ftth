<?php

namespace App\Enums;

enum ConnectionHistoryAction: string
{
    case Installed = 'installed';
    case Moved = 'moved';
    case StatusChanged = 'status_changed';
    case Disconnected = 'disconnected';
    case Reactivated = 'reactivated';
}
