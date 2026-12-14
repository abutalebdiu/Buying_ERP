<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

/** Enquiries from the public website, and clicks on its call / WhatsApp / email / map links. */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('website_leads')) {
            Schema::create('website_leads', function (Blueprint $table) {
                $table->id();
                $table->string('type', 20)->default('contact');
                $table->string('name', 120);
                $table->string('phone', 30)->nullable();
                $table->string('email', 190)->nullable();
                $table->string('company', 150)->nullable();
                $table->string('subject', 255);
                $table->text('message')->nullable();
                // The website product (frontends.id). The name is copied so a lead survives the product.
                $table->unsignedBigInteger('product_id')->nullable();
                $table->string('product_name', 255)->nullable();
                $table->string('source', 80)->default('Direct');
                $table->string('referrer', 500)->nullable();
                $table->string('landing_page', 500)->nullable();
                $table->string('status', 20)->default('New')->index();
                $table->text('note')->nullable();
                $table->unsignedBigInteger('handled_by')->nullable();
                $table->timestamps();
                $table->index('created_at');
            });
        }

        if (!Schema::hasTable('website_clicks')) {
            Schema::create('website_clicks', function (Blueprint $table) {
                $table->id();
                $table->string('type', 20);
                $table->string('page', 255)->nullable();
                $table->string('source', 80)->default('Direct');
                $table->timestamp('created_at')->nullable();
                $table->index(['created_at', 'type']);
            });
        }

        if (Schema::hasTable('general_settings') && !Schema::hasColumn('general_settings', 'lead_email')) {
            Schema::table('general_settings', fn (Blueprint $table) => $table->string('lead_email', 500)->nullable());
            Cache::forget('GeneralSetting');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('website_clicks');
        Schema::dropIfExists('website_leads');

        if (Schema::hasColumn('general_settings', 'lead_email')) {
            Schema::table('general_settings', fn (Blueprint $table) => $table->dropColumn('lead_email'));
            Cache::forget('GeneralSetting');
        }
    }
};
