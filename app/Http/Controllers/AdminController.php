<?php

namespace App\Http\Controllers;

// use App\Http\Controllers\auth;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class AdminController extends Controller
{
    public function AdminLogout(Request $request)
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect('/login');
    }

    // End Method

    public function AdminProfile()
    {
        $profileData = Auth::user();

        return view('admin.admin_profile', compact('profileData'));
    }

    // End Method\

    public function ProfileStore(Request $request)
    {

        $id = Auth::user()->id;
        $data = User::find($id);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', Rule::unique(User::class)->ignore($id)],
            'phone' => ['nullable', 'string', 'max:20'],
            'address' => ['nullable', 'string', 'max:500'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $data->name = $validated['name'];
        $data->email = $validated['email'];
        $data->phone = $validated['phone'] ?? null;
        $data->address = $validated['address'] ?? null;

        $oldPhotoPath = $data->photo;

        if ($request->hasFile('photo')) {
            $file = $request->file('photo');
            // Nama file dibuat server (acak + ekstensi dari isi file), bukan dari nama kiriman pengguna.
            $filename = $file->hashName();
            $file->move(public_path('upload/user_images'), $filename);
            $data->photo = $filename;

            if ($oldPhotoPath && $oldPhotoPath !== $filename) {
                $this->deleteOldImage($oldPhotoPath);
            }
        }

        $data->save();

        $notification = [
            'message' => 'Profile Updated Successfully',
            'alert-type' => 'success',
        ];

        return redirect()->back()->with($notification);
    }

    // End Method

    private function deleteOldImage(string $oldPhotoPath): void
    {
        $fullPath = public_path('upload/user_images/'.$oldPhotoPath);
        if (file_exists($fullPath)) {
            unlink($fullPath);
        }
    }

    public function PasswordUpdate(Request $request)
    {
        $user = Auth::user();
        $request->validate([
            'old_password' => 'required',
            'new_password' => ['required', 'confirmed', Password::defaults()],
        ]);

        if (! Hash::check($request->old_password, $user->password)) {
            $notification = [
                'message' => 'Old Password does not match!',
                'alert-type' => 'error',
            ];

            return back()->with($notification);
        }

        User::whereId($user->id)->update([
            'password' => Hash::make($request->new_password),
        ]);

        Auth::logout();

        $notification = [
            'message' => 'Password Updated Successfully',
            'alert-type' => 'success',
        ];

        return redirect()->route('login')->with($notification);
    }

    // End Private Method

}
