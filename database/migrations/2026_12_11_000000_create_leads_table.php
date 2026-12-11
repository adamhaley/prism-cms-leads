<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('leads', function (Blueprint $table): void {
            $table->id();
            $table->string('source');
            $table->string('source_external_id')->nullable();
            $table->string('form_type')->nullable();
            $table->timestamp('submitted_at');
            $table->unsignedInteger('submission_count')->default(1);
            $table->string('name')->nullable();
            $table->string('email')->nullable()->index();
            $table->string('phone')->nullable();
            $table->text('message')->nullable();
            $table->json('raw_payload')->nullable();
            $table->boolean('email_mx_valid')->nullable();
            $table->string('classification')->nullable();
            $table->unsignedTinyInteger('classification_confidence')->nullable();
            $table->text('classification_reason')->nullable();
            $table->timestamp('classified_at')->nullable();
            $table->string('human_classification')->nullable();
            $table->unsignedBigInteger('reviewed_by_user_id')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamp('replied_at')->nullable();
            $table->string('status')->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('leads');
    }
};
