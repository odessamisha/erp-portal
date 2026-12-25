<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Enums\EventType;

class ClientEvent extends Model
{
    protected $fillable = ['client_id','event_type','status','reminder_date','reminded_at','closed_at','event_description'];
    protected $casts = [
        'event_type' => EventType::class,
        'reminded_at' => 'datetime'
    ];

    public function client()
    {
        return $this->belongsTo(Client::class);
    }


}
