<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * جداول ربط الأنظمة الخارجية (Integration API):
 * - integrations: مفتاح API لكل نظام خارجي مرتبط بعميل + إعدادات الـ webhook.
 * - integration_tasks: ربط المهام المنشأة عبر الـ API بالمرجع الخارجي (external_reference).
 * - integration_webhook_deliveries: سجل الـ webhooks المرسلة (outbox) مع إعادة المحاولة.
 *
 * لا يلمس جدول tasks.
 */
return new class extends Migration
{
    public function up()
    {
        Schema::create('integrations', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('client_id')->index();
            $table->string('name');
            // First characters of the key, kept in clear so a key can be recognised in logs/UI.
            $table->string('key_prefix', 16);
            // sha256 of the full key. The key itself is shown once and never stored.
            $table->char('key_hash', 64)->unique();
            $table->string('webhook_url', 2048)->nullable();
            // Encrypted with APP_KEY (model cast).
            $table->text('webhook_secret')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamp('last_used_at')->nullable();
            $table->timestamps();
        });

        Schema::create('integration_tasks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('integration_id')->constrained('integrations')->cascadeOnDelete();
            $table->unsignedBigInteger('task_id')->unique();
            $table->string('external_reference', 191)->nullable();
            $table->timestamps();

            // Idempotency: one task per external reference per integration.
            $table->unique(['integration_id', 'external_reference'], 'integration_tasks_reference_unique');
        });

        Schema::create('integration_webhook_deliveries', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('integration_id')->constrained('integrations')->cascadeOnDelete();
            $table->unsignedBigInteger('task_id')->nullable()->index();
            $table->string('event', 64);
            $table->longText('payload');
            $table->string('status', 16)->default('pending'); // pending | delivered | failed
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->unsignedSmallInteger('last_response_code')->nullable();
            $table->text('last_error')->nullable();
            $table->timestamp('next_attempt_at')->nullable();
            $table->timestamp('locked_until')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'next_attempt_at'], 'integration_deliveries_due_index');
        });
    }

    public function down()
    {
        Schema::dropIfExists('integration_webhook_deliveries');
        Schema::dropIfExists('integration_tasks');
        Schema::dropIfExists('integrations');
    }
};
