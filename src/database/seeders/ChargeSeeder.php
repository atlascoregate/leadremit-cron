<?php

namespace Database\Seeders;


use App\Enum\TransactionType;
use App\Models\Charge;
use Illuminate\Database\Seeder;

class ChargeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
       $tnxs = TransactionType::types();

       foreach($tnxs as $tnx){
            $ch = new Charge();
            $ch->user_id = 1;
            $ch->transaction_type = $tnx;
            $ch->charge = 10;
            $ch->save();

            $ch = new Charge();
            $ch->user_id = 1;
            $ch->transaction_type = $tnx;
            $ch->charge = 10;
            $ch->save();
       }
    }
}
