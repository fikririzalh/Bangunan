<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(): View
    {
        $users = User::orderBy('name')->get();

        return view('admin.users.index', compact('users'));
    }

    public function create(): View
    {
        return view('admin.users.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', Rule::unique(User::class)],
            'phone' => ['nullable', 'string', 'max:20'],
            'role' => ['required', Rule::in([User::ROLE_PEMILIK, User::ROLE_KASIR])],
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        $user = new User;
        $user->name = $validated['name'];
        $user->email = $validated['email'];
        $user->phone = $validated['phone'] ?? null;
        $user->password = $validated['password'];

        // role tidak ada di $fillable, jadi diisi di sini secara sadar.
        $user->role = $validated['role'];

        // Akun dibuat langsung oleh pemilik di toko, jadi dianggap sudah
        // terverifikasi. Berjaga-jaga kalau verifikasi email diaktifkan
        // nanti, supaya akun baru tidak tertahan di middleware 'verified'.
        $user->email_verified_at = now();

        $user->save();

        $notification = [
            'message' => 'Pengguna berhasil ditambahkan',
            'alert-type' => 'success',
        ];

        return redirect()->route('admin.users.index')->with($notification);
    }
}
