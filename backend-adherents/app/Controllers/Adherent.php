<?php

namespace App\Controllers;
use App\Models\ProfilModel;
use App\Models\InvitationModel;
use CodeIgniter\Shield\Models\UserModel;
use DateTimeImmutable;
use RuntimeException;
use Throwable;
use App\Controllers\BaseController;

class Adherent extends BaseController
{
    public function index()
    {
        return $this->response->setJSON([
            'message' => 'Gestion des adhérents'
        ]);
    }

    /**
     * Reçoit les adhérents importés depuis Excel.
     */
   public function importer()
{
    $donnees = $this->request->getJSON(true);

    if (! is_array($donnees) || empty($donnees)) {
        return $this->response->setStatusCode(400)->setJSON([
            'erreur' => 'Aucun adhérent reçu.'
        ]);
    }

    $erreurs = [];
    $emailsVus = [];

    // 1. Vérification des données avant toute insertion
    foreach ($donnees as $indice => $adherent) {

        if (! is_array($adherent)) {
            $erreurs[] = [
                'ligne' => $indice + 1,
                'erreur' => 'Données invalides.'
            ];
            continue;
        }

        $nom = trim($adherent['nom'] ?? '');
        $prenom = trim($adherent['prenom'] ?? '');
        $email = trim($adherent['email'] ?? '');
        $date = trim($adherent['date_naissance'] ?? '');
        $droitImage = strtolower(trim($adherent['droit_image'] ?? ''));

        if ($nom === '' || $prenom === '' || $email === '' || $date === '' || $droitImage === '') {
            $erreurs[] = [
                'ligne' => $indice + 1,
                'erreur' => 'Tous les champs sont obligatoires.'
            ];
            continue;
        }

        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $erreurs[] = [
                'ligne' => $indice + 1,
                'erreur' => 'Adresse e-mail invalide.'
            ];
        }

        $dateValide = DateTimeImmutable::createFromFormat('!Y-m-d', $date);

        if (! $dateValide || $dateValide->format('Y-m-d') !== $date) {
            $erreurs[] = [
                'ligne' => $indice + 1,
                'erreur' => 'La date doit respecter le format AAAA-MM-JJ.'
            ];
        }

        if (! in_array($droitImage, ['oui', 'non'], true)) {
            $erreurs[] = [
                'ligne' => $indice + 1,
                'erreur' => 'Le droit à l’image doit être Oui ou Non.'
            ];
        }

        // Détection des doublons dans le fichier Excel
        $emailNormalise = strtolower($email);

        if (isset($emailsVus[$emailNormalise])) {
            $erreurs[] = [
                'ligne' => $indice + 1,
                'erreur' => 'Cette adresse e-mail apparaît plusieurs fois.'
            ];
        }

        $emailsVus[$emailNormalise] = true;
    }

    if (! empty($erreurs)) {
        return $this->response->setStatusCode(422)->setJSON([
            'message' => 'Certaines données sont invalides.',
            'erreurs' => $erreurs
        ]);
    }

    $users = new UserModel();
    $profils = new ProfilModel();
    $invitations = new InvitationModel();

    // 2. Vérification des comptes déjà existants
    foreach ($donnees as $indice => $adherent) {
        $email = trim($adherent['email']);

        if ($users->findByCredentials(['email' => $email]) !== null) {
            $erreurs[] = [
                'ligne' => $indice + 1,
                'erreur' => 'Un compte existe déjà avec cette adresse e-mail.'
            ];
        }
    }

    if (! empty($erreurs)) {
        return $this->response->setStatusCode(422)->setJSON([
            'message' => 'Certains comptes existent déjà.',
            'erreurs' => $erreurs
        ]);
    }

    // 3. Création des comptes, profils et invitations
    $db = \Config\Database::connect();
    $db->transBegin();
$frontendUrl = rtrim(
    (string) env('FRONTEND_URL', 'http://localhost:5173'),
    '/'
);
    $liens = [];

    try {
        foreach ($donnees as $adherent) {

            $email = trim($adherent['email']);

            // Création du compte sans mot de passe
            $user = $users->createNewUser([
    'email' => $email,
    'status' => 'banned',
    'status_message' => 'Invitation en attente de validation.'
]);

            $userId = $users->insert($user);

            if (! $userId) {
                throw new RuntimeException('Impossible de créer un compte.');
            }

           

            // Création du profil
            $profils->insert([
                'user_id' => $userId,
                'nom' => trim($adherent['nom']),
                'prenom' => trim($adherent['prenom']),
                'date_naissance' => trim($adherent['date_naissance']),
                'droit_image' => strtolower(trim($adherent['droit_image'])) === 'oui' ? 1 : 0
            ]);

            // Génération du jeton d'invitation
            $token = bin2hex(random_bytes(32));

            $invitations->insert([
                'user_id' => $userId,
                'token_hash' => hash('sha256', $token),
                'expires_at' => date('Y-m-d H:i:s', time() + 15 * 60),
                'used_at' => null,
                'created_at' => date('Y-m-d H:i:s')
            ]);

            // Lien temporaire à transmettre à l'adhérent
            $liens[] = [
    'email' => $email,
    'lien' => $frontendUrl . '/invitation/accept?token=' . $token
];
        }

        if ($db->transStatus() === false) {
            throw new RuntimeException('Erreur pendant les insertions.');
        }

        $db->transCommit();

    } catch (Throwable $e) {
        $db->transRollback();

        log_message('error', $e->getMessage());

        return $this->response->setStatusCode(500)->setJSON([
            'erreur' => 'Une erreur est survenue pendant l’importation.'
        ]);
    }

    return $this->response->setJSON([
        'message' => 'Importation réussie.',
        'nombre' => count($donnees),
        'invitations' => $liens
    ]);
}
}