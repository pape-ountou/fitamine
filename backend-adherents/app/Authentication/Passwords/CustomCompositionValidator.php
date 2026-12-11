<?php

namespace App\Authentication\Passwords;

use CodeIgniter\Shield\Authentication\Passwords\BaseValidator;
use CodeIgniter\Shield\Authentication\Passwords\ValidatorInterface;
use CodeIgniter\Shield\Entities\User;
use CodeIgniter\Shield\Result;

class CustomCompositionValidator extends BaseValidator implements ValidatorInterface
{
    public function check(string $password, ?User $user = null): Result
    {
        $regles = [
            '/[A-Z]/' => 'une majuscule',
            '/[a-z]/' => 'une minuscule',
            '/[0-9]/' => 'un chiffre',
            '/[^a-zA-Z0-9]/' => 'un caractère spécial',
        ];

        foreach ($regles as $regex => $description) {
            if (! preg_match($regex, $password)) {
                return new Result([
                    'success' => false,
                    'reason'  => "Le mot de passe doit contenir au moins $description.",
                ]);
            }
        }

        return new Result(['success' => true]);
    }
}
