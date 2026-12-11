<?php

namespace App\Controllers;

use App\Models\ProfilModel;
use CodeIgniter\HTTP\ResponseInterface;

class ApiAuth extends BaseController
{
    // Fournir le jeton CSRF à React
    public function csrf(): ResponseInterface
    {
        return $this->response->setJSON([
            'csrfToken' => csrf_hash(),
            'headerName' => csrf_header()
        ]);
    }

    // Connexion d'un adhérent
    public function connexion(): ResponseInterface
    {
        $donnees = $this->request->getJSON(true) ?? [];

        $email = trim($donnees['email'] ?? '');
        $password = $donnees['password'] ?? '';

        if ($email === '' || $password === '') {
            return $this->response
                ->setStatusCode(422)
                ->setJSON([
                    'message' => 'Veuillez renseigner votre email et votre mot de passe.'
                ]);
        }

        $resultat = auth()->attempt([
            'email' => $email,
            'password' => $password
        ]);

        if (! $resultat->isOK()) {
            return $this->response
                ->setStatusCode(401)
                ->setJSON([
                    'message' => 'Email ou mot de passe incorrect.'
                ]);
        }

        $user = auth()->user();

        return $this->response->setJSON([
            'message' => 'Connexion réussie.',
            'user' => [
                'id' => $user->id,
                'email' => $user->email
            ]
        ]);
    }

    // Récupérer les informations de l'utilisateur connecté
    public function moi(): ResponseInterface
    {
        if (! auth()->loggedIn()) {
            return $this->response
                ->setStatusCode(401)
                ->setJSON([
                    'message' => 'Utilisateur non connecté.'
                ]);
        }

        $user = auth()->user();

        $profil = (new ProfilModel())
            ->where('user_id', $user->id)
            ->first();

        return $this->response->setJSON([
            'user' => [
                'id' => $user->id,
                'email' => $user->email,
                'profil' => $profil
            ]
        ]);
    }

    // Déconnexion
    public function deconnexion(): ResponseInterface
    {
        auth()->logout();

        return $this->response->setJSON([
            'message' => 'Déconnexion réussie.'
        ]);
    }
}
