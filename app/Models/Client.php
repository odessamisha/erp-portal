<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;

class Client extends Model
{
    use HasFactory, Notifiable;

    protected $fillable = ['name','username','client_type','payroll_type','server_id','provider_id','manager_id','city_id','address',
            'contact_name','contact_phone','contract_number','contract_date','exchange_id','exchange_data',
            'buhgalter_name','buhgalter_phone','buhgalter_email','bank_account','delivery_address','balance','credit_balance','user_id',
            'is_active','is_locked','block_date','other','search_phrases','contact_additional_info','call_date','telegram_chat_id'];

    protected $casts = [
        'is_active' => 'boolean',
        'is_locked' => 'boolean',
        'block_date' => 'date',
        'call_date' => 'date'
        ];

    public function autos(): HasMany
    {
        return $this->hasMany(Auto::class);
    }

    public function client_messages(): HasMany
    {
        return $this->hasMany(ClientMessage::class);
    }

    public function client_events(): HasMany
    {
        return $this->hasMany(ClientEvent::class);
    }

    public function server(): BelongsTo
    {
        return $this->belongsTo(Server::class);
    }

    public function provider(): BelongsTo
    {
        return $this->belongsTo(Provider::class);
    }

    public function manager(): BelongsTo
    {
        return $this->belongsTo(Manager::class);
    }

    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class);
    }

    public function exchange(): BelongsTo
    {
        return $this->belongsTo(Exchange::class);
    }

    public function operations(): hasMany
    {
        return $this->hasMany(Operation::class);
    }

    public function payrolls(): hasMany
    {
        return $this->hasMany(Operation::class)->where('operation_flow','payroll');
    }

    public function incomings(): hasMany
    {
        return $this->hasMany(Operation::class)->where('operation_flow','incoming');
    }

    protected static function booted(): void
    {
        static::creating(function (Client $client) {
            if (empty($client->access_token)) {
                $client->access_token = Str::random(20);
            }
        });
    }

    public function handleCreditLimit()
    {
        // Пересчитываем кредитный лимит клиента на основе его 2 последних операций
        $newCreditLimit = $this->operations()
            ->orderBy('created_at', 'desc')
            ->where('operation_type_id', 1)
            ->take(2)->sum('total');
            
        //количество операций за последние 2 месяца
        $colOperations = $this->operations()
            ->orderBy('created_at', 'desc')
            ->where('operation_type_id', 1)
            ->take(2)
            ->count();    
        //если операций меньше 2, то удваиваем кредитный лимит  
        if ($colOperations < 2) {
            $newCreditLimit = 2*$newCreditLimit;
        }
        $this->credit_balance = $newCreditLimit;
        $this->save();
    }


}
