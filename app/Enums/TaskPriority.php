<?php

namespace App\Enums;

enum TaskPriority: string
{
    case LOW = 'низкий';
    case MEDIUM = 'средний';
    case HIGH = 'высокий';
}
