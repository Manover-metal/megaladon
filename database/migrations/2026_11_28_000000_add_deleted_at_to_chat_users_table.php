<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Удаление чата «у себя»: участник помечает своё членство, запись и
// переписка остаются. Сообщения старше deleted_at ему больше не отдаются.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('chat_users', function (Blueprint $table) {
            $table->timestamp('deleted_at')->nullable()->after('user_id');
        });
    }

    public function down(): void
    {
        Schema::table('chat_users', function (Blueprint $table) {
            $table->dropColumn('deleted_at');
        });
    }
};
