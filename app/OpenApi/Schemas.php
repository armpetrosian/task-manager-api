<?php

namespace App\OpenApi;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'Task',
    type: 'object',
    properties: [
        new OA\Property(property: 'id', type: 'integer', example: 1),
        new OA\Property(property: 'title', type: 'string', example: 'Задача1'),
        new OA\Property(property: 'description', type: 'string', nullable: true, example: 'Задача1 описание'),
        new OA\Property(property: 'due_date', type: 'string', format: 'date-time', nullable: true, example: '2025-01-20T15:00:00'),
        new OA\Property(property: 'create_date', type: 'string', format: 'date-time', example: '2025-01-20T15:00:00'),
        new OA\Property(property: 'status', type: 'string', enum: ['не выполнена', 'выполнена'], example: 'не выполнена'),
        new OA\Property(property: 'priority', type: 'string', enum: ['низкий', 'средний', 'высокий'], nullable: true, example: 'высокий'),
        new OA\Property(property: 'category', type: 'string', nullable: true, example: 'Работа'),
    ]
)]
#[OA\Schema(
    schema: 'TaskInput',
    type: 'object',
    required: ['title'],
    properties: [
        new OA\Property(property: 'title', type: 'string', maxLength: 255, example: 'Задача1'),
        new OA\Property(property: 'description', type: 'string', nullable: true, example: 'Задача1 описание'),
        new OA\Property(property: 'due_date', type: 'string', format: 'date-time', nullable: true, example: '2025-01-20T15:00:00'),
        new OA\Property(property: 'status', type: 'string', enum: ['не выполнена', 'выполнена'], nullable: true, example: 'не выполнена'),
        new OA\Property(property: 'priority', type: 'string', enum: ['низкий', 'средний', 'высокий'], nullable: true, example: 'высокий'),
        new OA\Property(property: 'category', type: 'string', nullable: true, example: 'Работа'),
    ]
)]
#[OA\Schema(
    schema: 'ValidationError',
    type: 'object',
    properties: [
        new OA\Property(property: 'message', type: 'string', example: 'The title field is required.'),
        new OA\Property(
            property: 'errors',
            type: 'object',
            example: ['title' => ['The title field is required.']]
        ),
    ]
)]
class Schemas
{
    //
}
