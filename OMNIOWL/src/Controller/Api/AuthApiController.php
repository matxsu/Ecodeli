<?php

namespace App\Controller\Api;

use App\Entity\COMPTE;
use App\Repository\COMPTERepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Doctrine\ORM\EntityManagerInterface;

#[Route('/api/auth')]
class AuthApiController extends AbstractController
{
    private $entityManager;
    private $compteRepository;

    public function __construct(
        EntityManagerInterface $entityManager,
        COMPTERepository $compteRepository
    ) {
        $this->entityManager = $entityManager;
        $this->compteRepository = $compteRepository;
    }

    #[Route('/login', name: 'api_auth_login', methods: ['POST'])]
    public function login(Request $request): JsonResponse
    {
        $data = json_decode($request->getContent(), true);

        // Validate required fields
        if (!isset($data['email']) || !isset($data['password'])) {
            return $this->json([
                'status' => 'error',
                'message' => 'Email and password are required'
            ], Response::HTTP_BAD_REQUEST);
        }

        try {
            // Find user by email
            $user = $this->compteRepository->findOneBy(['email' => $data['email']]);

            if (!$user) {
                return $this->json([
                    'status' => 'error',
                    'message' => 'Invalid credentials'
                ], Response::HTTP_UNAUTHORIZED);
            }

            // Verify password
            if (!password_verify($data['password'], $user->getPasswdHash())) {
                return $this->json([
                    'status' => 'error',
                    'message' => 'Invalid credentials'
                ], Response::HTTP_UNAUTHORIZED);
            }

            // 🔄 NOUVEAU : Déterminer les rôles utilisateur (structure simplifiée)
            $userRoles = [];

            try {
                if ($user->getParticulier() && ($user->getParticulier()->getStatus() === 'active' || $user->getParticulier()->getStatus() === null)) {
                    $userRoles[] = 'particulier';
                }
                if ($user->getLivreur() && ($user->getLivreur()->getStatus() === 'active' || $user->getLivreur()->getStatus() === null)) {
                    $userRoles[] = 'livreur';
                }
                if ($user->getPrestataire() && ($user->getPrestataire()->getStatus() === 'active' || $user->getPrestataire()->getStatus() === null)) {
                    $userRoles[] = 'prestataire';
                }
                if ($user->getCommercant() && ($user->getCommercant()->getStatus() === 'active' || $user->getCommercant()->getStatus() === null)) {
                    $userRoles[] = 'commercant';
                }
                if ($user->getAdmin() && ($user->getAdmin()->getStatus() === 'active' || $user->getAdmin()->getStatus() === null)) {
                    $userRoles[] = 'admin';
                }
            } catch (\Exception $e) {
                // Si erreur avec les relations, on continue avec les rôles par défaut
            }

            // Si aucun rôle trouvé, par défaut particulier
            if (empty($userRoles)) {
                $userRoles = ['particulier'];
            }

            return $this->json([
                'status' => 'success',
                'message' => 'Login successful',
                'data' => [
                    'user' => [
                        'id' => $user->getId(),
                        'email' => $user->getEmail(),
                        'nom' => $user->getNom(),
                        'prenom' => $user->getPrenom(),
                        'roles' => $userRoles
                    ]
                ],
            ], Response::HTTP_OK);
        } catch (\Exception $e) {
            return $this->json([
                'status' => 'error',
                'message' => 'Error during authentication: ' . $e->getMessage(),
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
}
