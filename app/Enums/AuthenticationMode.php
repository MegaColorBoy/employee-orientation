<?php

namespace App\Enums;

enum AuthenticationMode: string
{
    case Local = 'local';
    case Hybrid = 'hybrid';
    case Oidc = 'oidc';
}
