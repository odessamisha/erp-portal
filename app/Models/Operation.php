<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Enums\MonthName;

class Operation extends Model
{
    protected $fillable = ['client_id','user_id','operation_flow','operation_type_id','operation_ts','operation_code',
                            'operation_ref','period_year','period_month','note','attachment','total','transaction_total', 
                            'linked_operation_id','provider_id','status','bas_status','bas_invoice_number',
                            'bas_invoice_date','synced_with_1c_at','active'];
    protected $casts = [
        'active' => 'boolean',
        'period_month' =>MonthName::class
    ];


    public function client(): BelongsTo{
        return $this->belongsTo(Client::class);
    }

    public function provider(): BelongsTo{
        return $this->belongsTo(Provider::class);
    }

    public function operation_type(): BelongsTo{
        return $this->belongsTo(OperationType::class);
    }

    public function operation_autos(): hasMany
    {
        return $this->hasMany(OperationAuto::class);
    }

    public function operation_items(): HasMany
    {
        return $this->hasMany(OperationItem::class);
    }

}
