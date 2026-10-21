<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('room_players', function (Blueprint $table) {
            $table->unsignedBigInteger('hint_question_id')->nullable();
            $table->unsignedBigInteger('fifty_question_id')->nullable();
            $table->json('fifty_hidden_options')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('room_players', function (Blueprint $table) {
            $table->dropColumn(['hint_question_id', 'fifty_question_id', 'fifty_hidden_options']);
        });
    }
};
