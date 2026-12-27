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
}
