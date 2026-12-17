<?php

namespace Tests\Feature;

use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TaskCrudAndSanctumTest extends TestCase
{
    use RefreshDatabase;

    public function test_unauthenticated_user_cannot_access_crud_routes(): void
    {
        $this->get('/')->assertRedirect('/login');
        $this->post('/tasks', ['name' => 'Tes', 'description' => 'Desc'])->assertRedirect('/login');
        $this->get('/tasks/1/edit')->assertRedirect('/login');
        $this->put('/tasks/1', ['name' => 'Tes', 'description' => 'Desc', 'status' => 'completed'])->assertRedirect('/login');
        $this->delete('/tasks/1')->assertRedirect('/login');

        // API request without Bearer token returns 401 Unauthorized
        $this->getJson('/api/tasks')->assertUnauthorized();
    }

    public function test_user_can_register_login_and_perform_full_task_crud(): void
    {
        // Register
        $registerResponse = $this->post('/register', [
            'name' => 'Budi Santoso',
            'email' => 'budi@example.com',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ]);
        $registerResponse->assertRedirect('/');
        $this->assertAuthenticated();
        $this->assertDatabaseHas('personal_access_tokens', ['name' => 'sanctum-token']);

        // Empty list state
        $this->get('/')
            ->assertOk()
            ->assertSee('To Do List')
            ->assertSee('Belum ada tugas.');

        // Validation check
        $this->post('/tasks', ['name' => '', 'description' => ''])
            ->assertSessionHasErrors(['name', 'description']);

        // Create task
        $this->post('/tasks', [
            'name' => 'Kerjakan TP',
            'description' => 'Buat fitur CRUD.',
        ])
            ->assertRedirect('/')
            ->assertSessionHas('success', 'Tugas berhasil ditambahkan.');

        $task = Task::first();
        $this->assertNotNull($task);
        $this->assertEquals('pending', $task->status);

        // Read task on index & edit page
        $this->get('/')
            ->assertOk()
            ->assertSee('Kerjakan TP')
            ->assertSee('Buat fitur CRUD.')
            ->assertSee('pending');

        $this->get("/tasks/{$task->id}/edit")
            ->assertOk()
            ->assertSee('Edit Tugas')
            ->assertSee('Kerjakan TP');

        // Update task
        $this->put("/tasks/{$task->id}", [
            'name' => 'Kerjakan TP Modul 13',
            'description' => 'Buat fitur CRUD dan Sanctum.',
            'status' => 'completed',
        ])
            ->assertRedirect('/')
            ->assertSessionHas('success', 'Tugas berhasil diperbarui.');

        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
            'name' => 'Kerjakan TP Modul 13',
            'status' => 'completed',
        ]);

        // Delete task
        $this->delete("/tasks/{$task->id}")
            ->assertRedirect('/')
            ->assertSessionHas('success', 'Tugas berhasil dihapus.');

        $this->assertDatabaseMissing('tasks', ['id' => $task->id]);

        // Logout revokes tokens and blocks subsequent access
        $this->post('/logout')->assertRedirect('/login');
        $this->assertGuest('web');
        $this->assertDatabaseCount('personal_access_tokens', 0);
        $this->get('/')->assertRedirect('/login');
    }

    public function test_sanctum_bearer_token_api_crud(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $create = $this->postJson('/api/tasks', [
            'name' => 'API Task',
            'description' => 'Tested via Sanctum API',
        ]);
        $create->assertCreated()
            ->assertJsonPath('message', 'Tugas berhasil ditambahkan.');

        $taskId = $create->json('data.id');

        $this->putJson("/api/tasks/{$taskId}", [
            'name' => 'API Task Updated',
            'description' => 'Updated via Sanctum API',
            'status' => 'completed',
        ])->assertOk()
            ->assertJsonPath('data.status', 'completed');

        $this->deleteJson("/api/tasks/{$taskId}")
            ->assertOk()
            ->assertJsonPath('message', 'Tugas berhasil dihapus.');
    }
}
