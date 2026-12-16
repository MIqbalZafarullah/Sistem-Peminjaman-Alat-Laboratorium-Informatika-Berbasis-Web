<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Equipment extends Model
{
    use HasFactory;

    public const CONDITION_BAIK = 'baik';
    public const CONDITION_RUSAK_RINGAN = 'rusak_ringan';

    /**
     * Explicitly define table name because "equipment" is uncountable in English inflection.
     */
    protected $table = 'equipments';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'code',
        'name',
        'category',
        'total_stock',
        'condition',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'total_stock' => 'integer',
    ];

    /**
     * Get all loans associated with this equipment.
     */
    public function loans(): HasMany
    {
        return $this->hasMany(Loan::class);
    }
}
