<?php

namespace App\Enums;

enum AuthenticationMethod: string
{
    case Local = 'local';
    case Oidc = 'oidc';
}
