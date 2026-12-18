<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PayLoad extends Model
{
    //
    protected $fillable = ['provider_id','name','load_date','qty','suma'];
    protected $casts = [
        'load_date' => 'date'        
    ];
    
    public function provider(): BelongsTo{
        return $this->belongsTo(Provider::class);
    }
}
