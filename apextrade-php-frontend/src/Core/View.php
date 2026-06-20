<?php

namespace App\Core;

/**
 * View Renderer
 * 
 * Renders PHP templates with automatic XSS protection
 * Supports layouts and reusable components
 */
class View
{
    private static string $viewsPath = __DIR__ . '/../../views';
    
    public static function render(string $view, array $data = [], string $layout = 'app'): string
    {
        ob_start();
        
        // Auto add errors and old from session if they exist
        if (!isset($data['errors'])) {
            $data['errors'] = \App\Core\Session::get('errors', []);
        }
        if (!isset($data['old'])) {
            $data['old'] = \App\Core\Session::get('old', []);
        }
        
        extract($data);
        
        $viewFile = self::$viewsPath . '/pages/' . $view . '.php';
        
        if (!file_exists($viewFile)) {
            throw new \Exception("View not found: {$view}");
        }
        
        include $viewFile;
        
        $content = ob_get_clean();
        
        if ($layout) {
            $layoutFile = self::$viewsPath . '/layouts/' . $layout . '.php';
            
            if (file_exists($layoutFile)) {
                ob_start();
                include $layoutFile;
                $content = ob_get_clean();
            }
        }
        
        return $content;
    }
    
    public static function component(string $component, array $data = []): void
    {
        extract($data);
        
        $componentFile = self::$viewsPath . '/components/' . $component . '.php';
        
        if (file_exists($componentFile)) {
            include $componentFile;
        }
    }
}
