<?php

namespace App\Enum;
enum InteractionType: string
{
    case LIKE = 'like';
    case PASS = 'pass';
    case BLOCK = 'block';
}
