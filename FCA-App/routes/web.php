<?php

use App\Http\Controllers\Admin\PaketController;
use App\Http\Controllers\Admin\PelangganController;

use App\Http\Controllers\AuthController;
use Illuminate\Support\Facades\Route;

use App\Http\Controllers\Admin\PembayaranController;
use App\Http\Controllers\Admin\TagihanController;

use App\Http\Controllers\Admin\MatriksPembayaranController;
use App\Http\Controllers\Admin\PengingatController;

use App\Http\Controllers\Pelanggan\DashboardController as PelangganDashboardController;

Route::get("/", function () {
    return redirect()->route("login");
});


// Autentikasi
Route::get("/login", [AuthController::class, "showLoginForm"])->name("login");
Route::post("/login", [AuthController::class, "login"])
    ->middleware("throttle:10,1") // Batasi percobaan login max 10x per menit
    ->name("login.process");
Route::post("/logout", [AuthController::class, "logout"])
    ->middleware("auth")
    ->name("logout");


// Route khusus Admin
Route::middleware(["auth", "role:admin"])
    ->prefix("admin")
    ->name("admin.")
    ->group(function () {
        Route::get("/dashboard", function () {
            return "Halo Admin: " . auth()->user()->nama;
        })->name("dashboard");

        // CRUD Paket
        Route::resource("paket", PaketController::class)
            ->except(["show"]);

        // CRUD Pelanggan + Toggle Status
        Route::resource("pelanggan", PelangganController::class)
            ->except(["show", "destroy"]);
        Route::patch("pelanggan/{pelanggan}/toggle-status", [PelangganController::class, "toggleStatus"])
            ->name("pelanggan.toggle-status");


        // Di dalam Route::middleware(["auth", "role:admin"])->prefix("admin")->name("admin.")->group(...)
        Route::get("/tagihan", [TagihanController::class, "index"])
            ->name("tagihan.index");
        Route::post("/tagihan/generate", [TagihanController::class, "generate"])
            ->name("tagihan.generate");
        Route::get("/tagihan/{tagihan}", [TagihanController::class, "show"])
            ->name("tagihan.show");

        Route::post("/tagihan/{tagihan}/pembayaran", [PembayaranController::class, "store"])
            ->name("pembayaran.store");
        Route::patch("/pembayaran/{pembayaran}/batal", [PembayaranController::class, "batal"])
            ->name("pembayaran.batal");


        Route::get("/matriks", [MatriksPembayaranController::class, "index"])
            ->name("matriks.index");

        Route::get("/pengingat", [PengingatController::class, "index"])
            ->name("pengingat.index");
        Route::post("/pengingat/{tagihan}/kirim", [PengingatController::class, "kirim"])
            ->name("pengingat.kirim");
    });


// Route khusus Pelanggan
Route::middleware(["auth", "role:pelanggan"])
    ->prefix("pelanggan")
    ->name("pelanggan.")
    ->group(function () {
        Route::get("/dashboard", [PelangganDashboardController::class, "index"])
            ->name("dashboard");
        Route::get("/tagihan/{tagihan}", [PelangganDashboardController::class, "show"])
            ->name("tagihan.show");
    });


// Registrasi Mandiri Pelanggan
Route::get("/register", [AuthController::class, "showRegisterForm"])
    ->name("register");
Route::post("/register", [AuthController::class, "register"])
    ->middleware("throttle:10,1") // Cegah spam tebak-tebakan nomor HP
    ->name("register.process");
