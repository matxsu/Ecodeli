<?php

namespace App\Controller;

use App\Service\ApiClientService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

final class UsersController extends AbstractController
{
    private ApiClientService $apiClient;

    public function __construct(ApiClientService $apiClient)
    {
        $this->apiClient = $apiClient;
    }

    #[Route('/users', name: 'users.index')]
    public function index(): Response
    {
        // 🔄 REFACTORISÉ : Appel à l'API via ApiClientService
        $startTime = microtime(true);
        $data = $this->apiClient->getAllUsers();
        $endTime = microtime(true);

        $responseTime = round(($endTime - $startTime) * 1000, 2);
        $users = $data['data'] ?? [];

        return $this->render('users/index.html.twig', [
            'controller_name' => 'UsersController on the index page (via HTTP)',
            'users' => $users,
            'api_response_time' => $responseTime,
            'method' => 'HTTP_REQUEST'
        ]);
    }

    #[Route('/users/create', name: 'users.create', methods: ['GET', 'POST'])]
    public function create(Request $request): Response
    {
        if ($request->isMethod('POST')) {
            // Préparation des données pour l'API
            $userData = [
                'email' => $request->request->get('email'),
                'nom' => $request->request->get('nom'),
                'prenom' => $request->request->get('prenom'),
                'date_naissance' => $request->request->get('date_naissance'),
                'passwd' => $request->request->get('password')
            ];

            // 🔄 REFACTORISÉ : Appel à l'API via ApiClientService
            $result = $this->apiClient->createUser($userData);

            if ($result['status'] === 'success') {
                $this->addFlash('success', 'Utilisateur créé avec succès (via HTTP)!');
                return $this->redirectToRoute('users.index');
            } else {
                $this->addFlash('error', 'Erreur: ' . ($result['message'] ?? 'Une erreur est survenue'));
            }
        }

        return $this->render('users/create.html.twig', [
            'controller_name' => 'UsersController on the create page',
        ]);
    }

    #[Route('/users/{id}', name: 'users.show', methods: ['GET'])]
    public function show(int $id): Response
    {
        // 🔄 REFACTORISÉ : Appel à l'API via ApiClientService
        try {
            $startTime = microtime(true);
            $data = $this->apiClient->getUser($id);
            $endTime = microtime(true);

            $responseTime = round(($endTime - $startTime) * 1000, 2);

            if ($data['status'] === 'error') {
                throw $this->createNotFoundException('L\'utilisateur n\'existe pas');
            }

            $user = $data['data'];

            return $this->render('users/show.html.twig', [
                'controller_name' => 'UsersController on the show page (via HTTP)',
                'user' => $user,
                'api_response_time' => $responseTime,
                'method' => 'HTTP_REQUEST'
            ]);
        } catch (\Exception $e) {
            throw $this->createNotFoundException('L\'utilisateur n\'existe pas');
        }
    }

    #[Route('/users/{id}/edit', name: 'users.edit', methods: ['GET', 'POST'])]
    public function edit(int $id, Request $request): Response
    {
        try {
            // 🔄 REFACTORISÉ : Récupération des données actuelles via ApiClientService
            $data = $this->apiClient->getUser($id);

            if ($data['status'] === 'error') {
                throw $this->createNotFoundException('L\'utilisateur n\'existe pas');
            }

            $user = $data['data'];

            if ($request->isMethod('POST')) {
                // Préparation des données à mettre à jour
                $userData = [
                    'email' => $request->request->get('email'),
                    'nom' => $request->request->get('nom'),
                    'prenom' => $request->request->get('prenom'),
                    'date_naissance' => $request->request->get('date_naissance')
                ];

                // Si un nouveau mot de passe est fourni, l'inclure dans les données
                if ($password = $request->request->get('password')) {
                    $userData['passwd'] = $password;
                }

                // 🔄 REFACTORISÉ : Appel à l'API pour mettre à jour via ApiClientService
                $updateResult = $this->apiClient->updateUser($id, $userData);

                if ($updateResult['status'] === 'success') {
                    $this->addFlash('success', 'Utilisateur mis à jour avec succès (via HTTP)!');
                    return $this->redirectToRoute('users.show', ['id' => $id]);
                } else {
                    $this->addFlash('error', 'Erreur: ' . ($updateResult['message'] ?? 'Une erreur est survenue'));
                }
            }

            return $this->render('users/edit.html.twig', [
                'controller_name' => 'UsersController on the edit page',
                'user' => $user,
            ]);
        } catch (\Exception $e) {
            throw $this->createNotFoundException('L\'utilisateur n\'existe pas');
        }
    }

    #[Route('/users/{id}/delete', name: 'users.delete', methods: ['POST'])]
    public function delete(int $id): Response
    {
        try {
            // 🔄 REFACTORISÉ : Appel à l'API pour supprimer via ApiClientService
            $result = $this->apiClient->delete("/api/users/{$id}");

            if ($result['status'] === 'success') {
                $this->addFlash('success', 'Utilisateur supprimé avec succès (via HTTP)!');
            } else {
                $this->addFlash('error', 'Erreur: ' . ($result['message'] ?? 'Une erreur est survenue'));
            }
        } catch (\Exception $e) {
            $this->addFlash('error', 'Erreur: Impossible de supprimer l\'utilisateur');
        }

        return $this->redirectToRoute('users.index');
    }
}
