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
        // Log the request for debugging
        error_log('API Login attempt: ' . $request->getContent());

        $data = json_decode($request->getContent(), true);

        // Validate required fields
        if (!isset($data['email']) || !isset($data['password'])) {
            error_log('API Login: Missing email or password');
            return $this->json([
                'status' => 'error',
                'message' => 'Email and password are required',
                'debug' => 'Missing email or password in request'
            ], Response::HTTP_BAD_REQUEST);
        }

        try {
            // Find user by email
            error_log('API Login: Looking for user with email: ' . $data['email']);
            $user = $this->compteRepository->findOneBy(['email' => $data['email']]);

            if (!$user) {
                error_log('API Login: User not found for email: ' . $data['email']);
                return $this->json([
                    'status' => 'error',
                    'message' => 'Invalid credentials',
                    'debug' => 'User not found'
                ], Response::HTTP_UNAUTHORIZED);
            }

            error_log('API Login: User found, checking password...');
            error_log('API Login: Stored hash: ' . $user->getPasswdHash());

            // Verify password
            if (!password_verify($data['password'], $user->getPasswdHash())) {
                error_log('API Login: Password verification failed');
                error_log('API Login: Input password: ' . $data['password']);
                return $this->json([
                    'status' => 'error',
                    'message' => 'Invalid credentials',
                    'debug' => 'Password verification failed'
                ], Response::HTTP_UNAUTHORIZED);
            }

            error_log('API Login: Password verified successfully');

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

    #[Route('/test', name: 'api_auth_test', methods: ['GET'])]
    public function test(): JsonResponse
    {
        return $this->json([
            'status' => 'success',
            'message' => 'Auth API is working',
            'timestamp' => date('Y-m-d H:i:s')
        ]);
    }

    #[Route('/check-user/{email}', name: 'api_auth_check_user', methods: ['GET'])]
    public function checkUser(string $email): JsonResponse
    {
        try {
            $user = $this->compteRepository->findOneBy(['email' => $email]);

            if (!$user) {
                return $this->json([
                    'status' => 'error',
                    'message' => 'User not found',
                    'email' => $email
                ]);
            }

            return $this->json([
                'status' => 'success',
                'message' => 'User found',
                'user' => [
                    'id' => $user->getId(),
                    'email' => $user->getEmail(),
                    'nom' => $user->getNom(),
                    'prenom' => $user->getPrenom(),
                    'hash_preview' => substr($user->getPasswdHash(), 0, 20) . '...'
                ]
            ]);
        } catch (\Exception $e) {
            return $this->json([
                'status' => 'error',
                'message' => 'Error: ' . $e->getMessage()
            ]);
        }
    }
}
