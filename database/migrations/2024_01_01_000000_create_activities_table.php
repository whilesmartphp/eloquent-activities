<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('activities', function (Blueprint $table) {
            $table->id();

            // Actor: who performed the activity (user, system, bot, etc.)
            $table->string('actor_type')->nullable();
            $table->unsignedBigInteger('actor_id')->nullable();
            $table->index(['actor_type', 'actor_id']);

            // Action: what was done (e.g., 'created', 'updated', 'deleted', 'viewed')
            $table->string('action');
            $table->index('action');

            // Subject: what entity was acted upon (optional)
            $table->string('subject_type')->nullable();
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->index(['subject_type', 'subject_id']);

            // Context: the scope/context of the activity (workspace, project, organization, etc.)
            $table->string('context_type')->nullable();
            $table->unsignedBigInteger('context_id')->nullable();
            $table->index(['context_type', 'context_id']);

            // Source: where the activity originated from
            $table->string('source')->default('system');
            $table->string('source_id')->nullable();
            $table->index('source');

            // Activity details
            $table->string('summary')->nullable();
            $table->text('description')->nullable();

            // Flexible data storage
            $table->json('properties')->nullable();
            $table->json('metadata')->nullable();

            // When the activity occurred (might differ from created_at)
            $table->timestamp('occurred_at')->useCurrent();
            $table->index('occurred_at');

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('activities');
    }
};
