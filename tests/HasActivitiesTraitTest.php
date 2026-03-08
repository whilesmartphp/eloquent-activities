<?php

namespace Whilesmart\Activities\Tests;

use Faker\Factory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Orchestra\Testbench\Attributes\WithMigration;
use Orchestra\Testbench\TestCase;
use Whilesmart\Activities\Models\Activity;
use Workbench\App\Models\Task;
use Workbench\App\Models\User;

use function Orchestra\Testbench\workbench_path;

#[WithMigration]
class HasActivitiesTraitTest extends TestCase
{
    use RefreshDatabase;

    protected function createUser(array $attributes = []): User
    {
        return User::create(array_merge([
            'email' => Factory::create()->unique()->safeEmail,
            'name' => Factory::create()->unique()->name,
            'password' => 'password',
        ], $attributes));
    }

    protected function createTask(array $attributes = []): Task
    {
        return Task::create(array_merge([
            'title' => Factory::create()->sentence,
            'description' => Factory::create()->paragraph,
            'status' => 'pending',
        ], $attributes));
    }

    public function test_model_has_activities_relationship()
    {
        $task = $this->createTask();

        Activity::create([
            'action' => 'created',
            'subject_type' => Task::class,
            'subject_id' => $task->id,
            'source' => Activity::SOURCE_SYSTEM,
            'occurred_at' => now(),
        ]);

        Activity::create([
            'action' => 'updated',
            'subject_type' => Task::class,
            'subject_id' => $task->id,
            'source' => Activity::SOURCE_SYSTEM,
            'occurred_at' => now(),
        ]);

        $this->assertCount(2, $task->activities);
    }

    public function test_model_can_access_activities()
    {
        $user = $this->createUser();
        $task = $this->createTask();

        Activity::create([
            'actor_type' => User::class,
            'actor_id' => $user->id,
            'action' => 'created',
            'subject_type' => Task::class,
            'subject_id' => $task->id,
            'source' => Activity::SOURCE_SYSTEM,
            'summary' => 'Task was created',
            'occurred_at' => now(),
        ]);

        $activities = $task->activities;

        $this->assertCount(1, $activities);
        $this->assertEquals('created', $activities->first()->action);
        $this->assertEquals('Task was created', $activities->first()->summary);
    }

    public function test_model_with_no_activities_returns_empty_collection()
    {
        $task = $this->createTask();

        $this->assertCount(0, $task->activities);
    }

    public function test_last_activity_attribute_returns_latest_activity_timestamp()
    {
        $task = $this->createTask();

        Activity::create([
            'action' => 'created',
            'subject_type' => Task::class,
            'subject_id' => $task->id,
            'source' => Activity::SOURCE_SYSTEM,
            'occurred_at' => now()->subDays(2),
        ]);

        $latestActivityTime = now()->subDay();

        Activity::create([
            'action' => 'updated',
            'subject_type' => Task::class,
            'subject_id' => $task->id,
            'source' => Activity::SOURCE_SYSTEM,
            'occurred_at' => $latestActivityTime,
        ]);

        $lastActivity = $task->getLastActivityAttribute();

        $this->assertNotNull($lastActivity);
        $this->assertEquals($latestActivityTime->toDateTimeString(), $lastActivity);
    }

    public function test_last_activity_attribute_returns_null_when_no_activities()
    {
        $task = $this->createTask();

        $this->assertNull($task->getLastActivityAttribute());
    }

    public function test_multiple_models_can_have_separate_activities()
    {
        $task1 = $this->createTask();
        $task2 = $this->createTask();

        Activity::create([
            'action' => 'created',
            'subject_type' => Task::class,
            'subject_id' => $task1->id,
            'source' => Activity::SOURCE_SYSTEM,
            'occurred_at' => now(),
        ]);

        Activity::create([
            'action' => 'updated',
            'subject_type' => Task::class,
            'subject_id' => $task2->id,
            'source' => Activity::SOURCE_SYSTEM,
            'occurred_at' => now(),
        ]);

        Activity::create([
            'action' => 'completed',
            'subject_type' => Task::class,
            'subject_id' => $task2->id,
            'source' => Activity::SOURCE_SYSTEM,
            'occurred_at' => now(),
        ]);

        $this->assertCount(1, $task1->activities);
        $this->assertCount(2, $task2->activities);
    }

    public function test_activities_relationship_eager_loading()
    {
        $task1 = $this->createTask();
        $task2 = $this->createTask();

        Activity::create([
            'action' => 'created',
            'subject_type' => Task::class,
            'subject_id' => $task1->id,
            'source' => Activity::SOURCE_SYSTEM,
            'occurred_at' => now(),
        ]);

        Activity::create([
            'action' => 'created',
            'subject_type' => Task::class,
            'subject_id' => $task2->id,
            'source' => Activity::SOURCE_SYSTEM,
            'occurred_at' => now(),
        ]);

        $tasks = Task::with('activities')->get();

        $this->assertCount(2, $tasks);
        $this->assertCount(1, $tasks[0]->activities);
        $this->assertCount(1, $tasks[1]->activities);
    }

    protected function defineDatabaseMigrations(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');
        $this->loadMigrationsFrom(workbench_path('database/migrations'));
    }

    protected function getPackageProviders($app): array
    {
        return [
            \Whilesmart\Activities\ActivitiesServiceProvider::class,
        ];
    }
}
