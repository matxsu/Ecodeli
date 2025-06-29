<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Contracts\HttpClient\HttpClientInterface;

#[Route('/livraison')]
class LivraisonController extends AbstractController
{
    private HttpClientInterface $httpClient;

    public function __construct(HttpClientInterface $httpClient)
    {
        $this->httpClient = $httpClient;
    }

    #[Route('/', name: 'app_livraison_index', methods: ['GET'])]
    public function index(): Response
    {
        try {
            // Récupérer toutes les livraisons via API
            $response = $this->httpClient->request('GET', 'http://localhost:727/api/livraisons');
            $data = $response->toArray();

            return $this->render('livraisons/index.html.twig', [
                'livraisons' => $data['data'] ?? [],
            ]);
        } catch (\Exception $e) {
            $this->addFlash('error', 'Erreur lors du chargement des livraisons: ' . $e->getMessage());
            return $this->render('livraisons/index.html.twig', [
                'livraisons' => [],
            ]);
        }
    }

    #[Route('/new', name: 'app_livraison_new', methods: ['GET', 'POST'])]
    public function new(Request $request): Response
    {
        if ($request->isMethod('POST')) {
            try {
                // Préparer les données pour l'API
                $livraisonData = [
                    'nom' => $request->request->get('nom'),
                    'prenom' => $request->request->get('prenom'),
                    'telephone' => $request->request->get('telephone'),
                    'adresse_livraison' => $request->request->get('adresseLivraison'),
                    'point_relais' => $request->request->get('pointRelais'),
                    'instructions_client' => $request->request->get('instructionsClient'),
                    'type_colis' => $request->request->get('typeColis'),
                    'poids_colis' => (float)$request->request->get('poidsColis'),
                    'nom_expediteur' => $request->request->get('nomExpediteur'),
                    'prenom_expediteur' => $request->request->get('prenomExpediteur'),
                    'telephone_expediteur' => $request->request->get('telephoneExpediteur'),
                    'adresse_expediteur' => $request->request->get('adresseExpediteur'),
                    'instructions_expediteur' => $request->request->get('instructionsExpediteur')
                ];

                // Créer la livraison via API
                $response = $this->httpClient->request('POST', 'http://localhost:727/api/livraisons', [
                    'json' => $livraisonData
                ]);

                $data = $response->toArray();

                if ($data['status'] === 'success') {
                    $this->addFlash('success', 'Votre demande de livraison a été enregistrée avec succès !');
                    return $this->redirectToRoute('app_livraison_index');
                } else {
                    $this->addFlash('error', 'Erreur lors de la création: ' . ($data['message'] ?? 'Erreur inconnue'));
                }
            } catch (\Exception $e) {
                $this->addFlash('error', 'Erreur de connexion: ' . $e->getMessage());
            }
        }

        return $this->render('livraisons/new.html.twig');
    }

    #[Route('/{id}', name: 'app_livraison_show', methods: ['GET'])]
    public function show(int $id): Response
    {
        try {
            // Récupérer la livraison via API
            $response = $this->httpClient->request('GET', "http://localhost:727/api/livraisons/{$id}");
            $data = $response->toArray();

            if ($data['status'] === 'success') {
                return $this->render('livraisons/show.html.twig', [
                    'livraison' => $data['data'],
                ]);
            } else {
                throw $this->createNotFoundException('La livraison n\'existe pas');
            }
        } catch (\Exception $e) {
            throw $this->createNotFoundException('La livraison n\'existe pas');
        }
    }

    #[Route('/{id}/edit', name: 'app_livraison_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, int $id): Response
    {
        try {
            // Récupérer la livraison actuelle via API
            $response = $this->httpClient->request('GET', "http://localhost:727/api/livraisons/{$id}");
            $data = $response->toArray();

            if ($data['status'] !== 'success') {
                throw $this->createNotFoundException('La livraison n\'existe pas');
            }

            $livraison = $data['data'];

            if ($request->isMethod('POST')) {
                // Préparer les données mises à jour pour l'API
                $livraisonData = [
                    'nom' => $request->request->get('nom'),
                    'prenom' => $request->request->get('prenom'),
                    'telephone' => $request->request->get('telephone'),
                    'adresse_livraison' => $request->request->get('adresseLivraison'),
                    'point_relais' => $request->request->get('pointRelais'),
                    'instructions_client' => $request->request->get('instructionsClient'),
                    'type_colis' => $request->request->get('typeColis'),
                    'poids_colis' => (float)$request->request->get('poidsColis'),
                    'nom_expediteur' => $request->request->get('nomExpediteur'),
                    'prenom_expediteur' => $request->request->get('prenomExpediteur'),
                    'telephone_expediteur' => $request->request->get('telephoneExpediteur'),
                    'adresse_expediteur' => $request->request->get('adresseExpediteur'),
                    'instructions_expediteur' => $request->request->get('instructionsExpediteur')
                ];

                // Mettre à jour la livraison via API
                $updateResponse = $this->httpClient->request('PUT', "http://localhost:727/api/livraisons/{$id}", [
                    'json' => $livraisonData
                ]);

                $updateData = $updateResponse->toArray();

                if ($updateData['status'] === 'success') {
                    $this->addFlash('success', 'La livraison a été mise à jour avec succès !');
                    return $this->redirectToRoute('app_livraison_show', ['id' => $id]);
                } else {
                    $this->addFlash('error', 'Erreur lors de la mise à jour: ' . ($updateData['message'] ?? 'Erreur inconnue'));
                }
            }

            return $this->render('livraisons/edit.html.twig', [
                'livraison' => $livraison,
            ]);
        } catch (\Exception $e) {
            throw $this->createNotFoundException('La livraison n\'existe pas');
        }
    }
}
