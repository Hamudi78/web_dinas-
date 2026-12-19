<?php

namespace App\Enums;

enum PencairanStatus: string
{
    case Diajukan = 'diajukan';
    case Diverifikasi = 'diverifikasi';
    case Disetujui = 'disetujui';
    case Ditolak = 'ditolak';
    case Dicairkan = 'dicairkan';

    public function label(): string
    {
        return match ($this) {
            self::Diajukan => 'Diajukan',
            self::Diverifikasi => 'Diverifikasi',
            self::Disetujui => 'Disetujui',
            self::Ditolak => 'Ditolak',
            self::Dicairkan => 'Dicairkan',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Diajukan => 'bg-amber-50 text-amber-700 ring-amber-600/20',
            self::Diverifikasi => 'bg-indigo-50 text-indigo-700 ring-indigo-600/20',
            self::Disetujui => 'bg-sky-50 text-sky-700 ring-sky-600/20',
            self::Ditolak => 'bg-rose-50 text-rose-700 ring-rose-600/20',
            self::Dicairkan => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20',
        };
    }

    public function dotClasses(): string
    {
        return match ($this) {
            self::Diajukan => 'bg-amber-500',
            self::Diverifikasi => 'bg-indigo-500',
            self::Disetujui => 'bg-sky-500',
            self::Ditolak => 'bg-rose-500',
            self::Dicairkan => 'bg-emerald-500',
        };
    }

    public function barClasses(): string
    {
        return match ($this) {
            self::Diajukan => 'bg-amber-400',
            self::Diverifikasi => 'bg-indigo-400',
            self::Disetujui => 'bg-sky-400',
            self::Ditolak => 'bg-rose-400',
            self::Dicairkan => 'bg-emerald-500',
        };
    }
}
