<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('articles', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('slug')->unique();
            $table->longText('content');
            $table->text('excerpt')->nullable();
            $table->foreignId('category_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('author_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('updated_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status')->default('draft');
            $table->string('verification_status')->default('unverified');
            $table->timestamp('verified_at')->nullable();
            $table->string('verified_by_type')->nullable();
            $table->unsignedBigInteger('verified_by_id')->nullable();
            $table->string('verification_limit')->nullable();
            $table->timestamp('verification_expires_at')->nullable();
            $table->string('requested_verifier_type')->nullable();
            $table->unsignedBigInteger('requested_verifier_id')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        if (DB::connection()->getDriverName() === 'mysql') {
            Schema::table('articles', function (Blueprint $table) {
                $table->fullText(['title', 'content', 'excerpt']);
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('articles');
    }
};
