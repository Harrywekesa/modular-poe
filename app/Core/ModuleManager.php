<?php

namespace App\Core;

class ModuleManager
{
    private static $modules = [];
    private static $activeModules = [];

    /**
     * Scans and loads routes for all licensed/active modules.
     * 
     * @param Router $router
     */
    public static function loadModules($router)
    {
        $modulesDir = __DIR__ . '/../Modules/';
        if (!is_dir($modulesDir)) {
            return;
        }

        $folders = array_filter(glob($modulesDir . '*'), 'is_dir');

        foreach ($folders as $folder) {
            $moduleName = basename($folder);
            $configFile = $folder . '/config.php';
            $routesFile = $folder . '/routes.php';

            if (file_exists($configFile)) {
                $config = include $configFile;
                $moduleKey = $config['key'] ?? strtolower($moduleName);
                
                self::$modules[$moduleKey] = $config;

                // Check if this module is licensed & active
                if (LicenseManager::isLicensed($moduleKey)) {
                    self::$activeModules[$moduleKey] = $config;

                    // Include routes to register on router
                    if (file_exists($routesFile)) {
                        $routesClosure = include $routesFile;
                        if (is_callable($routesClosure)) {
                            $routesClosure($router);
                        }
                    }
                }
            }
        }
    }

    /**
     * Gets all sidebar menus from active modules matching the user's role.
     * 
     * @param string $userRole
     * @return array
     */
    public static function getActiveMenus($userRole)
    {
        $menus = [];
        foreach (self::$activeModules as $key => $config) {
            if (isset($config['menu']) && is_array($config['menu'])) {
                foreach ($config['menu'] as $item) {
                    $allowedRoles = $item['roles'] ?? [];
                    if (empty($allowedRoles) || in_array($userRole, $allowedRoles)) {
                        $menus[] = $item;
                    }
                }
            }
        }
        return $menus;
    }

    /**
     * Checks if a module is currently loaded and active.
     * 
     * @param string $moduleKey
     * @return bool
     */
    public static function isModuleActive($moduleKey)
    {
        return isset(self::$activeModules[$moduleKey]);
    }
}
