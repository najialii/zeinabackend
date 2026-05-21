<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_returns', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->onDelete('cascade');
            $table->foreignId('user_id')->nullable()->constrained()->onDelete('set null');
            $table->string('return_number')->unique();
            $table->enum('status', ['pending', 'approved', 'rejected', 'processing', 'completed'])->default('pending');
            $table->enum('reason', [
                'defective',
                'wrong_item',
                'not_as_described',
                'damaged',
                'changed_mind',
                'other'
            ]);
            $table->text('description');
            $table->string('contact_phone');
            $table->json('images')->nullable(); // Array of image URLs
            $table->text('admin_notes')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('rejected_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->string('refund_method')->nullable(); // 'original', 'store_credit', 'exchange'
            $table->decimal('refund_amount', 10, 2)->nullable();
            $table->timestamps();

            $table->index('order_id');
            $table->index('user_id');
            $table->index('status');
            $table->index('return_number');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_returns');
    }
};
