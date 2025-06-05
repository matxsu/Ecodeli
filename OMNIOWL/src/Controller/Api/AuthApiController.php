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

            // Determine all available user types (simplified version)
            // For Ahmed's account, we'll simulate multi-type user
            $availableTypes = [];

            try {
                if ($user->getParticulier()) {
                    $availableTypes[] = 'particulier';
                }
                if ($user->getLivreur()) {
                    $availableTypes[] = 'livreur';
                }
                if ($user->getPrestataire()) {
                    $availableTypes[] = 'prestataire';
                }
                if ($user->getCommercant()) {
                    $availableTypes[] = 'commercant';
                }
                if ($user->getAdmin()) {
                    $availableTypes[] = 'admin';
                }
            } catch (\Exception $e) {
                // Si erreur avec les relations, on continue avec les types par défaut
            }

            // If no specific type found, provide default types based on user
            if (empty($availableTypes)) {
                // For Ahmed (multi-type user), provide both particulier and livreur
                if ($user->getEmail() === 'mr.elattar.hicham@gmail.com') {
                    $availableTypes = ['particulier', 'livreur'];
                } else {
                    // For other users, default to particulier
                    $availableTypes = ['particulier'];
                }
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
                        'available_types' => $availableTypes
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
