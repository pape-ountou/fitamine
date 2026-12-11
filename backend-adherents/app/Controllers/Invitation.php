<?php

namespace App\Controllers;

use App\Controllers\BaseController;
use App\Models\InvitationModel;
use CodeIgniter\Shield\Models\UserModel;
use Throwable;

class Invitation extends BaseController
{
    /**
     * Vérifie si le lien d'invitation est encore valide.
     */
    public function verifier()
    {
        $token = $this->request->getGet('token');

        if (empty($token)) {
            return $this->response->setStatusCode(400)->setJSON([
                'erreur' => 'Jeton manquant.'
            ]);
        }

        $invitations = new InvitationModel();

        $invitation = $invitations
            ->where('token_hash', hash('sha256', $token))
            ->first();

        if (! $invitation) {
            return $this->response->setStatusCode(404)->setJSON([
                'erreur' => 'Invitation introuvable.'
            ]);
        }

        if ($invitation['used_at'] !== null) {
            return $this->response->setStatusCode(400)->setJSON([
                'erreur' => 'Cette invitation a déjà été utilisée.'
            ]);
        }

        if (strtotime($invitation['expires_at']) <= time()) {
            return $this->response->setStatusCode(400)->setJSON([
                'erreur' => 'Cette invitation a expiré.'
            ]);
        }

        return $this->response->setJSON([
            'message' => 'Invitation valide.',
            'valide' => true
        ]);
    }

    /**
     * Enregistre le mot de passe choisi par l'adhérent.
     */
    public function valider()
    {
        $donnees = $this->request->getJSON(true);

        $token = $donnees['token'] ?? '';
        $motDePasse = $donnees['password'] ?? '';
        $confirmation = $donnees['confirmation'] ?? '';

        if (! is_string($token) || $token === '') {
            return $this->response->setStatusCode(400)->setJSON([
                'erreur' => 'Jeton manquant.'
            ]);
        }

        if (! is_string($motDePasse) || ! is_string($confirmation)) {
            return $this->response->setStatusCode(422)->setJSON([
                'erreur' => 'Les mots de passe sont invalides.'
            ]);
        }

        if ($motDePasse !== $confirmation) {
            return $this->response->setStatusCode(422)->setJSON([
                'erreur' => 'Les mots de passe ne correspondent pas.'
            ]);
        }

        // Vérification de la longueur et de la composition
        $regles = [
            mb_strlen($motDePasse) >= 14,
            preg_match('/[A-Z]/', $motDePasse),
            preg_match('/[a-z]/', $motDePasse),
            preg_match('/[0-9]/', $motDePasse),
            preg_match('/[^a-zA-Z0-9]/', $motDePasse),
        ];

        if (in_array(false, $regles, true) || in_array(0, $regles, true)) {
            return $this->response->setStatusCode(422)->setJSON([
                'erreur' => 'Le mot de passe doit contenir au moins 14 caractères, une majuscule, une minuscule, un chiffre et un caractère spécial.'
            ]);
        }

        $invitations = new InvitationModel();
        $users = new UserModel();

        $invitation = $invitations
            ->where('token_hash', hash('sha256', $token))
            ->first();

        if (! $invitation) {
            return $this->response->setStatusCode(404)->setJSON([
                'erreur' => 'Invitation introuvable.'
            ]);
        }

        if (
            $invitation['used_at'] !== null
            || strtotime($invitation['expires_at']) <= time()
        ) {
            return $this->response->setStatusCode(400)->setJSON([
                'erreur' => 'Cette invitation est expirée ou déjà utilisée.'
            ]);
        }

        $user = $users->findById($invitation['user_id']);

        if (! $user || ! $user->isBanned()) {
            return $this->response->setStatusCode(400)->setJSON([
                'erreur' => 'Ce compte ne peut pas être activé avec cette invitation.'
            ]);
        }

        $db = \Config\Database::connect();
        $db->transBegin();

        try {
            $maintenant = date('Y-m-d H:i:s');

            // Réserver le jeton : il ne pourra être utilisé qu'une fois.
            $db->table('invitation')
                ->where('id', $invitation['id'])
                ->where('used_at', null)
                ->where('expires_at >', $maintenant)
                ->update(['used_at' => $maintenant]);

            if ($db->affectedRows() !== 1) {
                throw new \RuntimeException('Invitation déjà utilisée ou expirée.');
            }

            // Shield se charge de hacher le mot de passe.
            $user->setPassword($motDePasse);

            // Débloquer le compte.
            $user->status = null;
            $user->status_message = null;

            if (! $users->save($user)) {
              throw new \RuntimeException("Impossible d'enregistrer le compte.");
            }

            if ($db->transStatus() === false) {
                throw new \RuntimeException('Erreur pendant la transaction.');
            }

            $db->transCommit();

            return $this->response->setJSON([
                'message' => 'Votre compte est maintenant activé.'
            ]);

        } catch (Throwable $e) {
            $db->transRollback();

            log_message('error', $e->getMessage());

            return $this->response->setStatusCode(500)->setJSON([
                'erreur' => 'Une erreur est survenue pendant la validation.'
            ]);
        }
    }
}