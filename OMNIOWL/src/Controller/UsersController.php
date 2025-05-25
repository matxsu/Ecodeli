<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\HttpClient\HttpClientInterface;

final class UsersController extends AbstractController
{
    private $httpClient;

    public function __construct(HttpClientInterface $httpClient)
    {
        $this->httpClient = $httpClient;
    }

    #[Route('/users', name: 'users.index')]
    public function index(): Response
    {
        // Appel à l'API interne pour récupérer tous les utilisateurs
        $response = $this->httpClient->request('GET', 'http://localhost:8000/api/users');
        $data = json_decode($response->getContent(), true);

        $users = $data['data'] ?? [];

        return $this->render('users/index.html.twig', [
            'controller_name' => 'UsersController on the index page',
            'users' => $users,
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

            // Appel à l'API pour créer un utilisateur
            $response = $this->httpClient->request('POST', 'http://localhost:8000/api/users', [
                'json' => $userData
            ]);

            $statusCode = $response->getStatusCode();

            if ($statusCode === 201) {
                $this->addFlash('success', 'Utilisateur créé avec succès!');
                return $this->redirectToRoute('users.index');
            } else {
                $responseData = json_decode($response->getContent(), true);
                $this->addFlash('error', 'Erreur: ' . ($responseData['message'] ?? 'Une erreur est survenue'));
            }
        }

        return $this->render('users/create.html.twig', [
            'controller_name' => 'UsersController on the create page',
        ]);
    }

    #[Route('/users/{id}', name: 'users.show')]
    public function show(int $id): Response
    {
        // Appel à l'API pour récupérer un utilisateur spécifique
        try {
            $response = $this->httpClient->request('GET', "http://localhost:8000/api/users/{$id}");
            $data = json_decode($response->getContent(), true);

            if ($response->getStatusCode() !== 200 || $data['status'] === 'error') {
                throw $this->createNotFoundException('L\'utilisateur n\'existe pas');
            }

            $user = $data['data'];

            return $this->render('users/show.html.twig', [
                'controller_name' => 'UsersController on the show page',
                'user' => $user,
            ]);
        } catch (\Exception $e) {
            throw $this->createNotFoundException('L\'utilisateur n\'existe pas');
        }
    }
}
