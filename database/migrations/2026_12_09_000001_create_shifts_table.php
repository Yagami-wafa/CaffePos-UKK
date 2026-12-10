<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('shifts')) {
            Schema::create('shifts', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->unsignedBigInteger('opening_cash')->default(0);
                $table->unsignedBigInteger('closing_cash')->nullable();
                $table->string('status')->default('open')->index();
                $table->timestamp('opened_at');
                $table->timestamp('closed_at')->nullable();
                $table->text('opening_note')->nullable();
                $table->text('closing_note')->nullable();
                $table->timestamps();

                $table->index(['user_id', 'status']);
            });
        }

        if (! Schema::hasColumn('orders', 'shift_id')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->foreignId('shift_id')->nullable()->after('created_by')->constrained()->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('orders', 'shift_id')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->dropConstrainedForeignId('shift_id');
            });
        }

        Schema::dropIfExists('shifts');
    }
};