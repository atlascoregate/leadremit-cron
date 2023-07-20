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
        Schema::create('deposits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('gateway_id')->nullable();
            $table->foreignId('currency_id')->nullable();

            $table->string('reference', 50)->unique()->index('Index_1')->nullable();
            $table->double('trx')->nullable();

            $table->double('amount', 18, 2)->default(0);
            $table->double('net_amount', 18, 2)->default(0);
            $table->double('charge', 18, 2)->default(0);
            $table->double('chanel_charge', 18, 2)->default(0);
            
            $table->double('rate', 18, 2);
            $table->string('session_id')->nullable();

            $table->string('chanel')->nullable();
            $table->string('chanel_reference')->index()->nullable();
            $table->string('chanel_comment')->nullable();

            $table->longText('sender_name')->nullable();
            $table->string('sender_bank_code')->nullable();
            $table->string('sender_account_number')->nullable();
       
            $table->text('narration')->nullable();

            $table->string('status')->nullable(); // 1 = Completed, 2 = Pending, 0 = Rejected
            $table->integer('payment_status')->nullable();
    
            $table->json('meta')->nullable();
            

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
        Schema::dropIfExists('deposits');
    }
};
