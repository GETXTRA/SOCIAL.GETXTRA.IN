<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // One row per Facebook login (the Meta user who granted access).
        Schema::create('meta_connections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_id')->constrained()->cascadeOnDelete();
            $table->string('meta_user_id')->index(); // app-scoped Facebook user id
            $table->string('name')->nullable();
            $table->text('user_token');              // encrypted long-lived user token
            $table->timestamp('token_expires_at')->nullable();
            $table->json('scopes')->nullable();
            $table->timestamps();
            $table->unique(['workspace_id', 'meta_user_id']);
        });

        // Facebook Pages and Instagram professional accounts.
        Schema::create('social_accounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignId('meta_connection_id')->nullable()->constrained()->nullOnDelete();
            $table->string('platform', 20);           // facebook | instagram
            $table->string('external_id');            // Page id or Instagram user id
            $table->string('page_id')->nullable();    // linked Facebook Page (for Instagram)
            $table->string('name');
            $table->string('username')->nullable();
            $table->text('avatar_url')->nullable();
            $table->text('access_token');             // encrypted Page token
            $table->string('status', 20)->default('active'); // active | needs_reconnect
            $table->text('last_error')->nullable();
            $table->timestamp('token_checked_at')->nullable();
            $table->timestamps();
            $table->unique(['workspace_id', 'platform', 'external_id']);
        });

        Schema::create('media', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('workspace_id')->constrained()->cascadeOnDelete();
            $table->string('path');
            $table->string('original_name');
            $table->string('mime', 100);
            $table->string('type', 10);               // image | video
            $table->unsignedBigInteger('size');
            $table->unsignedInteger('width')->nullable();
            $table->unsignedInteger('height')->nullable();
            $table->timestamps();
        });

        Schema::create('posts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('parent_id')->nullable()->constrained('posts')->nullOnDelete(); // recurring series
            $table->string('kind', 10)->default('post');  // post | reel | story
            $table->text('caption')->nullable();
            $table->text('first_comment')->nullable();
            $table->string('link', 2048)->nullable();     // Facebook text posts only
            $table->string('status', 20)->default('draft'); // draft | scheduled | publishing | published | partial | failed
            $table->timestamp('scheduled_at')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->string('recurrence', 10)->default('none'); // none | daily | weekly | monthly
            $table->date('recurrence_until')->nullable();
            $table->timestamps();
            $table->index(['status', 'scheduled_at']);
        });

        Schema::create('post_media', function (Blueprint $table) {
            $table->foreignId('post_id')->constrained()->cascadeOnDelete();
            $table->foreignId('media_id')->constrained('media')->cascadeOnDelete();
            $table->unsignedSmallInteger('position')->default(0);
            $table->primary(['post_id', 'media_id']);
        });

        Schema::create('post_targets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('post_id')->constrained()->cascadeOnDelete();
            $table->foreignId('social_account_id')->constrained()->cascadeOnDelete();
            $table->string('status', 20)->default('pending'); // pending | processing | published | failed
            $table->string('container_id')->nullable();       // Instagram container / Facebook video id
            $table->string('remote_id')->nullable();
            $table->text('permalink')->nullable();
            $table->text('error')->nullable();
            $table->unsignedSmallInteger('attempts')->default(0);
            $table->timestamp('processing_since')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
            $table->unique(['post_id', 'social_account_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('post_targets');
        Schema::dropIfExists('post_media');
        Schema::dropIfExists('posts');
        Schema::dropIfExists('media');
        Schema::dropIfExists('social_accounts');
        Schema::dropIfExists('meta_connections');
    }
};
