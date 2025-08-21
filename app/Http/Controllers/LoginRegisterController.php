<?php

namespace App\Http\Controllers;

use App\Models\Admin;
use App\response;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Auth;

class LoginRegisterController extends Controller
{
    use response;
    public function createregister()
    {
        return view('register');
    }

    public function register_error(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:admin,email',
            'password' => 'required|min:8'
        ]);

        if ($validator->fails()) {
            return $this->validatorerror($validator->errors(),422);
        }

        Admin::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password)
        ]);

        return $this->success('Registered successfully! Please login.');

    }

    public function createlogin()
    {
        return view('login');
    }

    public function login_error(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|email',
            'password' => 'required|min:8'
        ]);

        if ($validator->fails()) {
            return $this->validatorerror($validator->errors(),422);
        }
        $credentials = $request->only('email', 'password');

        if (Auth::guard('admin')->attempt($credentials)) {
            return redirect()->route('dashboard');
        }
        return $this->error(['Invalid email or password'], 401);
    }

    public function logout(Request $request)
    {
        Auth::guard('admin')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('success', 'Logged out successfully.');
    }

}