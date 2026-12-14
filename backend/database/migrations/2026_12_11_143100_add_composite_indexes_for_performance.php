<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('programs', function (Blueprint $table) {
            $table->index(['is_active', 'is_featured', 'sort_order'], 'programs_active_featured_sort_idx');
            $table->index(['is_active', 'category'], 'programs_active_category_idx');
        });

        Schema::table('galleries', function (Blueprint $table) {
            $table->index(['is_active', 'sort_order', 'activity_date'], 'galleries_active_sort_date_idx');
        });

        Schema::table('contact_messages', function (Blueprint $table) {
            $table->index(['status', 'created_at'], 'contact_messages_status_created_idx');
        });
    }

    public function down(): void
    {
        Schema::table('programs', function (Blueprint $table) {
            $table->dropIndex('programs_active_featured_sort_idx');
            $table->dropIndex('programs_active_category_idx');
        });

        Schema::table('galleries', function (Blueprint $table) {
            $table->dropIndex('galleries_active_sort_date_idx');
        });

        Schema::table('contact_messages', function (Blueprint $table) {
            $table->dropIndex('contact_messages_status_created_idx');
        });
    }
};
