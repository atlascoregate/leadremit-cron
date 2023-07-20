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
        Schema::create('call_back_logs', function (Blueprint $table) {
            $table->id();
            $table->string("user_id")->nullable();
            $table->string("reference")->nullable();
            $table->longText("request")->nullable();
            $table->longText("response")->nullable();
            $table->string('endpoint')->nullable();
            $table->boolean('delivery_status')->default(false);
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
        Schema::dropIfExists('callback_logs');
    }
};
