<?php

namespace App\Providers;

use Native\Desktop\Contracts\ProvidesPhpIni;
use Native\Desktop\Facades\Window;

class NativeAppServiceProvider implements ProvidesPhpIni
{
    /**
     * Executed once the native application has been booted.
     * Use this method to open windows, register global shortcuts, etc.
     */
    public function boot(): void
    {
        Window::open('main')
            ->width(760)
            ->height(690)
            ->minWidth(760)
            ->minHeight(690)
            ->minimizable(true)
            ->maximizable(false)
            ->closable(true)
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
