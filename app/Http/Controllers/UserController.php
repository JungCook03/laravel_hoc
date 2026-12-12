<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateUserRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class UserController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(): View
    {
        $users = User::with('profile')->paginate(10);

        return view('users.index', compact('users'));
    }

    /**
     * Display the specified user and profile.
     */
    public function show(User $user): View
    {
        $user->load('profile')->loadCount('orders');

        return view('users.show', compact('user'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(User $user): View
    {
        $user->load('profile');

        return view('users.edit', compact('user'));
    }

    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        $user->update($request->only(['name', 'email', 'role', 'is_active']));

        $user->profile()->updateOrCreate(
            ['user_id' => $user->id],
            $request->only(['full_name', 'phone', 'gender', 'address', 'birthday'])
        );

        return redirect()->route('users.index')->with('success', 'User updated successfully');
    }
}
