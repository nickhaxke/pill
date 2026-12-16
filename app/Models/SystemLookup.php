<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

class SystemLookup extends Model
{
    protected $fillable = [
        'group_key',
        'code',
        'label_en',
        'label_sw',
        'meta',
        'sort_order',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'meta' => 'array',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public static function forGroup(string $groupKey): Collection
    {
        return static::query()
            ->where('group_key', $groupKey)
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('label_en')
            ->get();
    }

    public function label(?string $locale = null): string
    {
        $lang = $locale ?? app()->getLocale();

        return $lang === 'sw' && $this->label_sw
            ? $this->label_sw
            : $this->label_en;
    }

    public static function groups(): array
    {
        return [
            'region' => ['en' => 'Regions (Mikoa)', 'sw' => 'Mikoa'],
            'tribe' => ['en' => 'Tribes (Makabila)', 'sw' => 'Makabila'],
            'substance' => ['en' => 'Substances (Vilevi)', 'sw' => 'Aina za Vilevi'],
            'substance_route' => ['en' => 'Routes of Use', 'sw' => 'Njia za Matumizi ya Kilevi'],
            'stay_program' => ['en' => 'Rehab Stay Programs', 'sw' => 'Mipango ya Muda (Miezi)'],
            'screening_test' => ['en' => 'Intake Screening Tests', 'sw' => 'Vipimo vya Mapokezi'],
            'guardian_relationship' => ['en' => 'Guardian Relationships', 'sw' => 'Uhusiano wa Mlezi'],
            'referral_source' => ['en' => 'Referral Sources', 'sw' => 'Vyanzo vya Mteja'],
            'legal_status' => ['en' => 'Admission Legal Status', 'sw' => 'Hali ya Kisheria'],
            'marital_status' => ['en' => 'Marital Status', 'sw' => 'Hali ya Ndoa'],
            'education_level' => ['en' => 'Education Levels', 'sw' => 'Kiwango cha Elimu'],
            'occupation' => ['en' => 'Occupations', 'sw' => 'Kazi / Shughuli'],
            'religion' => ['en' => 'Religions', 'sw' => 'Dini'],
            'session_type' => ['en' => 'Program Session Types', 'sw' => 'Aina za Vipindi'],
            'session_topic' => ['en' => 'Session Curriculum Topics', 'sw' => 'Mada za Masomo'],
            'incident_category' => ['en' => 'Behavior & Incident Types', 'sw' => 'Aina za Matukio / Tabia'],
            'meal_slot' => ['en' => 'Daily Meal Slots', 'sw' => 'Milo ya Siku (Jiko)'],
            'stock_unit' => ['en' => 'Inventory Units', 'sw' => 'Vipimo vya Stoo'],
            'discharge_reason' => ['en' => 'Discharge Reasons', 'sw' => 'Sababu za Kuruhusiwa'],
        ];
    }
}
