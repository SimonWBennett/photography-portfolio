<?php

namespace App\Data;

final readonly class NewUserData
{
    public function __construct(public string $name, public string $email, public string $password) {}
}
