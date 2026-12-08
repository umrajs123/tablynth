<?php

use App\Http\Controllers\BillingController;
use App\Http\Controllers\StaffAccountController;
use App\Http\Controllers\TableQrController;
use App\Http\Middleware\StaffPermissions;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

Route::get('/', fn () => view('home'));
Route::get('/menu/{table}', function (string $table) {
    abort_unless(DB::table('dining_tables')->where('number', $table)->where('active', true)->exists(), 404);

    return view('restaurant', ['screen' => 'menu', 'table' => $table]);
});
Route::get('/login', fn () => view('login'))->name('login');
Route::post('/login', function (Request $request) {
    $credentials = $request->validate(['email' => 'required|email', 'password' => 'required|string']);
    if (! Auth::attempt($credentials)) {
        return back()->withErrors(['email' => 'Invalid credentials.']);
    }
    $request->session()->regenerate();

    $request->session()->forget('url.intended');

    return redirect($request->user()->role === 'kitchen' ? '/kitchen' : '/manager');
});
Route::post('/logout', function (Request $request) {
    Auth::logout();
    $request->session()->invalidate();
    $request->session()->regenerateToken();

    return redirect('/login');
});
Route::middleware(['auth', StaffPermissions::class])->group(function () {
    Route::get('/manager/tables/print/{id?}', [TableQrController::class, 'index'])->name('tables.print');
    Route::get('/manager/tables', fn () => view('tables', ['tables' => DB::table('dining_tables')->orderBy('number')->get()]));
    Route::post('/manager/tables', function (Request $request) {
        $data = $request->validate(['number' => 'required|string|max:20|regex:/^[A-Za-z0-9-]+$/|unique:dining_tables,number', 'seats' => 'required|integer|min:1|max:100']);
        DB::table('dining_tables')->insert([...$data, 'active' => true, 'created_at' => now(), 'updated_at' => now()]);

        return redirect('/manager/tables')->with('success', 'Table created.');
    });
    Route::patch('/manager/tables/{id}', function (Request $request, int $id) {
        $data = $request->validate(['active' => 'required|boolean']);
        DB::table('dining_tables')->where('id', $id)->update([...$data, 'updated_at' => now()]);

        return redirect('/manager/tables')->with('success', 'Table updated.');
    });
    Route::get('/kitchen', fn () => view('restaurant', ['screen' => 'kitchen', 'table' => '07']));
    Route::get('/manager', fn () => view('manager'));
    Route::get('/manager/bills', [BillingController::class, 'index'])->name('bills.index');
    Route::get('/manager/bills/{table}', [BillingController::class, 'show'])->name('bills.show');
    Route::post('/manager/bills/{table}/close', [BillingController::class, 'close'])->name('bills.close');
    Route::get('/manager/receipts/{bill}', [BillingController::class, 'receipt'])->name('bills.receipt');
    Route::get('/manager/staff', fn () => view('staff', ['staff' => User::orderBy('name')->get()]));
    Route::get('/manager/staff/{member}/edit', [StaffAccountController::class, 'edit'])->name('staff.edit');
    Route::patch('/manager/staff/{member}', [StaffAccountController::class, 'update'])->name('staff.update');
    Route::delete('/manager/staff/{member}', [StaffAccountController::class, 'destroy'])->name('staff.destroy');
    Route::post('/manager/staff', function (Request $request) {
        $data = $request->validate(['name' => 'required|string|max:100', 'email' => 'required|email|unique:users,email', 'password' => 'required|string|min:12|confirmed', 'role' => 'required|in:manager,cashier,kitchen']);
        User::create($data);

        return redirect('/manager/staff')->with('success', 'Staff account created.');
    });
    Route::get('/manager/menu', fn () => view('menu-editor', ['items' => DB::table('menu_items')->orderBy('category')->orderBy('name')->get()]));
    Route::post('/manager/menu', function (Request $request) {
        $data = $request->validate(['name' => 'required|string|max:150', 'category' => 'required|string|max:50', 'description' => 'nullable|string|max:500', 'price' => 'required|integer|min:0|max:999999', 'photo' => 'nullable|url|max:1000']);
        DB::table('menu_items')->insert([...$data, 'available' => true, 'created_at' => now(), 'updated_at' => now()]);

        return redirect('/manager/menu')->with('success', 'Dish added.');
    });
    Route::patch('/manager/menu/{id}', function (Request $request, int $id) {
        $data = $request->validate(['name' => 'required|string|max:150', 'category' => 'required|string|max:50', 'description' => 'nullable|string|max:500', 'price' => 'required|integer|min:0|max:999999', 'photo' => 'nullable|url|max:1000', 'available' => 'required|boolean']);
        DB::table('menu_items')->where('id', $id)->update([...$data, 'updated_at' => now()]);

        return redirect('/manager/menu')->with('success', 'Dish updated.');
    });
});
Route::get('/api/menu', fn () => DB::table('menu_items')->orderBy('category')->orderBy('name')->get());
Route::middleware(['auth', StaffPermissions::class])->get('/api/orders', fn () => DB::table('orders')->orderByDesc('id')->limit(100)->get()->map(function ($order) {
    $order->items = json_decode($order->items, true);

    return $order;
}));
Route::get('/api/order-status/{token}', function (string $token) {
    $order = DB::table('orders')->where('guest_token', $token)->first(['id', 'table_number', 'status', 'created_at']);

    return $order ? response()->json($order) : response()->json(['message' => 'Order not found'], 404);
});
Route::post('/api/orders', function (Request $request) {
    $data = $request->validate(['table' => 'required|string|max:20', 'items' => 'required|array|min:1', 'items.*.id' => 'required|integer', 'items.*.quantity' => 'required|integer|min:1|max:50']);
    if (! DB::table('dining_tables')->where('number', $data['table'])->where('active', true)->exists()) {
        return response()->json(['message' => 'This table is not accepting orders.'], 422);
    }
    $ids = collect($data['items'])->pluck('id');
    $menu = DB::table('menu_items')->whereIn('id', $ids)->where('available', true)->get()->keyBy('id');
    $lines = [];
    $total = 0;
    foreach ($data['items'] as $item) {
        $dish = $menu->get($item['id']);
        if (! $dish) {
            return response()->json(['message' => 'An item is unavailable. Refresh the menu.'], 422);
        }
        $lines[] = ['name' => $dish->name, 'quantity' => $item['quantity'], 'price' => $dish->price];
        $total += $dish->price * $item['quantity'];
    }
    $guestToken = Str::random(48);
    $id = DB::table('orders')->insertGetId(['guest_token' => $guestToken, 'table_number' => $data['table'], 'items' => json_encode($lines), 'total' => $total, 'status' => 'new', 'paid' => false, 'created_at' => now(), 'updated_at' => now()]);

    return response()->json(['id' => $id, 'token' => $guestToken, 'message' => 'Order sent to kitchen'], 201);
});
Route::middleware(['auth', StaffPermissions::class])->patch('/api/orders/{id}', function (Request $request, int $id) {
    $data = $request->validate(['status' => 'required|in:new,preparing,ready,served']);
    DB::table('orders')->where('id', $id)->update([...$data, 'updated_at' => now()]);

    return response()->json(['ok' => true]);
});
Route::middleware(['auth', StaffPermissions::class])->patch('/api/menu/{id}', function (Request $request, int $id) {
    $data = $request->validate(['available' => 'required|boolean']);
    DB::table('menu_items')->where('id', $id)->update($data);

    return response()->json(['ok' => true]);
});
