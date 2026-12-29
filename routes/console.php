<?php

use Illuminate\Support\Facades\Artisan;

Artisan::command('platform:about', function (): void {
    $this->info('DegnanfSoft Unlock Platform — development bootstrap');
})->purpose('Display basic platform information');
