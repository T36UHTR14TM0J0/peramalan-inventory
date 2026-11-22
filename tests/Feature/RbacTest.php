<?php

use App\Models\ActivityLog;
use App\Models\Menu;
use App\Models\Role;
use App\Models\User;
use App\Services\ActivityLogger;

test('rbac seeder menyediakan tiga role utama', function () {
    expect(Role::where('nama_role', 'Owner')->exists())->toBeTrue()
        ->and(Role::where('nama_role', 'Admin Pusat')->exists())->toBeTrue()
        ->and(Role::where('nama_role', 'Karyawan Cabang')->exists())->toBeTrue();
});

test('user memiliki relasi role dan permission yang dapat dicek', function () {
    $admin = User::where('email', 'admin@wijaya.test')->first();
    expect($admin)->not->toBeNull()
        ->and($admin->hasRole('Admin Pusat'))->toBeTrue()
        ->and($admin->hasRole('Owner'))->toBeFalse()
        ->and($admin->hasPermission('voucher.create'))->toBeTrue();

    $karyawan = User::where('email', 'karyawan1@wijaya.test')->first();
    expect($karyawan)->not->toBeNull()
        ->and($karyawan->hasRole('Karyawan Cabang'))->toBeTrue()
        ->and($karyawan->cabang)->not->toBeNull()
        ->and($karyawan->hasPermission('distribusi.ajukan'))->toBeTrue()
        ->and($karyawan->hasPermission('voucher.create'))->toBeFalse();
});

test('menu tree dapat diambil berdasarkan hierarki dan role', function () {
    $topMenus = Menu::topLevel()->with('children', 'roles')->get();
    expect($topMenus)->not->toBeEmpty();

    $masterData = $topMenus->firstWhere('nama_menu', 'Master Data');
    expect($masterData)->not->toBeNull()
        ->and($masterData->children->count())->toBeGreaterThan(0);
});

test('activity logger mencatat log ke database dengan benar', function () {
    $admin = User::where('email', 'admin@wijaya.test')->first();

    $log = ActivityLogger::log(
        modul: 'Auth',
        aksi: 'LOGIN',
        deskripsi: 'User berhasil login ke sistem',
        perubahan: ['ip' => '127.0.0.1'],
        userId: $admin->id
    );

    expect($log)->toBeInstanceOf(ActivityLog::class)
        ->and(ActivityLog::where('id', $log->id)->exists())->toBeTrue()
        ->and($log->modul)->toBe('Auth')
        ->and($log->aksi)->toBe('LOGIN')
        ->and($log->user_id)->toBe($admin->id);
});
