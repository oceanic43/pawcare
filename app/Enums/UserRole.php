<?php

namespace App\Enums;

enum UserRole: string
{
    case Admin = 'admin';
    case Veterinarian = 'veterinarian';
    case Receptionist = 'receptionist';
}
