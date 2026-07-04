<?php

namespace App\Http\Controllers;

use OpenApi\Attributes as OA;

#[OA\Info(
    version: '1.0.0',
    title: 'Task Manager API',
    description: 'REST API для управления списком задач (тестовое задание).'
)]
#[OA\Server(url: '/', description: 'Current server')]
#[OA\Tag(name: 'Tasks', description: 'Операции с задачами')]
abstract class Controller
{
    //
}
