<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 | The only Laravel skeleton table kept: the queue stores failures here
 | through the "database-uuids" driver (config/queue.php). Every other
 | skeleton table (users, cache, jobs, sessions) was dropped in S01 —
 | Joorsa runs sessions, cache and queues on Redis, and users arrive in
 | S07. Refs: S05 section 3.1.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('failed_jobs', function (Blueprint $table): void {
            $table->id();
            $table->string('uuid')->unique();
            $table->text('connection');
            $table->text('queue');
            $table->longText('payload');
            $table->longText('exception');
            $table->timestamp('failed_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('failed_jobs');
    }
};
