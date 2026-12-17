<?php

namespace App\Enums;

enum AlertChannelType: string
{
    case Email = 'email';
    case Telegram = 'telegram';
}
