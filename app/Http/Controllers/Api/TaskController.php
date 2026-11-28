<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\IndexTaskRequest;
use App\Http\Requests\StoreTaskRequest;
use App\Http\Requests\UpdateTaskRequest;
use App\Http\Resources\TaskResource;
use App\Models\Task;
use Illuminate\Http\JsonResponse;
use OpenApi\Attributes as OA;

class TaskController extends Controller
{
    private const DEFAULT_PER_PAGE = 15;

    #[OA\Get(
        path: '/api/tasks',
        summary: 'Получить список задач',
        description: 'Возвращает постраничный список задач с возможностью поиска по названию и сортировки.',
        tags: ['Tasks'],
        parameters: [
            new OA\Parameter(name: 'search', in: 'query', description: 'Поиск по названию задачи', schema: new OA\Schema(type: 'string')),
            new OA\Parameter(name: 'sort', in: 'query', description: 'Поле сортировки', schema: new OA\Schema(type: 'string', enum: ['due_date', 'created_at'])),
            new OA\Parameter(name: 'order', in: 'query', description: 'Направление сортировки', schema: new OA\Schema(type: 'string', enum: ['asc', 'desc'], default: 'asc')),
            new OA\Parameter(name: 'page', in: 'query', description: 'Номер страницы', schema: new OA\Schema(type: 'integer', default: 1)),
            new OA\Parameter(name: 'per_page', in: 'query', description: 'Количество задач на странице (1-100)', schema: new OA\Schema(type: 'integer', default: 15)),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Список задач',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'data', type: 'array', items: new OA\Items(ref: '#/components/schemas/Task')),
                        new OA\Property(property: 'links', type: 'object'),
                        new OA\Property(property: 'meta', type: 'object'),
                    ]
                )
            ),
            new OA\Response(response: 422, description: 'Некорректные параметры запроса', content: new OA\JsonContent(ref: '#/components/schemas/ValidationError')),
        ]
    )]
    public function index(IndexTaskRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $query = Task::query();

        if (filled($validated['search'] ?? null)) {
            $escaped = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $validated['search']);
            $query->whereRaw("title LIKE ? ESCAPE '!'", ['%'.$escaped.'%']);
        }

        if (isset($validated['sort'])) {
            $direction = $validated['order'] ?? 'asc';
            $query->orderBy($validated['sort'], $direction)->orderBy('id', $direction);
        } else {
            $query->latest()->orderByDesc('id');
        }

        $perPage = (int) ($validated['per_page'] ?? self::DEFAULT_PER_PAGE);

        $tasks = $query->paginate($perPage)->appends($request->query());

        return TaskResource::collection($tasks)->response();
    }

    #[OA\Post(
        path: '/api/tasks',
        summary: 'Создать задачу',
        tags: ['Tasks'],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(ref: '#/components/schemas/TaskInput')
        ),
        responses: [
            new OA\Response(
                response: 201,
                description: 'Задача создана',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'id', type: 'integer', example: 1),
                        new OA\Property(property: 'message', type: 'string', example: 'Task created successfully'),
                    ]
                )
            ),
            new OA\Response(response: 422, description: 'Ошибка валидации', content: new OA\JsonContent(ref: '#/components/schemas/ValidationError')),
        ]
    )]
    public function store(StoreTaskRequest $request): JsonResponse
    {
        $task = Task::create($request->validated());

        return response()->json([
            'id' => $task->id,
            'message' => 'Task created successfully',
        ], 201);
    }

    #[OA\Get(
        path: '/api/tasks/{id}',
        summary: 'Получить задачу по ID',
        tags: ['Tasks'],
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Задача найдена',
                content: new OA\JsonContent(
                    properties: [new OA\Property(property: 'data', ref: '#/components/schemas/Task')]
                )
            ),
            new OA\Response(response: 404, description: 'Задача не найдена'),
        ]
    )]
    public function show(Task $task): JsonResponse
    {
        return (new TaskResource($task))->response();
    }

    #[OA\Put(
        path: '/api/tasks/{id}',
        summary: 'Обновить задачу',
        description: 'Позволяет обновить любое из полей задачи.',
        tags: ['Tasks'],
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(ref: '#/components/schemas/TaskInput')
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: 'Задача обновлена',
                content: new OA\JsonContent(
                    properties: [new OA\Property(property: 'message', type: 'string', example: 'Task updated successfully')]
                )
            ),
            new OA\Response(response: 404, description: 'Задача не найдена'),
            new OA\Response(response: 422, description: 'Ошибка валидации', content: new OA\JsonContent(ref: '#/components/schemas/ValidationError')),
        ]
    )]
    public function update(UpdateTaskRequest $request, Task $task): JsonResponse
    {
        $task->update($request->validated());

        return response()->json([
            'message' => 'Task updated successfully',
        ]);
    }

    #[OA\Delete(
        path: '/api/tasks/{id}',
        summary: 'Удалить задачу',
        tags: ['Tasks'],
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Задача удалена',
                content: new OA\JsonContent(
                    properties: [new OA\Property(property: 'message', type: 'string', example: 'Task deleted successfully')]
                )
            ),
            new OA\Response(response: 404, description: 'Задача не найдена'),
        ]
    )]
    public function destroy(Task $task): JsonResponse
    {
        $task->delete();

        return response()->json([
            'message' => 'Task deleted successfully',
        ]);
    }
}
