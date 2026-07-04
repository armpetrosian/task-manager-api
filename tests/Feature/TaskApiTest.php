<?php

namespace Tests\Feature;

use App\Models\Task;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TaskApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_creates_a_task(): void
    {
        $payload = [
            'title' => 'Задача1',
            'description' => 'Задача1 описание',
            'due_date' => '2025-01-20T15:00:00',
            'priority' => 'высокий',
            'category' => 'Работа',
            'status' => 'не выполнена',
        ];

        $response = $this->postJson('/api/tasks', $payload);

        $response->assertCreated()
            ->assertJsonStructure(['id', 'message'])
            ->assertJson(['message' => 'Task created successfully']);

        $this->assertDatabaseHas('tasks', [
            'title' => 'Задача1',
            'category' => 'Работа',
        ]);
    }

    public function test_it_requires_a_title_to_create_a_task(): void
    {
        $response = $this->postJson('/api/tasks', ['description' => 'без названия']);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['title']);
    }

    public function test_it_rejects_a_title_longer_than_255_characters(): void
    {
        $response = $this->postJson('/api/tasks', ['title' => str_repeat('a', 256)]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['title']);
    }

    public function test_it_rejects_an_invalid_priority(): void
    {
        $response = $this->postJson('/api/tasks', ['title' => 'Задача', 'priority' => 'экстра']);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['priority']);
    }

    public function test_it_lists_tasks_with_pagination_structure(): void
    {
        Task::factory()->count(3)->create();

        $response = $this->getJson('/api/tasks');

        $response->assertOk()
            ->assertJsonStructure([
                'data' => [['id', 'title', 'description', 'due_date', 'create_date', 'status', 'priority', 'category']],
                'links' => ['first', 'last', 'prev', 'next'],
                'meta' => ['current_page', 'last_page', 'per_page', 'total'],
            ])
            ->assertJsonCount(3, 'data');
    }

    public function test_it_paginates_results(): void
    {
        Task::factory()->count(5)->create();

        $response = $this->getJson('/api/tasks?per_page=2');

        $response->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.total', 5)
            ->assertJsonPath('meta.per_page', 2);
    }

    public function test_it_searches_tasks_by_title(): void
    {
        Task::factory()->create(['title' => 'Купить молоко']);
        Task::factory()->create(['title' => 'Позвонить клиенту']);

        $response = $this->getJson('/api/tasks?search='.urlencode('молоко'));

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'Купить молоко');
    }

    public function test_it_sorts_tasks_by_due_date(): void
    {
        $later = Task::factory()->create(['due_date' => now()->addDays(5)]);
        $earlier = Task::factory()->create(['due_date' => now()->addDay()]);

        $response = $this->getJson('/api/tasks?sort=due_date&order=asc');

        $response->assertOk();
        $ids = collect($response->json('data'))->pluck('id')->all();

        $this->assertSame([$earlier->id, $later->id], $ids);
    }

    public function test_it_shows_a_single_task(): void
    {
        $task = Task::factory()->create();

        $response = $this->getJson("/api/tasks/{$task->id}");

        $response->assertOk()
            ->assertJsonPath('data.id', $task->id)
            ->assertJsonPath('data.title', $task->title);
    }

    public function test_it_returns_404_for_a_missing_task(): void
    {
        $response = $this->getJson('/api/tasks/999999');

        $response->assertNotFound()
            ->assertJson(['message' => 'Task not found']);
    }

    public function test_it_updates_any_field_of_a_task(): void
    {
        $task = Task::factory()->create(['status' => 'не выполнена', 'priority' => 'высокий']);

        $response = $this->putJson("/api/tasks/{$task->id}", [
            'status' => 'выполнена',
            'priority' => 'низкий',
        ]);

        $response->assertOk()
            ->assertJson(['message' => 'Task updated successfully']);

        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
            'status' => 'выполнена',
            'priority' => 'низкий',
        ]);
    }

    public function test_it_returns_404_when_updating_a_missing_task(): void
    {
        $response = $this->putJson('/api/tasks/999999', ['title' => 'x']);

        $response->assertNotFound();
    }

    public function test_it_deletes_a_task(): void
    {
        $task = Task::factory()->create();

        $response = $this->deleteJson("/api/tasks/{$task->id}");

        $response->assertOk()
            ->assertJson(['message' => 'Task deleted successfully']);

        $this->assertDatabaseMissing('tasks', ['id' => $task->id]);
        $this->getJson("/api/tasks/{$task->id}")->assertNotFound();
    }

    public function test_it_returns_404_when_deleting_a_missing_task(): void
    {
        $response = $this->deleteJson('/api/tasks/999999');

        $response->assertNotFound();
    }
}
