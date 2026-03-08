<?php

namespace Whilesmart\Activities\Tests;

use Carbon\Carbon;
use Faker\Factory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Orchestra\Testbench\Attributes\WithMigration;
use Orchestra\Testbench\TestCase;
use Whilesmart\Activities\Models\Activity;
use Workbench\App\Models\Task;
use Workbench\App\Models\User;
use Workbench\App\Models\Workspace;

use function Orchestra\Testbench\workbench_path;

#[WithMigration]
class ActivityScopesTest extends TestCase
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

    protected function createWorkspace(array $attributes = []): Workspace
    {
        return Workspace::create(array_merge([
            'name' => Factory::create()->company,
            'description' => Factory::create()->sentence,
        ], $attributes));
    }

    public function test_for_actor_scope_filters_by_actor_type()
    {
        $user1 = $this->createUser();
        $user2 = $this->createUser();

        Activity::create([
            'actor_type' => User::class,
            'actor_id' => $user1->id,
            'action' => 'created',
            'source' => Activity::SOURCE_SYSTEM,
            'occurred_at' => now(),
        ]);

        Activity::create([
            'actor_type' => User::class,
            'actor_id' => $user2->id,
            'action' => 'created',
            'source' => Activity::SOURCE_SYSTEM,
            'occurred_at' => now(),
        ]);

        Activity::create([
            'actor_type' => 'App\Models\Admin',
            'actor_id' => 1,
            'action' => 'created',
            'source' => Activity::SOURCE_SYSTEM,
            'occurred_at' => now(),
        ]);

        $activities = Activity::forActor(User::class)->get();

        $this->assertCount(2, $activities);
    }

    public function test_for_actor_scope_filters_by_actor_type_and_id()
    {
        $user1 = $this->createUser();
        $user2 = $this->createUser();

        Activity::create([
            'actor_type' => User::class,
            'actor_id' => $user1->id,
            'action' => 'created',
            'source' => Activity::SOURCE_SYSTEM,
            'occurred_at' => now(),
        ]);

        Activity::create([
            'actor_type' => User::class,
            'actor_id' => $user2->id,
            'action' => 'created',
            'source' => Activity::SOURCE_SYSTEM,
            'occurred_at' => now(),
        ]);

        $activities = Activity::forActor(User::class, $user1->id)->get();

        $this->assertCount(1, $activities);
        $this->assertEquals($user1->id, $activities->first()->actor_id);
    }

    public function test_for_subject_scope_filters_by_subject_type()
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

        Activity::create([
            'action' => 'created',
            'subject_type' => 'App\Models\Project',
            'subject_id' => 1,
            'source' => Activity::SOURCE_SYSTEM,
            'occurred_at' => now(),
        ]);

        $activities = Activity::forSubject(Task::class)->get();

        $this->assertCount(2, $activities);
    }

    public function test_for_subject_scope_filters_by_subject_type_and_id()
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

        $activities = Activity::forSubject(Task::class, $task1->id)->get();

        $this->assertCount(1, $activities);
        $this->assertEquals($task1->id, $activities->first()->subject_id);
    }

    public function test_in_context_scope_filters_by_context()
    {
        $workspace1 = $this->createWorkspace();
        $workspace2 = $this->createWorkspace();

        Activity::create([
            'action' => 'created',
            'context_type' => Workspace::class,
            'context_id' => $workspace1->id,
            'source' => Activity::SOURCE_SYSTEM,
            'occurred_at' => now(),
        ]);

        Activity::create([
            'action' => 'created',
            'context_type' => Workspace::class,
            'context_id' => $workspace2->id,
            'source' => Activity::SOURCE_SYSTEM,
            'occurred_at' => now(),
        ]);

        Activity::create([
            'action' => 'created',
            'source' => Activity::SOURCE_SYSTEM,
            'occurred_at' => now(),
        ]);

        $activities = Activity::inContext(Workspace::class, $workspace1->id)->get();

        $this->assertCount(1, $activities);
        $this->assertEquals($workspace1->id, $activities->first()->context_id);
    }

    public function test_by_action_scope_filters_by_action()
    {
        Activity::create([
            'action' => 'created',
            'source' => Activity::SOURCE_SYSTEM,
            'occurred_at' => now(),
        ]);

        Activity::create([
            'action' => 'updated',
            'source' => Activity::SOURCE_SYSTEM,
            'occurred_at' => now(),
        ]);

        Activity::create([
            'action' => 'deleted',
            'source' => Activity::SOURCE_SYSTEM,
            'occurred_at' => now(),
        ]);

        $activities = Activity::byAction('created')->get();

        $this->assertCount(1, $activities);
        $this->assertEquals('created', $activities->first()->action);
    }

    public function test_by_source_scope_filters_by_source()
    {
        Activity::create([
            'action' => 'task',
            'source' => Activity::SOURCE_MANUAL,
            'occurred_at' => now(),
        ]);

        Activity::create([
            'action' => 'task',
            'source' => Activity::SOURCE_WEBHOOK,
            'occurred_at' => now(),
        ]);

        Activity::create([
            'action' => 'task',
            'source' => Activity::SOURCE_SYSTEM,
            'occurred_at' => now(),
        ]);

        $activities = Activity::bySource(Activity::SOURCE_WEBHOOK)->get();

        $this->assertCount(1, $activities);
        $this->assertEquals(Activity::SOURCE_WEBHOOK, $activities->first()->source);
    }

    public function test_in_date_range_scope_filters_by_date()
    {
        Activity::create([
            'action' => 'task',
            'source' => Activity::SOURCE_SYSTEM,
            'occurred_at' => Carbon::parse('2024-01-01 10:00:00'),
        ]);

        Activity::create([
            'action' => 'task',
            'source' => Activity::SOURCE_SYSTEM,
            'occurred_at' => Carbon::parse('2024-01-15 10:00:00'),
        ]);

        Activity::create([
            'action' => 'task',
            'source' => Activity::SOURCE_SYSTEM,
            'occurred_at' => Carbon::parse('2024-02-01 10:00:00'),
        ]);

        $activities = Activity::inDateRange('2024-01-01', '2024-01-31')->get();

        $this->assertCount(2, $activities);
    }

    public function test_in_date_range_scope_with_from_only()
    {
        Activity::create([
            'action' => 'task',
            'source' => Activity::SOURCE_SYSTEM,
            'occurred_at' => Carbon::parse('2024-01-01 10:00:00'),
        ]);

        Activity::create([
            'action' => 'task',
            'source' => Activity::SOURCE_SYSTEM,
            'occurred_at' => Carbon::parse('2024-01-15 10:00:00'),
        ]);

        Activity::create([
            'action' => 'task',
            'source' => Activity::SOURCE_SYSTEM,
            'occurred_at' => Carbon::parse('2024-02-01 10:00:00'),
        ]);

        $activities = Activity::inDateRange('2024-01-15')->get();

        $this->assertCount(2, $activities);
    }

    public function test_scopes_can_be_chained()
    {
        $user = $this->createUser();
        $task = $this->createTask();
        $workspace = $this->createWorkspace();

        Activity::create([
            'actor_type' => User::class,
            'actor_id' => $user->id,
            'action' => 'created',
            'subject_type' => Task::class,
            'subject_id' => $task->id,
            'context_type' => Workspace::class,
            'context_id' => $workspace->id,
            'source' => Activity::SOURCE_MANUAL,
            'occurred_at' => now(),
        ]);

        Activity::create([
            'actor_type' => User::class,
            'actor_id' => $user->id,
            'action' => 'updated',
            'subject_type' => Task::class,
            'subject_id' => $task->id,
            'context_type' => Workspace::class,
            'context_id' => $workspace->id,
            'source' => Activity::SOURCE_SYSTEM,
            'occurred_at' => now(),
        ]);

        $activities = Activity::forActor(User::class, $user->id)
            ->forSubject(Task::class, $task->id)
            ->inContext(Workspace::class, $workspace->id)
            ->byAction('created')
            ->bySource(Activity::SOURCE_MANUAL)
            ->get();

        $this->assertCount(1, $activities);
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
