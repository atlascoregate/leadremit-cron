<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('kyc_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('kyc_method_id')->default(0);
            $table->text('kyc_method');
            $table->text('reference')->nullable();
            $table->string('status')->default('pending')->comment('0 for pending, 1 for approved, 2 for rejected');
            $table->date('rejected_at')->nullable();
            $table->text('note')->nullable();
            $table->text('comment')->nullable();
            $table->double('charge', 18, 2)->default(0);
            $table->double('chanel_charge', 18, 2)->default(0);
            $table->json('data')->nullable();
            $table->json('fields')->nullable();

            $table->boolean('callback_sent')->default(false);
            $table->dateTime('callback_sent_at')->default(false);
            $table->integer('callback_attempts')->default(0);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('kyc_requests');
    }
};
