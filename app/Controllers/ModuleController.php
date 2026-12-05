<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\View;

/**
 * Placeholder controller for modules that are scaffolded but not yet built out.
 * Each module gets its own controller as development proceeds.
 */
final class ModuleController
{
    public function show(string $moduleTitle, string $path, string $permission): void
    {
        Auth::require($permission);

        $slug = trim($path, '/');

        (new View())->render('module/show', [
            'title'       => $moduleTitle,
            'moduleTitle' => $moduleTitle,
            'moduleSlug'  => $slug,
        ], 'app');
    }
}
