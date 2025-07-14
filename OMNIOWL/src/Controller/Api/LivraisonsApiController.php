<?php

namespace App\Controller\Api;

use App\Entity\LIVRAISONS;
use App\Entity\LIVREUR;
use App\Entity\ANNONCESLIVRAISONS;
use App\Entity\STATUTLIVRAISON;
use App\Entity\EVENEMENT; // ✅ Ajout pour les événements
use App\Repository\LIVRAISONSRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Serializer\SerializerInterface;
use Doctrine\ORM\EntityManagerInterface;

#[Route('/api/livraisons')]
class LivraisonsApiController extends AbstractController
{
	private $serializer;
	private $entityManager;
	private $livraisonsRepository;

	public function __construct(
		SerializerInterface $serializer,
		EntityManagerInterface $entityManager,
		LIVRAISONSRepository $livraisonsRepository
	) {
		$this->serializer = $serializer;
		$this->entityManager = $entityManager;
		$this->livraisonsRepository = $livraisonsRepository;
	}

	/**
	 * 🆕 Helper : Créer un événement automatiquement après création d'une livraison
	 */
	private function createEvenementFromLivraison(LIVRAISONS $livraison): EVENEMENT
	{
		$evenement = new EVENEMENT();

		// Mapper les données de la livraison vers l'événement
		$evenement->setTimestampDebut($livraison->getHeureDepartReel());
		$evenement->setDuree($livraison->getDureeTotale());
		$evenement->setCompte($livraison->getLivreur()->getCompte());
		$evenement->setAnnonce($livraison->getAnnonceLivraison()->getAnnonceParent());
		$evenement->setTypeEvenement(\App\Enum\TypeEvenement::LIVRAISON);

		$this->entityManager->persist($evenement);

		return $evenement;
	}

	#[Route('', name: 'api_livraisons_index', methods: ['GET'])]
	public function index(): JsonResponse
	{
		$livraisons = $this->livraisonsRepository->findAll();

		return $this->json([
			'status' => 'success',
			'data' => $livraisons,
		], Response::HTTP_OK, [], ['groups' => 'livraison:read']);
	}

	#[Route('/{id}', name: 'api_livraisons_show', methods: ['GET'])]
	public function show(int $id): JsonResponse
	{
		$livraison = $this->livraisonsRepository->find($id);

		if (!$livraison) {
			return $this->json([
				'status' => 'error',
				'message' => 'Livraison not found',
			], Response::HTTP_NOT_FOUND);
		}

		return $this->json([
			'status' => 'success',
			'data' => $livraison,
		], Response::HTTP_OK, [], ['groups' => 'livraison:read']);
	}

	#[Route('', name: 'api_livraisons_create', methods: ['POST'])]
	public function create(Request $request): JsonResponse
	{
		$data = json_decode($request->getContent(), true);

		// Validate required fields
		if (!isset($data['annonce_livraison_id']) || !isset($data['livreur_id'])) {
			return $this->json([
				'status' => 'error',
				'message' => 'Missing required fields: annonce_livraison_id and livreur_id are required',
			], Response::HTTP_BAD_REQUEST);
		}

		try {
			$entityManager = $this->entityManager;

			// Get the required entities
			$annonceLivraison = $entityManager->getRepository(ANNONCESLIVRAISONS::class)
				->find($data['annonce_livraison_id']);

			if (!$annonceLivraison) {
				return $this->json([
					'status' => 'error',
					'message' => 'Annonce de livraison not found',
				], Response::HTTP_BAD_REQUEST);
			}

			$livreur = $entityManager->getRepository(LIVREUR::class)
				->find($data['livreur_id']);

			if (!$livreur) {
				return $this->json([
					'status' => 'error',
					'message' => 'Livreur not found',
				], Response::HTTP_BAD_REQUEST);
			}

			// Check if a delivery already exists for this announcement
			$existingLivraison = $annonceLivraison->getLivraison();
			if ($existingLivraison) {
				return $this->json([
					'status' => 'error',
					'message' => 'A delivery already exists for this announcement',
				], Response::HTTP_BAD_REQUEST);
			}

			// Create the new delivery
			$livraison = new LIVRAISONS();
			$livraison->setAnnonceLivraison($annonceLivraison);
			$livraison->setLivreur($livreur);

			// Set current time as departure time if provided
			if (isset($data['heure_depart'])) {
				$livraison->setHeureDepartReel(new \DateTime($data['heure_depart']));
			} else {
				$livraison->setHeureDepartReel(new \DateTime());
			}

			// Set expected duration if provided
			if (isset($data['duree_prevu'])) {
				$livraison->setDureePrevu(new \DateTime($data['duree_prevu']));
			}

			// Set total duration (required field)
			if (isset($data['duree_totale'])) {
				$livraison->setDureeTotale(new \DateTime($data['duree_totale']));
			} else {
				// Default to 1 hour if not specified
				$livraison->setDureeTotale(new \DateTime('01:00:00'));
			}

			// Set optional fields if provided
			if (isset($data['note'])) {
				$livraison->setNote($data['note']);
			}

			if (isset($data['commentaire'])) {
				$livraison->setCommentaire($data['commentaire']);
			}

			// Persist the entity
			$entityManager->persist($livraison);

			// ✅ Changer le statut de l'annonce à ACCEPTEE
			$annonce = $annonceLivraison->getAnnonceParent();
			$annonce->setStatut(\App\Enum\StatutAnnonce::ACCEPTEE);
			$entityManager->persist($annonce);

			$entityManager->flush();

			// ✅ Créer l'événement automatiquement après la livraison
			$evenement = $this->createEvenementFromLivraison($livraison);
			$entityManager->flush(); // Flush pour persister l'événement

			return $this->json([
				'status' => 'success',
				'message' => 'Livraison created successfully with event',
				'data' => [
					'livraison_id' => $livraison->getId(),
					'evenement_id' => $evenement->getId(),
					'annonce_id' => $annonce->getId(),
					'livreur_id' => $livreur->getId(),
					'livreur_compte_id' => $livreur->getCompte()->getId(),
					'heure_depart_reel' => $livraison->getHeureDepartReel()->format('Y-m-d H:i:s'),
					'duree_totale' => $livraison->getDureeTotale()->format('H:i:s'),
					'evenement' => [
						'timestamp_debut' => $evenement->getTimestampDebut()->format('Y-m-d H:i:s'),
						'duree' => $evenement->getDuree()->format('H:i:s'),
						'type_evenement' => $evenement->getTypeEvenement()->value
					],
					'annonce_statut' => 'ACCEPTEE'
				]
			], Response::HTTP_CREATED);
		} catch (\Exception $e) {
			return $this->json([
				'status' => 'error',
				'message' => 'Error creating livraison: ' . $e->getMessage(),
			], Response::HTTP_INTERNAL_SERVER_ERROR);
		}
	}

	#[Route('/{id}/status', name: 'api_livraisons_update_status', methods: ['PATCH'])]
	public function updateStatus(int $id, Request $request): JsonResponse
	{
		$livraison = $this->livraisonsRepository->find($id);

		if (!$livraison) {
			return $this->json([
				'status' => 'error',
				'message' => 'Livraison not found',
			], Response::HTTP_NOT_FOUND);
		}

		$data = json_decode($request->getContent(), true);

		try {
			// Update fields based on what's provided in the request
			if (isset($data['heure_depart_reel'])) {
				$livraison->setHeureDepartReel(new \DateTime($data['heure_depart_reel']));
			}

			if (isset($data['duree_prevu'])) {
				$livraison->setDureePrevu(new \DateTime($data['duree_prevu']));
			}

			if (isset($data['duree_totale'])) {
				$livraison->setDureeTotale(new \DateTime($data['duree_totale']));
			}

			if (isset($data['note'])) {
				$livraison->setNote($data['note']);
			}

			if (isset($data['commentaire'])) {
				$livraison->setCommentaire($data['commentaire']);
			}

			$this->entityManager->flush();

			return $this->json([
				'status' => 'success',
				'message' => 'Livraison updated successfully',
				'data' => $livraison,
			], Response::HTTP_OK, [], ['groups' => 'livraison:read']);
		} catch (\Exception $e) {
			return $this->json([
				'status' => 'error',
				'message' => 'Error updating livraison: ' . $e->getMessage(),
			], Response::HTTP_INTERNAL_SERVER_ERROR);
		}
	}

	#[Route('/{id}', name: 'api_livraisons_delete', methods: ['DELETE'])]
	public function delete(int $id): JsonResponse
	{
		$livraison = $this->livraisonsRepository->find($id);

		if (!$livraison) {
			return $this->json([
				'status' => 'error',
				'message' => 'Livraison not found',
			], Response::HTTP_NOT_FOUND);
		}

		$this->entityManager->remove($livraison);
		$this->entityManager->flush();

		return $this->json([
			'status' => 'success',
			'message' => 'Livraison deleted successfully',
		], Response::HTTP_OK);
	}

	#[Route('/by-livreur/{livreur_id}', name: 'api_livraisons_by_livreur', methods: ['GET'])]
	public function getLivraisonsByLivreur(int $livreur_id): JsonResponse
	{
		// In a real implementation, you would query livraisons by livreur ID
		$livraisons = $this->livraisonsRepository->findBy(['livreur' => $livreur_id]);

		return $this->json([
			'status' => 'success',
			'data' => $livraisons,
		], Response::HTTP_OK, [], ['groups' => 'livraison:read']);
	}
}
