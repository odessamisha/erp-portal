<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Auth;

use App\Models\Auto;

#[Signature('app:add-auto')]
#[Description('Command description')]
class addAuto extends Command
{
    /**
     * Execute the console command.
     */
    public function handle()
    {
        //
        for ($i = 1; $i <= 31; $i++) {
            Auto::create([
                'user_id' => 1,
                'name'  => 'Автомагистраль_'.$i,
                'imei' => '10008000'.str_pad($i, 2, '0', STR_PAD_LEFT),
                'tracker_supplier_id' => 43,
                'client_id' => 694,
                'server_id' => 4,
                'tarif_id' => 5,
                'sleep_tarif_id' => 3,
            ]);  
        }
    }
}
