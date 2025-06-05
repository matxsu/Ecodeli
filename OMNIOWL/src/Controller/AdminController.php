<?php

namespace App\Controller;

use App\Entity\COMPTE;
use App\Entity\PARTICULIER;
use App\Entity\LIVREUR;
use App\Entity\PRESTATAIRE;
use App\Entity\COMMERCANT;
use App\Entity\ADMIN;
use App\Repository\COMPTERepository;
use App\Service\ApiLoggerService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/admin')]
class AdminController extends AbstractController
{
    private EntityManagerInterface $entityManager;
    private COMPTERepository $compteRepository;
    private ApiLoggerService $apiLogger;

    public function __construct(
        EntityManagerInterface $entityManager,
        COMPTERepository $compteRepository,
        ApiLoggerService $apiLogger
    ) {
        $this->entityManager = $entityManager;
        $this->compteRepository = $compteRepository;
        $this->apiLogger = $apiLogger;
    }

    #[Route('/', name: 'admin_dashboard')]
    public function dashboard(): Response
    {
        // Vérifier si l'utilisateur est admin (pour l'instant, simple check)
        // TODO: Implémenter une vraie authentification admin

        return $this->render('admin/dashboard.html.twig');
    }

    #[Route('/users', name: 'admin_users')]
    public function users(): Response
    {
        return $this->render('admin/users/index.html.twig');
    }

    #[Route('/api/users', name: 'admin_api_users_list', methods: ['GET'])]
    public function apiUsersList(): JsonResponse
    {
        $users = $this->compteRepository->findAll();

        $usersData = [];
        foreach ($users as $user) {
            $userData = [
                'id' => $user->getId(),
                'email' => $user->getEmail(),
                'nom' => $user->getNom(),
                'prenom' => $user->getPrenom(),
                'date_naissance' => $user->getDateNaissance()?->format('Y-m-d'),
                'date_creation_compte' => $user->getDateCreationCompte()?->format('Y-m-d H:i:s'),
                'types' => [
                    'particulier' => $user->getParticulier() !== null,
                    'livreur' => $user->getLivreur() !== null,
                    'prestataire' => $user->getPrestataire() !== null,
                    'commercant' => $user->getCommercant() !== null,
                    'admin' => $user->getAdmin() !== null
                ]
            ];
            $usersData[] = $userData;
        }

        return $this->json([
            'status' => 'success',
            'data' => $usersData
        ]);
    }

    #[Route('/api/users/{id}', name: 'admin_api_user_details', methods: ['GET'])]
    public function apiUserDetails(int $id): JsonResponse
    {
        $user = $this->compteRepository->find($id);

        if (!$user) {
            return $this->json([
                'status' => 'error',
                'message' => 'Utilisateur non trouvé'
            ], 404);
        }

        $userData = [
            'id' => $user->getId(),
            'email' => $user->getEmail(),
            'nom' => $user->getNom(),
            'prenom' => $user->getPrenom(),
            'date_naissance' => $user->getDateNaissance()?->format('Y-m-d'),
            'date_creation_compte' => $user->getDateCreationCompte()?->format('Y-m-d H:i:s'),
            'types' => [
                'particulier' => $user->getParticulier() !== null,
                'livreur' => $user->getLivreur() !== null,
                'prestataire' => $user->getPrestataire() !== null,
                'commercant' => $user->getCommercant() !== null,
                'admin' => $user->getAdmin() !== null
            ],
            'entities' => []
        ];

        // Récupérer les détails des entités liées
        if ($user->getParticulier()) {
            $particulier = $user->getParticulier();
            $userData['entities']['particulier'] = [
                'ville_habituelle' => $particulier->getVilleHabituelle(),
                'code_postal' => $particulier->getCodePostal()
            ];
        }

        if ($user->getLivreur()) {
            $livreur = $user->getLivreur();
            $userData['entities']['livreur'] = [
                'note_moyenne' => $livreur->getNoteMoyenne(),
                'numero_permis' => $livreur->getNumeroPermis()
            ];
        }

        // TODO: Vérifier les entités PRESTATAIRE, COMMERCANT, ADMIN si elles existent
        // Pour l'instant, on les laisse vides
        if ($user->getPrestataire()) {
            $userData['entities']['prestataire'] = ['info' => 'Entité présente'];
        }

        if ($user->getCommercant()) {
            $userData['entities']['commercant'] = ['info' => 'Entité présente'];
        }

        if ($user->getAdmin()) {
            $userData['entities']['admin'] = ['info' => 'Entité présente'];
        }

        return $this->json([
            'status' => 'success',
            'data' => $userData
        ]);
    }

    #[Route('/api/users', name: 'admin_api_user_create', methods: ['POST'])]
    public function apiUserCreate(Request $request): JsonResponse
    {
        $data = json_decode($request->getContent(), true);

        // Validation des champs obligatoires
        $requiredFields = ['email', 'nom', 'prenom', 'date_naissance', 'password'];
        foreach ($requiredFields as $field) {
            if (!isset($data[$field]) || empty($data[$field])) {
                return $this->json([
                    'status' => 'error',
                    'message' => "Le champ {$field} est obligatoire"
                ], 400);
            }
        }

        try {
            // Vérifier si l'email existe déjà
            $existingUser = $this->compteRepository->findOneBy(['email' => $data['email']]);
            if ($existingUser) {
                return $this->json([
                    'status' => 'error',
                    'message' => 'Un utilisateur avec cet email existe déjà'
                ], 409);
            }

            // Créer le compte principal
            $user = new COMPTE();
            $user->setEmail($data['email']);
            $user->setNom($data['nom']);
            $user->setPrenom($data['prenom']);
            $user->setDateNaissance(new \DateTime($data['date_naissance']));
            $user->setPasswdHash(password_hash($data['password'], PASSWORD_DEFAULT));
            $user->setDateCreationCompte(new \DateTimeImmutable());

            $this->entityManager->persist($user);
            $this->entityManager->flush();

            // Créer les entités liées selon les types sélectionnés
            $createdTypes = [];
            if (isset($data['types']) && is_array($data['types'])) {
                $createdTypes = $this->createUserTypes($user, $data['types'], $data);
            }

            // Log de création
            // TODO: Récupérer l'admin connecté au lieu de l'utilisateur créé
            $this->apiLogger->logCreate('USERS', $user->getId(), $user, [
                'email' => $data['email'],
                'nom' => $data['nom'],
                'prenom' => $data['prenom'],
                'types_crees' => $createdTypes
            ]);

            return $this->json([
                'status' => 'success',
                'message' => 'Utilisateur créé avec succès',
                'data' => [
                    'id' => $user->getId(),
                    'email' => $user->getEmail(),
                    'types_crees' => $createdTypes
                ]
            ], 201);
        } catch (\Exception $e) {
            return $this->json([
                'status' => 'error',
                'message' => 'Erreur lors de la création: ' . $e->getMessage()
            ], 500);
        }
    }

    #[Route('/api/users/{id}', name: 'admin_api_user_update', methods: ['PUT'])]
    public function apiUserUpdate(int $id, Request $request): JsonResponse
    {
        $user = $this->compteRepository->find($id);

        if (!$user) {
            return $this->json([
                'status' => 'error',
                'message' => 'Utilisateur non trouvé'
            ], 404);
        }

        $data = json_decode($request->getContent(), true);

        try {
            // Sauvegarder les anciennes données pour le log
            $oldData = [
                'email' => $user->getEmail(),
                'nom' => $user->getNom(),
                'prenom' => $user->getPrenom(),
                'date_naissance' => $user->getDateNaissance()?->format('Y-m-d')
            ];

            // Mettre à jour les champs de base
            if (isset($data['email'])) {
                $user->setEmail($data['email']);
            }
            if (isset($data['nom'])) {
                $user->setNom($data['nom']);
            }
            if (isset($data['prenom'])) {
                $user->setPrenom($data['prenom']);
            }
            if (isset($data['date_naissance'])) {
                $user->setDateNaissance(new \DateTime($data['date_naissance']));
            }
            if (isset($data['password']) && !empty($data['password'])) {
                $user->setPasswdHash(password_hash($data['password'], PASSWORD_DEFAULT));
            }

            $this->entityManager->flush();

            // Nouvelles données pour le log
            $newData = [
                'email' => $user->getEmail(),
                'nom' => $user->getNom(),
                'prenom' => $user->getPrenom(),
                'date_naissance' => $user->getDateNaissance()?->format('Y-m-d')
            ];

            // Log de modification
            $this->apiLogger->logUpdate('USERS', $user->getId(), $user, $oldData, $newData);

            return $this->json([
                'status' => 'success',
                'message' => 'Utilisateur mis à jour avec succès'
            ]);
        } catch (\Exception $e) {
            return $this->json([
                'status' => 'error',
                'message' => 'Erreur lors de la mise à jour: ' . $e->getMessage()
            ], 500);
        }
    }

    #[Route('/api/users/{id}', name: 'admin_api_user_delete', methods: ['DELETE'])]
    public function apiUserDelete(int $id): JsonResponse
    {
        $user = $this->compteRepository->find($id);

        if (!$user) {
            return $this->json([
                'status' => 'error',
                'message' => 'Utilisateur non trouvé'
            ], 404);
        }

        try {
            // Sauvegarder les données pour le log
            $deletedData = [
                'email' => $user->getEmail(),
                'nom' => $user->getNom(),
                'prenom' => $user->getPrenom()
            ];

            // Log de suppression (avant la suppression)
            $this->apiLogger->logDelete('USERS', $user->getId(), $user, $deletedData);

            $this->entityManager->remove($user);
            $this->entityManager->flush();

            return $this->json([
                'status' => 'success',
                'message' => 'Utilisateur supprimé avec succès'
            ]);
        } catch (\Exception $e) {
            return $this->json([
                'status' => 'error',
                'message' => 'Erreur lors de la suppression: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Créer les entités liées selon les types sélectionnés
     */
    private function createUserTypes(COMPTE $user, array $types, array $data): array
    {
        $createdTypes = [];

        if (isset($types['particulier']) && $types['particulier']) {
            $particulier = new PARTICULIER();
            $particulier->setCompte($user);
            $particulier->setVilleHabituelle($data['particulier_ville'] ?? '');
            $particulier->setCodePostal($data['particulier_code_postal'] ?? '');
            $this->entityManager->persist($particulier);
            $createdTypes[] = 'particulier';
        }

        if (isset($types['livreur']) && $types['livreur']) {
            $livreur = new LIVREUR();
            $livreur->setCompte($user);
            $livreur->setNoteMoyenne(null);
            $livreur->setNumeroPermis($data['livreur_permis'] ?? '');
            $this->entityManager->persist($livreur);
            $createdTypes[] = 'livreur';
        }

        // TODO: Implémenter la création des autres entités quand les structures seront clarifiées
        if (isset($types['prestataire']) && $types['prestataire']) {
            // Créer l'entité PRESTATAIRE quand disponible
            $createdTypes[] = 'prestataire';
        }

        if (isset($types['commercant']) && $types['commercant']) {
            // Créer l'entité COMMERCANT quand disponible
            $createdTypes[] = 'commercant';
        }

        if (isset($types['admin']) && $types['admin']) {
            // Créer l'entité ADMIN quand disponible
            $createdTypes[] = 'admin';
        }

        $this->entityManager->flush();
        return $createdTypes;
    }
}
