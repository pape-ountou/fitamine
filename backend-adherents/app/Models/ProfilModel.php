<?php

namespace App\Models;

use CodeIgniter\Model;

class ProfilModel extends Model
{
    protected $table            = 'profil';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';

    protected $protectFields = true;

    protected $allowedFields = [
        'user_id',
        'nom',
        'prenom',
        'date_naissance',
        'droit_image'
    ];

    protected $useTimestamps = false;
}