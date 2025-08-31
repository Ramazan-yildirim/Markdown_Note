<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\KullaniciGiris;

class Not extends Model
{
    use HasFactory;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'notlar';

    /**
     * Mass assignable attributes.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'user_id',
        'title',
        'markdown_content',
    ];

    /**
     * Get the kullanici that owns the note.
     */
    public function kullanici()
    {
        return $this->belongsTo(KullaniciGiris::class, 'user_id');
    }
}
