<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class UserController extends Controller
{
    public function index()
    {
        $users = User::with('role')->get();
        return response()->json($users);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'email' => 'required|email|max:100|unique:users,email',
            'password' => 'required|string|min:8|max:100',
            'role_id' => 'required|exists:roles,role_id',
        ]);

        $user = User::create([
            'name' => trim($validated['name']),
            'email' => strtolower(trim($validated['email'])),
            'password' => Hash::make($validated['password']),
            'role_id' => $validated['role_id'],
        ]);

        return response()->json($user->load('role'), 201);
    }

    public function show(string $id)
    {
        $user = User::with('role')->findOrFail($id);
        return response()->json($user);
    }

    public function update(Request $request, string $id)
    {
        $user = User::with('role')->findOrFail($id);

        $validated = $request->validate([
            'name' => 'sometimes|required|string|max:100',
            'email' => 'sometimes|required|email|max:100|unique:users,email,' . $id . ',user_id',
            'password' => 'sometimes|nullable|string|min:8|max:100',
            'role_id' => 'sometimes|required|exists:roles,role_id',
        ]);

        if (!empty($validated['password'])) {
            $validated['password'] = Hash::make($validated['password']);
        } else {
            unset($validated['password']);
        }

        if (isset($validated['email'])) {
            $validated['email'] = strtolower(trim($validated['email']));
        }

        $user->update($validated);

        return response()->json($user->fresh('role'));
    }

    public function destroy(Request $request, string $id)
    {
        if ((int) $request->user()?->user_id === (int) $id) {
            return response()->json([
                'message' => 'Anda tidak dapat menghapus akun yang sedang digunakan login.',
            ], 422);
        }

        $user = User::find($id);
        if (!$user) {
            return response()->json([
                'message' => 'User not found',
            ], 404);
        }

        try {
            $user->delete();
            return response()->json([
                'message' => 'User deleted successfully',
            ]);
        } catch (QueryException $e) {
            return response()->json([
                'message' => 'Pengguna tidak dapat dihapus karena masih memiliki data acara atau pendaftaran aktif.',
            ], 422);
        }
    }
}