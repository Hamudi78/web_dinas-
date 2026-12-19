<?php

namespace App\Enums;

enum UserRole: string
{
    case Admin = 'admin';
    case Bendahara = 'bendahara';
    case KepalaDinas = 'kepala_dinas';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Administrator',
            self::Bendahara => 'Bendahara Keuangan',
            self::KepalaDinas => 'Kepala Dinas',
        };
    }

    public function shortLabel(): string
    {
        return match ($this) {
            self::Admin => 'Admin',
            self::Bendahara => 'Bendahara',
            self::KepalaDinas => 'Kepala Dinas',
        };
    }
}
