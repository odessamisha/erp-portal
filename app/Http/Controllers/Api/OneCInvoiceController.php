<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Operation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Database\Eloquent\Builder;

class OneCInvoiceController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): JsonResponse
    {
        //
        $validator = Validator::make($request->all(), [
        
        'date_from' => ['nullable', 'date'],
        'date_to'   => ['nullable', 'date', 'after_or_equal:date_from'],
        'only_new'  => ['nullable', 'boolean'],
        'iban'      => ['required','string','max:34']
        
        ], [
        
        // Кастомные сообщения об ошибках (понятные для лога в 1С)
        'date_from.date'           => 'Неверный формат параметра date_from (ожидается YYYY-MM-DD)',
        'date_to.date'             => 'Неверный формат параметра date_to (ожидается YYYY-MM-DD)',
        'date_to.after_or_equal'   => 'Дата окончания не может быть меньше даты начала',
        'iban.required'            => 'Поле IBAN обязательно',
        'iban.max'                 => 'IBAN не больше 34 символов' 
        ]);

        if ($validator->fails()) {
            return response()->json([
            'status'  => 'error',
            'message' => $validator->errors()->first(), // Первая ошибка одной строкой для 1С
            'errors'  => $validator->errors(),          // Полный список ошибок по полям
            ], 422);
        }

        $validated = $validator->validated();
        
        $data = $request->all();
        \Log::info('Message is ', $data);



        $query = Operation::with(['client','operation_items','provider'])
            ->where('bas_status','ready_for_1c');

        if (!empty($validated['iban'])) {
            $query->whereHas('provider',function (Builder $query) use ($validated) {
                $query->where('iban', $validated['iban']);
            });
        }    
        
        $operations = $query->orderBy('id')->get();
        
        
        $data = $operations->map(function (Operation $operation) {
            return [
                'crm_id'  => (string) $operation->id,
                'date'    => $operation->created_at->format('Y-m-d\TH:i:s'),
                'comment' => $operation->operation_code ?? '',
                'invoice_num' => $operation->bas_invoice_number ??'',
                'client'  => [
                    'name'      => $operation->client->name,
                    'edrpou'    => $operation->client->bank_account ?? '',
                ],
                'items' => $operation->operation_items->map(function ($item) {
                    return [
                        'sku'              => $item->sku ?? '',
                        'name'             => $item->name,
                        'is_service'       => (bool) $item->is_service,
                        'qty'              => (float) $item->qty,
                        'price'            => (float) $item->price,
                        'vat_rate'         => (int) ($item->vat_rate ?? 20),
                    ];
                })->values(),
            ];
        })->values();            

        return response()->json([
            'status' => 'ok',
            'count'  => $data->count(),
            'data'   => $data,
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        //
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        //
    }
}
