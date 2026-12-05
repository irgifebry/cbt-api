<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['judul', 'deskripsi', 'instruktur_id'])]
class Course extends Model
{
    /** Kursus memakai UUID sebagai primary key (migrasi 2026_12_04_000003). */
    use HasUuids;

    /**
     * Batasi hasil hanya pada kursus milik instruktur yang diberikan.
     */
    public function scopeForInstructor($query, string $idInstruktur): void
    {
        $query->where('instruktur_id', $idInstruktur);
    }
}
