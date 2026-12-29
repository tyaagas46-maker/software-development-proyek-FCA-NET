<?php

namespace App\Http\Controllers;

use App\Models\Pelanggan;
use App\Models\User;
use App\Support\PhoneHelper;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLoginForm(): View|RedirectResponse
    {
        if (Auth::check()) {
            return $this->redirectBasedOnRole(Auth::user()->role);
        }

        return view("auth.login");
    }

    public function login(Request $request): RedirectResponse
    {
        if (Auth::check()) {
            return $this->redirectBasedOnRole(Auth::user()->role);
        }

        $validated = $request->validate([
            "username" => ["required", "string"],
            "password" => ["required", "string"],
        ], [
            "username.required" => "Username atau nomor HP wajib diisi.",
            "password.required" => "Kata sandi wajib diisi.",
        ]);

        $username = PhoneHelper::normalizeLoginIdentifier($validated["username"]);
        $remember = $request->boolean("remember");

        if (Auth::attempt(["username" => $username, "password" => $validated["password"]], $remember)) {
            $request->session()->regenerate(); // Cegah session fixation

            return $this->redirectBasedOnRole(Auth::user()->role);
        }

        return back()
            ->withErrors([
                "username" => "Username, nomor HP, atau kata sandi salah.",
            ])
            ->onlyInput("username");
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route("login")
            ->with("status", "Anda berhasil keluar.");
    }

    private function redirectBasedOnRole(string $role): RedirectResponse
    {
        return $role === "admin"
            ? redirect()->route("admin.dashboard")
            : redirect()->route("pelanggan.dashboard");
    }

    public function showRegisterForm(): View|RedirectResponse
    {
        if (Auth::check()) {
            return $this->redirectBasedOnRole(Auth::user()->role);
        }

        return view("auth.register");
    }

    public function register(Request $request): RedirectResponse
    {
        if (Auth::check()) {
            return $this->redirectBasedOnRole(Auth::user()->role);
        }

        // Normalisasi nomor HP dan kode aktivasi sebelum validasi & pencocokan ke database
        $request->merge([
            "no_hp" => PhoneHelper::normalizeLoginIdentifier((string) $request->input("no_hp", "")),
            "kode_aktivasi" => strtoupper(trim((string) $request->input("kode_aktivasi", ""))),
        ]);

        $validated = $request->validate([
            "no_hp" => ["required", "string", "regex:/^08[0-9]{7,13}$/"],
            "kode_aktivasi" => ["required", "string", "min:4", "max:20"],
            "password" => ["required", "string", "min:6", "confirmed"],
        ], [
            "no_hp.required" => "Nomor HP wajib diisi.",
            "no_hp.regex" => "Format nomor HP tidak valid (contoh: 081234567890).",
            "kode_aktivasi.required" => "Kode aktivasi wajib diisi. Minta kode dari pengelola FCA Net.",
            "kode_aktivasi.min" => "Kode aktivasi minimal 4 karakter.",
            "kode_aktivasi.max" => "Kode aktivasi maksimal 20 karakter.",
            "password.required" => "Kata sandi wajib diisi.",
            "password.min" => "Kata sandi minimal 6 karakter.",
            "password.confirmed" => "Konfirmasi kata sandi tidak cocok.",
        ]);

        $user = DB::transaction(function () use ($validated) {
            // lockForUpdate() mencegah pendaftaran ganda jika tombol diklik 2x bersamaan
            $pelanggan = Pelanggan::where("no_hp", $validated["no_hp"])
                ->lockForUpdate()
                ->first();

            // Gunakan pesan yang sama untuk semua kegagalan agar tidak membocorkan
            // apakah suatu nomor HP terdaftar, nonaktif, atau kode aktivasinya salah.
            $kodeValid = $pelanggan
                && filled($pelanggan->kode_aktivasi)
                && hash_equals(strtoupper($pelanggan->kode_aktivasi), $validated["kode_aktivasi"]);

            if (
                ! $pelanggan
                || $pelanggan->status !== "aktif"
                || $pelanggan->id_user !== null
                || ! $kodeValid
                || User::where("username", $validated["no_hp"])->exists()
            ) {
                throw ValidationException::withMessages([
                    "no_hp" => "Nomor HP atau kode aktivasi tidak valid.",
                ]);
            }

            $user = User::create([
                // Gunakan nama resmi dari data pelanggan agar konsisten dengan catatan admin
                "nama" => $pelanggan->nama,
                "username" => $validated["no_hp"],
                "password" => Hash::make($validated["password"]),
                "role" => "pelanggan",
            ]);

            // Tautkan akun user baru & hanguskan kode aktivasi (sekali pakai)
            $pelanggan->update([
                "id_user" => $user->id,
                "kode_aktivasi" => null,
            ]);

            return $user;
        });

        // Otomatis login setelah registrasi berhasil
        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route("pelanggan.dashboard")
            ->with("success", "Pendaftaran berhasil! Akun Anda sudah terhubung dengan data pelanggan.");
    }
}