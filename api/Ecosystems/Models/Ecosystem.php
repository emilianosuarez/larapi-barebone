<?php

namespace Api\Ecosystems\Models;

use Illuminate\Database\Eloquent\Model;
// use Infrastructure\Database\Traits\HasEcosystem;
// use Infrastructure\Database\Traits\HasOwner;

class Ecosystem extends Model
{
    // use HasEcosystem;
    // use HasOwner;

    protected $fillable = [
        'name',
        'description',
        'branding',
        'front_config',
        'hostname',
    ];

    protected $casts = [
        'branding' => 'array',
        'front_config' => 'array',
    ];

    private static $brandingSettings = [
        "domain",
        "help_email",
        "name",
        "logo",
        "logoLabel",
        "from_email",
        "dashboard_url",
        "backoffice_url",
    ];

    public static function getDefault()
    {
        return config('ecosystems.default');
    }

    public function getBrandingSettings($product = null)
    {
        $settings = collect($this->branding)->only(self::$brandingSettings)->all();
        if (!isset($this->branding[$product])) {
            return $settings;
        }

        foreach (self::$brandingSettings as $settingName) {
            if (isset($this->branding[$product][$settingName])) {
                $settings[$settingName] = $this->branding[$product][$settingName];
            }
        }

        return $settings;
    }

    public static function getByName($name)
    {
        return self::firstWhere('name', $name);
    }
}
