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
        Schema::table('deposits', function (Blueprint $table) {
            if (!Schema::hasColumn('deposits','user_id')) {
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            }
            if (!Schema::hasColumn('deposits','gateway_id')) {
                $table->foreignId('gateway_id')->nullable();
            }
            if (!Schema::hasColumn('deposits','currency_id')) {
                $table->foreignId('currency_id')->nullable();
            }
            if (!Schema::hasColumn('deposits','reference')) {
                $table->string('reference', 50)->unique()->index('Index_1')->nullable();
            }
            if (!Schema::hasColumn('deposits','trx')) {
                $table->double('trx')->nullable();
            }
            if (!Schema::hasColumn('deposits','amount')) {
                $table->double('amount', 18, 2)->default(0);
            }
            if (!Schema::hasColumn('deposits','net_amount')) {
                $table->double('net_amount', 18, 2)->default(0);
            }
            if (!Schema::hasColumn('deposits','charge')) {
                $table->double('charge', 18, 2)->default(0);
            }
            if (!Schema::hasColumn('deposits','chanel_charge')) {
                $table->double('chanel_charge', 18, 2)->default(0);
            }
            if (!Schema::hasColumn('deposits','rate')) {
                $table->double('rate', 18, 2);
            }
            if (!Schema::hasColumn('deposits','session_id')) {
                $table->string('session_id')->nullable();
            }
            if (!Schema::hasColumn('deposits','chanel')) {
                $table->string('chanel')->nullable();
            }
            if (!Schema::hasColumn('deposits','chanel_reference')) {
                $table->string('chanel_reference')->index()->nullable();
            }
            if (!Schema::hasColumn('deposits','chanel_comment')) {
                $table->string('chanel_comment')->nullable();
            }
            if (!Schema::hasColumn('deposits','sender_name')) {
                $table->longText('sender_name')->nullable();
            }
            if (!Schema::hasColumn('deposits','sender_bank_code')) {
                $table->string('sender_bank_code')->nullable();
            }
            if (!Schema::hasColumn('deposits','sender_account_number')) {
                $table->string('sender_account_number')->nullable();
            }
            if (!Schema::hasColumn('deposits','narration')) {
                $table->text('narration')->nullable();
            }
            if (!Schema::hasColumn('deposits','status')) {
                $table->string('status')->nullable(); // 1 = Completed, 2 = Pending, 0 = Rejected
            }
            if (!Schema::hasColumn('deposits','payment_status')) {
                $table->integer('payment_status')->nullable();
            }
            if (!Schema::hasColumn('deposits','meta')) {
                $table->json('meta')->nullable();
            }
            if (!Schema::hasColumn('deposits','callback_sent')) {
                $table->boolean('callback_sent')->default(false);
            }
            if (!Schema::hasColumn('deposits','callback_sent_at')) {
                $table->dateTime('callback_sent_at')->default(false);
            }
            if (!Schema::hasColumn('deposits','callback_attempts')) {
                $table->integer('callback_attempts')->default(0);
            }
            if (!Schema::hasColumn('deposits','type')) {
                $table->integer('type')->default(0);
            }
            if (!Schema::hasColumn('payouts','account_reference')) {
                $table->string('account_reference')->nullable();
            }
        });

        Schema::table('payouts', function (Blueprint $table) {
            if (!Schema::hasColumn('payouts','user_id')) {
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            }
            if (!Schema::hasColumn('payouts','user_bank_id')) {
                $table->foreignId('user_bank_id')->nullable();
            }
            if (!Schema::hasColumn('payouts','currency_id')) {
                $table->foreignId('currency_id')->nullable();
            }

            if (!Schema::hasColumn('payouts','reference')) {
                $table->string('reference', 50)->unique()->index('Index_1')->nullable();
            }
            if (!Schema::hasColumn('payouts','trx')) {
                $table->double('trx')->nullable();
            }
            if (!Schema::hasColumn('payouts','amount')) {
                $table->double('amount', 18, 2)->default(0);
            }
            if (!Schema::hasColumn('payouts','net_amount')) {
                $table->double('net_amount', 18, 2)->default(0);
            }
            if (!Schema::hasColumn('payouts','charge')) {
                $table->double('charge', 18, 2)->default(0);
            }
            if (!Schema::hasColumn('payouts','chanel_charge')) {
                $table->double('chanel_charge', 18, 2)->default(0);
            }
            if (!Schema::hasColumn('payouts','rate')) {
                $table->double('rate', 18, 2);
            }
            if (!Schema::hasColumn('payouts','recipient_name')) {
                $table->longText('recipient_name')->nullable();
            }
            if (!Schema::hasColumn('payouts','recipient_bank_code')) {
                $table->string('recipient_bank_code')->nullable();
            }
            if (!Schema::hasColumn('payouts','recipient_account_number')) {
                $table->string('recipient_account_number')->nullable();
            }
            if (!Schema::hasColumn('payouts','chanel')) {
                $table->string('chanel')->nullable();
            }
            if (!Schema::hasColumn('payouts','chanel_reference')) {
                $table->string('chanel_reference')->index()->nullable();
            }
            if (!Schema::hasColumn('payouts','chanel_comment')) {
                $table->string('chanel_comment')->nullable();
            }
            if (!Schema::hasColumn('payouts','batch_no')) {
                $table->string('batch_no')->nullable();
            }
            if (!Schema::hasColumn('payouts','session_id')) {
                $table->string('session_id')->nullable();
            }
            if (!Schema::hasColumn('payouts','is_reversed')) {
                $table->boolean('is_reversed')->default(false);
            }
            if (!Schema::hasColumn('payouts','is_processed')) {
                $table->boolean('is_processed')->default(false);
            }
            if (!Schema::hasColumn('payouts','narration')) {
                $table->text('narration')->nullable();
            }
            if (!Schema::hasColumn('payouts','customer_reference')) {
                $table->text('customer_reference')->nullable();
            }
            if (!Schema::hasColumn('payouts','comment')) {
                $table->text('comment')->nullable();
            }
            if (!Schema::hasColumn('payouts','status')) {
                $table->string('status')->default('pending');
            } // pending, completed, failed

            if (!Schema::hasColumn('payouts','callback_sent')) {
                $table->boolean('callback_sent')->default(false);
            }
            if (!Schema::hasColumn('payouts','callback_sent_at')) {
                $table->dateTime('callback_sent_at')->default(false);
            }
            if (!Schema::hasColumn('payouts','callback_attempts')) {
                $table->integer('callback_attempts')->default(0);
            }
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        //
    }
};
