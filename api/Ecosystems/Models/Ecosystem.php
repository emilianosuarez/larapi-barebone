<?php

namespace Api\Ecosystems\Models;

use Database\Factories\EcosystemFactory;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Ecosystem extends Model
{
    use HasFactory;

    protected static function newFactory(): Factory
    {
        return EcosystemFactory::new();
    }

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
