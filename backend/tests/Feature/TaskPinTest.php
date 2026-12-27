<?php

namespace Tests\Feature;

use App\Models\TaskPin;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TaskPinTest extends TestCase
{
    use RefreshDatabase;

    private function bearer(User $user): array
    {
        return ['Authorization' => 'Bearer '.$user->createToken('test')->plainTextToken];
    }

    public function test_pin_ke_4_ditolak_422(): void
    {
        $user = User::factory()->create();
        foreach (range(1, 3) as $i) {
            $task = $user->tasks()->create(['title' => "Tugas $i"]);
            TaskPin::create(['user_id' => $user->id, 'task_id' => $task->id]);
        }
        $keempat = $user->tasks()->create(['title' => 'Tugas 4']);

        $this->postJson("/api/tasks/{$keempat->id}/pin", [], $this->bearer($user))
            ->assertStatus(422);

        $this->assertDatabaseCount('task_pins', 3);
        $this->assertDatabaseMissing('task_pins', ['task_id' => $keempat->id]);
    }

    public function test_tugas_selesai_tidak_bisa_dipin(): void
    {
        $user = User::factory()->create();
        $task = $user->tasks()->create(['title' => 'Sudah beres', 'status' => 'done']);

        $this->postJson("/api/tasks/{$task->id}/pin", [], $this->bearer($user))
            ->assertStatus(422)
            ->assertJsonValidationErrors('pin');

        $this->assertDatabaseCount('task_pins', 0);
    }

    public function test_pin_ulang_tidak_memakai_slot_baru(): void
    {
        $user = User::factory()->create();
        $task = $user->tasks()->create(['title' => 'Penting']);
        $headers = $this->bearer($user);

        $this->postJson("/api/tasks/{$task->id}/pin", [], $headers)->assertCreated();
        $this->postJson("/api/tasks/{$task->id}/pin", [], $headers)->assertOk();

        $this->assertDatabaseCount('task_pins', 1);
    }

    public function test_tidak_bisa_pin_tugas_milik_orang_lain(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $task = $owner->tasks()->create(['title' => 'Milik owner']);

        $this->postJson("/api/tasks/{$task->id}/pin", [], $this->bearer($other))
            ->assertNotFound();

        $this->assertDatabaseCount('task_pins', 0);
    }

    public function test_menyelesaikan_tugas_melepas_pin(): void
    {
        $user = User::factory()->create();
        $task = $user->tasks()->create(['title' => 'Akan selesai']);
        TaskPin::create(['user_id' => $user->id, 'task_id' => $task->id]);

        $this->patchJson("/api/tasks/{$task->id}", ['status' => 'done'], $this->bearer($user))
            ->assertOk();

        $this->assertDatabaseMissing('task_pins', ['task_id' => $task->id]);
    }

    public function test_daftar_tugas_memuat_pin(): void
    {
        $user = User::factory()->create();
        $pinned = $user->tasks()->create(['title' => 'Tersemat']);
        $user->tasks()->create(['title' => 'Biasa']);
        TaskPin::create(['user_id' => $user->id, 'task_id' => $pinned->id]);

        $response = $this->getJson('/api/tasks', $this->bearer($user))->assertOk();
        $byTitle = collect($response->json('data'))->keyBy('title');

        $this->assertSame($pinned->id, $byTitle['Tersemat']['pin']['task_id']);
        $this->assertNull($byTitle['Biasa']['pin']);
    }
}
