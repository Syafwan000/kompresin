<?php

namespace App\Providers;

use Native\Desktop\Facades\Window;
use Native\Desktop\Contracts\ProvidesPhpIni;

class NativeAppServiceProvider implements ProvidesPhpIni
{
    /**
     * Executed once the native application has been booted.
     * Use this method to open windows, register global shortcuts, etc.
     */
    public function boot(): void
    {
        Window::open()
            ->width(760)
            ->height(680)
            ->minWidth(760)
            ->minHeight(680)
            ->minimizable(false)
            ->maximizable(false)
            ->closable(false)
            ->resizable(false)
            ->fullscreenable(false)
            ->hideMenu()
            ->titleBarHidden();
    }

    /**
     * Return an array of php.ini directives to be set.
     */
    public function phpIni(): array
    {
        return [
        ];
    }
}
