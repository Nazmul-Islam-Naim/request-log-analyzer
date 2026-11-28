<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rla_alert_states', function (Blueprint $table) {
            $table->id();

            $table->string('alert_type')->unique();
            $table->timestamp('last_sent_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rla_alert_states');
    }
};
