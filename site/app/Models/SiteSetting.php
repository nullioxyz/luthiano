<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SiteSetting extends Model
{
    use HasFactory;

    protected $table = 'site_setting';

    public $timestamps = false;

    protected $fillable = [
        'meta_title',
        'meta_description',
        'hero_title',
        'hero_description',
        'whatsapp',
        'instagram',
        'address',
        'business_hours',
        'max_installments',
        'interest_free',
        'payment_note',
        'warranty_months',
    ];

    protected $attributes = [
        'max_installments' => 10,
        'interest_free' => true,
    ];

    protected $casts = [
        'max_installments' => 'integer',
        'interest_free' => 'boolean',
        'warranty_months' => 'integer',
    ];

    // Há um só registro de configurações; antes do primeiro salvamento, valem os padrões.
    public static function current(): self
    {
        return static::query()->firstOrNew();
    }
}
