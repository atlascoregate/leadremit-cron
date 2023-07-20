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
        Schema::create('payouts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_bank_id')->nullable();
            $table->foreignId('currency_id')->nullable();

            $table->string('reference', 50)->unique()->index('Index_1')->nullable();
            $table->double('trx')->nullable();
            
            $table->double('amount', 18, 2)->default(0);
            $table->double('net_amount', 18, 2)->default(0);
            $table->double('charge', 18, 2)->default(0);
            $table->double('chanel_charge', 18, 2)->default(0);
            $table->double('rate', 18, 2);

            $table->longText('recipient_name')->nullable();
            $table->string('recipient_bank_code')->nullable();
            $table->string('recipient_account_number')->nullable();

            $table->string('chanel')->nullable();
            $table->string('chanel_reference')->index()->nullable();
            $table->string('chanel_comment')->nullable();
            
            $table->string('batch_no')->nullable();
            $table->string('session_id')->nullable();
            $table->boolean('is_reversed')->default(false);
            $table->boolean('is_processed')->default(false);
         
            $table->text('narration')->nullable();
            $table->text('customer_reference')->nullable();
            $table->text('comment')->nullable();
            $table->string('status')->default('pending'); // pending, completed, failed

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
        Schema::dropIfExists('payouts');
    }
};
