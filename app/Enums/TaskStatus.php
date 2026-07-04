<?php

namespace App\Enums;

enum TaskStatus: string
{
    case NOT_DONE = 'не выполнена';
    case DONE = 'выполнена';
}
