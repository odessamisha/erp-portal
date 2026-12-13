<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Operation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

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
        
        //$query = Operation::with(['client'])
        //return "hell";
        $data = $request->all();
        \Log::info('Message status updated', $data);
        return response()->json([
            'status'  => 'all ok',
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
