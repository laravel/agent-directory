<?php

namespace App\Http;

/**
 * The caller of an API request that no middleware authenticated.
 */
class Guest
{
    public int $id = 0;

    public string $name = 'Guest';
}
