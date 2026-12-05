<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['judul', 'deskripsi', 'instruktur_id'])]
class Course extends Model
{
    /**
     * Batasi hasil hanya pada kursus milik instruktur yang diberikan.
     */
    public function scopeForInstructor($query, string $idInstruktur): void
    {
        $query->where('instruktur_id', $idInstruktur);
    }
}
