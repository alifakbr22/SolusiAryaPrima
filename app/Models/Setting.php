<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class Setting extends Model
{
    use LogsActivity;

    protected $fillable = [
        'site_title',
        'company_name',
        'logo',
        'company_description',
        'address',
        'phone',
        'email',
        'hotline',
        'facebook_url',
        'instagram_url',
        'linkedin_url',
        'whatsapp_url',
        'npwp',
        'nib',
        'hero_badge',
        'hero_title',
        'hero_description',
        'hero_bg',
        'vision',
        'mission',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('settings')
            ->logFillable()
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->setDescriptionForEvent(fn (string $eventName) => "Profil perusahaan {$eventName}");
    }
}
