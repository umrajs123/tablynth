<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BillingController extends Controller
{
    public function index(): View
    {
        return view('bills', ['tables' => DB::table('dining_tables')->orderBy('number')->get()]);
    }

    public function show(string $table): View
    {
        abort_unless(DB::table('dining_tables')->where('number', $table)->exists(), 404);
        $orders = DB::table('orders')->where('table_number', $table)->whereNull('bill_id')->where('paid', false)->orderBy('created_at')->get();

        return view('bill', ['table' => $table, 'orders' => $orders, 'receipts' => DB::table('bills')->where('table_number', $table)->latest()->limit(10)->get()]);
    }

    public function close(Request $request, string $table): RedirectResponse
    {
        $data = $request->validate(['cash_received' => 'required|integer|min:0|max:99999999', 'tax_percent' => 'required|numeric|min:0|max:100', 'service_percent' => 'required|numeric|min:0|max:100']);
        $billId = DB::transaction(function () use ($data, $table, $request) {
            abort_unless(DB::table('dining_tables')->where('number', $table)->exists(), 404);
            DB::table('dining_tables')->where('number', $table)->lockForUpdate()->first();
            $orders = DB::table('orders')->where('table_number', $table)->whereNull('bill_id')->where('paid', false)->lockForUpdate()->get();
            if ($orders->isEmpty()) {
                throw ValidationException::withMessages(['table' => 'No open orders to bill.']);
            }
            $subtotal = $orders->sum('total');
            $tax = (int) round($subtotal * $data['tax_percent'] / 100);
            $service = (int) round($subtotal * $data['service_percent'] / 100);
            $total = $subtotal + $tax + $service;
            if ($data['cash_received'] < $total) {
                throw ValidationException::withMessages(['cash_received' => 'Cash received is less than the total bill.']);
            }
            $items = $orders->flatMap(fn ($order) => json_decode($order->items, true))->values()->all();
            $id = DB::table('bills')->insertGetId(['table_number' => $table, 'items' => json_encode($items), 'order_ids' => json_encode($orders->pluck('id')->all()), 'subtotal' => $subtotal, 'tax' => $tax, 'service_charge' => $service, 'total' => $total, 'cash_received' => $data['cash_received'], 'change_due' => $data['cash_received'] - $total, 'closed_by' => $request->user()->id, 'created_at' => now(), 'updated_at' => now()]);
            DB::table('orders')->whereIn('id', $orders->pluck('id'))->update(['bill_id' => $id, 'paid' => true, 'updated_at' => now()]);

            return $id;
        });

        return redirect()->route('bills.receipt', $billId);
    }

    public function receipt(int $bill): View
    {
        $record = DB::table('bills')->where('id', $bill)->first();
        abort_unless($record, 404);

        return view('receipt', ['bill' => $record, 'items' => json_decode($record->items, true)]);
    }
}
