<?php

namespace App\Support;

use Illuminate\Filesystem\Filesystem as BaseFilesystem;

class SafeFilesystem extends BaseFilesystem
{
    public function replace($path, $content, $mode = null)
    {
        clearstatcache(true, $path);

        $path = realpath($path) ?: $path;

        $this->ensureDirectoryExists(dirname($path));

        if (! is_null($mode)) {
            @chmod($path, $mode);
        } else {
            @chmod($path, 0777 - umask());
        }

        file_put_contents($path, $content, LOCK_EX);
    }
}
