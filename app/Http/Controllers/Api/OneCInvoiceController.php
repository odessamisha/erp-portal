<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Operation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Database\Eloquent\Builder;
use Carbon\Carbon;

class OneCInvoiceController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    /**
     * Выгрузка счетов для внешней обработки 1С / BAS (без пагинации)
     * GET /api/1c/invoices?date_from=2026-12-01&date_to=2026-12-13&only_new=1&iban=UA...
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

        if ($request->boolean('only_new', false)) {
            $query->whereNull('bas_invoice_number');
        }

        if (!empty($validated['date_from'])) {
            $query->where('operation_ts', '>=', Carbon::parse($validated['date_from'])->startOfDay());
        }

        if (!empty($validated['date_to'])) {
            $query->where('operation_ts', '<=', Carbon::parse($validated['date_to'])->endOfDay());
        }
        
        $operations = $query->orderBy('id')->get();
        
        
        $data = $operations->map(function (Operation $operation) {
            return [
                'crm_id'  => (string) $operation->id,
                'date'    => $operation->created_at->format('Y-m-d\TH:i:s'),
                'comment' => $operation->operation_code ?? '',
                //'invoice_num' => $operation->bas_invoice_number ??'',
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
     * Подтверждение загрузки от 1С (сохраняем номер и дату счета BAS в Laravel)
     * POST /api/1c/invoices/ack
     */
    public function acknowledge(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'crm_id'             => ['required', 'integer', 'exists:operations,id'],
            'bas_invoice_number' => ['required', 'string', 'max:50'],
            'bas_invoice_date'   => ['nullable', 'date'],
        ], [
            'crm_id.required'             => 'Не передан ID счета (crm_id)',
            'crm_id.exists'               => 'Счет с указанным crm_id не найден в CRM',
            'bas_invoice_number.required' => 'Не передан номер счета BAS (bas_invoice_number)',
            'bas_invoice_date.date'       => 'Неверный формат даты счета BAS (ожидается YYYY-MM-DD)',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status'  => 'error',
                'message' => $validator->errors()->first(),
                'errors'  => $validator->errors(),
            ], 422);
        }

        $validated = $validator->validated();
        
        $data = $request->all();
        \Log::info('Message is ', $data);

        $operation = Operation::findOrFail($validated['crm_id']);
        $operation->update([
            'bas_invoice_number' => $validated['bas_invoice_number'],
            'bas_invoice_date'   => $validated['bas_invoice_date'] ?? null,
            'synced_with_1c_at'  => now(),
            'bas_status' => 'synced_with_1c',
        ]);

        return response()->json([
            'status'  => 'ok',
            'message' => 'Operation marked as synced',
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
