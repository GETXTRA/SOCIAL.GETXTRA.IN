<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * SocialXTRA is now a private, single-owner tool: no plans, trials,
 * invitations, blog or contact form.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('workspaces', 'plan_id')) {
            Schema::table('workspaces', function (Blueprint $table) {
                $table->dropConstrainedForeignId('plan_id');
            });
        }

        foreach (['subscription_status', 'trial_ends_at'] as $column) {
            if (Schema::hasColumn('workspaces', $column)) {
                Schema::table('workspaces', fn (Blueprint $table) => $table->dropColumn($column));
            }
        }

        Schema::dropIfExists('workspace_invitations');
        Schema::dropIfExists('blog_posts');
        Schema::dropIfExists('contact_messages');
        Schema::dropIfExists('plans');
    }

    public function down(): void
    {
        // The removed features are not coming back; nothing to restore.
    }
};
