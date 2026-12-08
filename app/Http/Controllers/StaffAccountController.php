<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class StaffAccountController extends Controller
{
    public function edit(User $member): View
    {
        return view('staff', ['staff' => User::orderBy('name')->get(), 'editing' => $member]);
    }

    public function update(Request $request, User $member): RedirectResponse
    {
        $data = $request->validate(['name' => 'required|string|max:100', 'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($member->id)], 'role' => ['required', Rule::in($member->role === 'owner' ? ['owner'] : ['manager', 'cashier', 'kitchen'])], 'password' => 'nullable|string|min:12|confirmed']);
        if (empty($data['password'])) {
            unset($data['password']);
        }
        DB::transaction(function () use ($data, $member, $request) {
            $member->fill($data);
            if ($member->isDirty(['password', 'role', 'email'])) {
                $member->setRememberToken(Str::random(60));
                $sessions = DB::table('sessions')->where('user_id', $member->id);
                if ($member->id === $request->user()->id) {
                    $sessions->where('id', '!=', $request->session()->getId());
                }
                $sessions->delete();
            }
            $member->save();
        });

        return redirect('/manager/staff')->with('success', 'Staff account updated.');
    }

    public function destroy(Request $request, User $member): RedirectResponse
    {
        if ($member->role === 'owner' || $member->id === $request->user()->id) {
            return back()->withErrors(['account' => 'Owner and signed-in accounts cannot be deleted.']);
        }
        DB::transaction(function () use ($member) {
            DB::table('sessions')->where('user_id', $member->id)->delete();
            $member->delete();
        });

        return redirect('/manager/staff')->with('success', 'Staff account deleted.');
    }
}
