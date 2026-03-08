<?php

namespace Whilesmart\Activities\Tests;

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
class ActivityModelTest extends TestCase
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

    public function test_activity_can_be_created()
    {
        $user = $this->createUser();
        $task = $this->createTask();

        $activity = Activity::create([
            'actor_type' => User::class,
            'actor_id' => $user->id,
            'action' => 'created',
            'subject_type' => Task::class,
            'subject_id' => $task->id,
            'source' => Activity::SOURCE_SYSTEM,
            'summary' => 'Task created',
            'description' => 'User created a new task',
            'occurred_at' => now(),
        ]);

        $this->assertDatabaseHas('activities', [
            'actor_type' => User::class,
            'actor_id' => $user->id,
            'action' => 'created',
            'subject_type' => Task::class,
            'subject_id' => $task->id,
        ]);
    }

    public function test_activity_has_actor_relationship()
    {
        $user = $this->createUser();

        $activity = Activity::create([
            'actor_type' => User::class,
            'actor_id' => $user->id,
            'action' => 'logged_in',
            'source' => Activity::SOURCE_SYSTEM,
            'occurred_at' => now(),
        ]);

        $this->assertInstanceOf(User::class, $activity->actor);
        $this->assertEquals($user->id, $activity->actor->id);
    }

    public function test_activity_has_subject_relationship()
    {
        $user = $this->createUser();
        $task = $this->createTask();

        $activity = Activity::create([
            'actor_type' => User::class,
            'actor_id' => $user->id,
            'action' => 'updated',
            'subject_type' => Task::class,
            'subject_id' => $task->id,
            'source' => Activity::SOURCE_SYSTEM,
            'occurred_at' => now(),
        ]);

        $this->assertInstanceOf(Task::class, $activity->subject);
        $this->assertEquals($task->id, $activity->subject->id);
    }

    public function test_activity_has_context_relationship()
    {
        $user = $this->createUser();
        $task = $this->createTask();
        $workspace = $this->createWorkspace();

        $activity = Activity::create([
            'actor_type' => User::class,
            'actor_id' => $user->id,
            'action' => 'created',
            'subject_type' => Task::class,
            'subject_id' => $task->id,
            'context_type' => Workspace::class,
            'context_id' => $workspace->id,
            'source' => Activity::SOURCE_SYSTEM,
            'occurred_at' => now(),
        ]);

        $this->assertInstanceOf(Workspace::class, $activity->context);
        $this->assertEquals($workspace->id, $activity->context->id);
    }

    public function test_activity_properties_are_stored_as_json()
    {
        $properties = [
            'duration' => 3600,
            'ip_address' => '192.168.1.1',
            'user_agent' => 'Mozilla/5.0',
        ];

        $activity = Activity::create([
            'action' => 'logged_in',
            'source' => Activity::SOURCE_SYSTEM,
            'properties' => $properties,
            'occurred_at' => now(),
        ]);

        $this->assertEquals($properties, $activity->properties);
    }

    public function test_activity_get_property_helper()
    {
        $activity = Activity::create([
            'action' => 'task_completed',
            'source' => Activity::SOURCE_SYSTEM,
            'properties' => [
                'duration' => 3600,
                'priority' => 'high',
            ],
            'occurred_at' => now(),
        ]);

        $this->assertEquals(3600, $activity->getProperty('duration'));
        $this->assertEquals('high', $activity->getProperty('priority'));
        $this->assertEquals('default', $activity->getProperty('non_existent', 'default'));
    }

    public function test_activity_set_property_helper()
    {
        $activity = Activity::create([
            'action' => 'task_completed',
            'source' => Activity::SOURCE_SYSTEM,
            'occurred_at' => now(),
        ]);

        $activity->setProperty('duration', 3600);
        $activity->setProperty('priority', 'high');
        $activity->save();

        $activity->refresh();

        $this->assertEquals(3600, $activity->getProperty('duration'));
        $this->assertEquals('high', $activity->getProperty('priority'));
    }

    public function test_activity_metadata_helpers()
    {
        $metadata = [
            'browser' => 'Chrome',
            'version' => '120.0',
        ];

        $activity = Activity::create([
            'action' => 'logged_in',
            'source' => Activity::SOURCE_SYSTEM,
            'metadata' => $metadata,
            'occurred_at' => now(),
        ]);

        $this->assertEquals($metadata, $activity->getMetadata());
        $this->assertEquals('Chrome', $activity->getMetadata('browser'));
        $this->assertEquals('120.0', $activity->getMetadata('version'));
    }

    public function test_activity_source_check_methods()
    {
        $manualActivity = Activity::create([
            'action' => 'manual_entry',
            'source' => Activity::SOURCE_MANUAL,
            'occurred_at' => now(),
        ]);

        $webhookActivity = Activity::create([
            'action' => 'webhook_received',
            'source' => Activity::SOURCE_WEBHOOK,
            'occurred_at' => now(),
        ]);

        $systemActivity = Activity::create([
            'action' => 'system_task',
            'source' => Activity::SOURCE_SYSTEM,
            'occurred_at' => now(),
        ]);

        $this->assertTrue($manualActivity->isManual());
        $this->assertFalse($manualActivity->isFromWebhook());
        $this->assertFalse($manualActivity->isSystem());

        $this->assertTrue($webhookActivity->isFromWebhook());
        $this->assertFalse($webhookActivity->isManual());
        $this->assertFalse($webhookActivity->isSystem());

        $this->assertTrue($systemActivity->isSystem());
        $this->assertFalse($systemActivity->isManual());
        $this->assertFalse($systemActivity->isFromWebhook());
    }

    public function test_activity_get_summary_helper()
    {
        $activityWithSummary = Activity::create([
            'action' => 'task_created',
            'summary' => 'New task created',
            'source' => Activity::SOURCE_SYSTEM,
            'occurred_at' => now(),
        ]);

        $activityWithoutSummary = Activity::create([
            'action' => 'user_logged_in',
            'source' => Activity::SOURCE_SYSTEM,
            'occurred_at' => now(),
        ]);

        $this->assertEquals('New task created', $activityWithSummary->getSummary());
        $this->assertEquals('user_logged_in', $activityWithoutSummary->getSummary());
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
