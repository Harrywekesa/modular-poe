<?php

namespace App\Core;

class LicenseManager
{
    /**
     * Checks if a specific module key is active/licensed.
     * 
     * @param string $moduleKey
     * @return bool
     */
    public static function isLicensed($moduleKey)
    {
        if (defined('LICENSED_MODULES') && is_array(LICENSED_MODULES)) {
            return LICENSED_MODULES[$moduleKey] ?? false;
        }
        return false;
    }
}
