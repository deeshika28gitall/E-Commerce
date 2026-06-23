<?php

namespace App\Foundation;

use App\Support\SafeFilesystem;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Foundation\Application as BaseApplication;

class Application extends BaseApplication
{
    /**
     * Register the basic bindings into the container.
     */
    protected function registerBaseBindings()
    {
        parent::registerBaseBindings();

        $this->singleton(Filesystem::class, SafeFilesystem::class);
    }
}
