<?php

namespace Wexample\SymfonyMailClientDs\Traits;

use Wexample\SymfonyHelpers\Traits\BundleClassTrait;
use Wexample\SymfonyMailClientDs\WexampleSymfonyMailClientDsBundle;

trait SymfonyMailClientDsBundleClassTrait
{
    use BundleClassTrait;

    public static function getBundleClassName(): string
    {
        return WexampleSymfonyMailClientDsBundle::class;
    }
}
