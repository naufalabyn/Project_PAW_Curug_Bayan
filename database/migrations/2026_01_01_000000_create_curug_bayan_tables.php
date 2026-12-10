<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 20)->default('pengunjung')->index();
        });

        Schema::create('ticket_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->unsignedInteger('price');
            $table->boolean('active')->default(true);
            $table->timestamps();
        });

        Schema::create('ticket_orders', function (Blueprint $table) {
            $table->id();
            $table->string('code', 25)->unique();
            $table->foreignId('user_id')->constrained();
            $table->date('visit_date')->index();
            $table->string('status', 24)->index();
            $table->unsignedSmallInteger('quantity');
            $table->unsignedBigInteger('total');
            $table->timestamp('redeemed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('ticket_order_details', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticket_order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('ticket_category_id')->constrained();
            $table->string('category_name');
            $table->unsignedSmallInteger('quantity');
            $table->unsignedInteger('unit_price');
            $table->timestamps();
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticket_order_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('method', 20);
            $table->unsignedBigInteger('amount');
            $table->string('proof_path')->nullable();
            $table->string('reference', 100)->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users');
            $table->timestamp('verified_at')->nullable();
            $table->string('note', 500)->nullable();
            $table->timestamps();
        });

        Schema::create('refund_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticket_order_id')->unique()->constrained();
            $table->text('reason');
            $table->string('method', 20);
            $table->text('destination')->nullable();
            $table->string('status', 20)->index();
            $table->string('manager_note', 500)->nullable();
            $table->timestamps();
        });

        Schema::create('refund_proofs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('refund_request_id')->unique()->constrained();
            $table->foreignId('user_id')->constrained();
            $table->string('reference', 100);
            $table->string('path')->nullable();
            $table->unsignedBigInteger('amount');
            $table->timestamps();
        });

        Schema::create('stalls', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->text('description')->nullable();
            $table->string('image_path')->nullable();
            $table->boolean('active')->default(true);
            $table->timestamps();
        });

        Schema::create('food_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->timestamps();
        });

        Schema::create('food_products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stall_id')->constrained();
            $table->foreignId('food_category_id')->constrained();
            $table->string('name');
            $table->text('description')->nullable();
            $table->string('image_path')->nullable();
            $table->unsignedInteger('price');
            $table->boolean('active')->default(true);
            $table->timestamps();
        });

        Schema::create('food_orders', function (Blueprint $table) {
            $table->id();
            $table->string('code', 25)->unique();
            $table->foreignId('user_id')->constrained();
            $table->foreignId('stall_id')->constrained();
            $table->string('whatsapp_number', 16);
            $table->unsignedBigInteger('total');
            $table->timestamps();
        });

        Schema::create('food_order_details', function (Blueprint $table) {
            $table->id();
            $table->foreignId('food_order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('food_product_id')->constrained();
            $table->string('product_name');
            $table->unsignedSmallInteger('quantity');
            $table->unsignedInteger('unit_price');
            $table->timestamps();
        });

        Schema::create('water_conditions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained();
            $table->string('level', 12);
            $table->decimal('flow', 10, 2)->nullable();
            $table->string('weather', 100)->nullable();
            $table->text('note')->nullable();
            $table->timestamps();
        });

        Schema::create('visitor_densities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained();
            $table->string('level', 12);
            $table->unsignedInteger('visitors')->nullable();
            $table->unsignedInteger('capacity')->nullable();
            $table->text('note')->nullable();
            $table->timestamps();
        });

        Schema::create('comments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained();
            $table->string('category', 30);
            $table->text('body');
            $table->string('status', 20)->index();
            $table->timestamps();
        });

        Schema::create('comment_replies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('comment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained();
            $table->text('body');
            $table->timestamps();
        });

        Schema::create('website_settings', function (Blueprint $table) {
            $table->id();
            $table->string('operating_status', 12)->default('unknown');
            $table->string('hours')->nullable();
            $table->string('email')->nullable();
            $table->string('whatsapp_number', 16)->nullable();
            $table->text('bank_details')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('website_settings');
        Schema::dropIfExists('comment_replies');
        Schema::dropIfExists('comments');
        Schema::dropIfExists('visitor_densities');
        Schema::dropIfExists('water_conditions');
        Schema::dropIfExists('food_order_details');
        Schema::dropIfExists('food_orders');
        Schema::dropIfExists('food_products');
        Schema::dropIfExists('food_categories');
        Schema::dropIfExists('stalls');
        Schema::dropIfExists('refund_proofs');
        Schema::dropIfExists('refund_requests');
        Schema::dropIfExists('payments');
        Schema::dropIfExists('ticket_order_details');
        Schema::dropIfExists('ticket_orders');
        Schema::dropIfExists('ticket_categories');
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('role');
        });
    }
};
