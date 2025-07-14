<?php

namespace App\Controller\Api;

use App\Entity\TRAJETS;
use App\Entity\LIVREUR; // On utilise LIVREUR car il peut aussi faire des trajets (conducteur)
use App\Entity\ANNONCESTRAJETS;
use App\Entity\EVENEMENT;
use App\Repository\TRAJETSRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Serializer\SerializerInterface;
use Doctrine\ORM\EntityManagerInterface;

#[Route('/api/trajets')]
class TrajetsApiController extends AbstractController
{
	private $serializer;
	private $entityManager;
	private $trajetsRepository;

	public function __construct(
		SerializerInterface $serializer,
		EntityManagerInterface $entityManager,
		TRAJETSRepository $trajetsRepository
	) {
		$this->serializer = $serializer;
		$this->entityManager = $entityManager;
		$this->trajetsRepository = $trajetsRepository;
	}

	/**
	 * 🆕 Helper : Créer un événement automatiquement après création d'un trajet
	 */
	private function createEvenementFromTrajet(TRAJETS $trajet): EVENEMENT
	{
		$evenement = new EVENEMENT();

		// Mapper les données du trajet vers l'événement
		$evenement->setTimestampDebut($trajet->getDateHeureDebut());
		$evenement->setDuree($trajet->getDureePrevu());
		$evenement->setCompte($trajet->getTransporteur()->getCompte());
		$evenement->setAnnonce($trajet->getAnnonceTrajet()->getAnnonceParent());
		$evenement->setTypeEvenement(\App\Enum\TypeEvenement::TRAJET);

		$this->entityManager->persist($evenement);

		return $evenement;
	}

	#[Route('', name: 'api_trajets_index', methods: ['GET'])]
	public function index(): JsonResponse
	{
		$trajets = $this->trajetsRepository->findAll();

		return $this->json([
			'status' => 'success',
			'data' => $trajets,
		], Response::HTTP_OK);
	}

	#[Route('/{id}', name: 'api_trajets_show', methods: ['GET'])]
	public function show(int $id): JsonResponse
	{
		$trajet = $this->trajetsRepository->find($id);

		if (!$trajet) {
			return $this->json([
				'status' => 'error',
				'message' => 'Trajet not found',
			], Response::HTTP_NOT_FOUND);
		}

		return $this->json([
			'status' => 'success',
			'data' => $trajet,
		], Response::HTTP_OK);
	}

	#[Route('', name: 'api_trajets_create', methods: ['POST'])]
	public function create(Request $request): JsonResponse
	{
		$data = json_decode($request->getContent(), true);

		// Validate required fields
		if (!isset($data['annonce_trajet_id']) || !isset($data['conducteur_id'])) {
			return $this->json([
				'status' => 'error',
				'message' => 'Missing required fields: annonce_trajet_id and conducteur_id are required',
			], Response::HTTP_BAD_REQUEST);
		}

		try {
			$entityManager = $this->entityManager;

			// Get the required entities
			$annonceTrajet = $entityManager->getRepository(ANNONCESTRAJETS::class)
				->find($data['annonce_trajet_id']);

			if (!$annonceTrajet) {
				return $this->json([
					'status' => 'error',
					'message' => 'Annonce de trajet not found',
				], Response::HTTP_BAD_REQUEST);
			}

			$conducteur = $entityManager->getRepository(LIVREUR::class)
				->find($data['conducteur_id']);

			if (!$conducteur) {
				return $this->json([
					'status' => 'error',
					'message' => 'Conducteur not found',
				], Response::HTTP_BAD_REQUEST);
			}

			// Check if a trajet already exists for this announcement
			$existingTrajet = $annonceTrajet->getTrajet();
			if ($existingTrajet) {
				return $this->json([
					'status' => 'error',
					'message' => 'A trajet already exists for this announcement',
				], Response::HTTP_BAD_REQUEST);
			}

			// Create the new trajet
			$trajet = new TRAJETS();
			$trajet->setAnnonceTrajet($annonceTrajet);
			$trajet->setTransporteur($conducteur);

			// Set departure time if provided
			if (isset($data['heure_depart'])) {
				$trajet->setDateHeureDebut(new \DateTime($data['heure_depart']));
			} else {
				$trajet->setDateHeureDebut(new \DateTime());
			}

			// Set estimated duration if provided
			if (isset($data['duree_estimee'])) {
				$trajet->setDureePrevu(new \DateTime($data['duree_estimee']));
			} else {
				// Default to 1 hour if not specified
				$trajet->setDureePrevu(new \DateTime('01:00:00'));
			}

			// Set optional fields if provided
			if (isset($data['note'])) {
				$trajet->setNote($data['note']);
			}

			if (isset($data['commentaire'])) {
				$trajet->setCommentaire($data['commentaire']);
			}

			// Persist the entity
			$entityManager->persist($trajet);

			// ✅ Changer le statut de l'annonce à ACCEPTEE
			$annonce = $annonceTrajet->getAnnonceParent();
			$annonce->setStatut(\App\Enum\StatutAnnonce::ACCEPTEE);
			$entityManager->persist($annonce);

			$entityManager->flush();

			// ✅ Créer l'événement automatiquement après le trajet
			$evenement = $this->createEvenementFromTrajet($trajet);
			$entityManager->flush(); // Flush pour persister l'événement

			return $this->json([
				'status' => 'success',
				'message' => 'Trajet created successfully with event',
				'data' => [
					'trajet_id' => $trajet->getId(),
					'evenement_id' => $evenement->getId(),
					'annonce_id' => $annonce->getId(),
					'conducteur_id' => $conducteur->getId(),
					'conducteur_compte_id' => $conducteur->getCompte()->getId(),
					'heure_depart' => $trajet->getDateHeureDebut()->format('Y-m-d H:i:s'),
					'duree_estimee' => $trajet->getDureePrevu()->format('H:i:s'),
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
				'message' => 'Error creating trajet: ' . $e->getMessage(),
			], Response::HTTP_INTERNAL_SERVER_ERROR);
		}
	}

	#[Route('/{id}/status', name: 'api_trajets_update_status', methods: ['PATCH'])]
	public function updateStatus(int $id, Request $request): JsonResponse
	{
		$trajet = $this->trajetsRepository->find($id);

		if (!$trajet) {
			return $this->json([
				'status' => 'error',
				'message' => 'Trajet not found',
			], Response::HTTP_NOT_FOUND);
		}

		$data = json_decode($request->getContent(), true);

		try {
			// Update fields based on what's provided in the request
			if (isset($data['heure_depart'])) {
				$trajet->setDateHeureDebut(new \DateTime($data['heure_depart']));
			}

			if (isset($data['duree_estimee'])) {
				$trajet->setDureePrevu(new \DateTime($data['duree_estimee']));
			}

			if (isset($data['note'])) {
				$trajet->setNote($data['note']);
			}

			if (isset($data['commentaire'])) {
				$trajet->setCommentaire($data['commentaire']);
			}

			$this->entityManager->flush();

			return $this->json([
				'status' => 'success',
				'message' => 'Trajet updated successfully',
				'data' => $trajet,
			], Response::HTTP_OK);
		} catch (\Exception $e) {
			return $this->json([
				'status' => 'error',
				'message' => 'Error updating trajet: ' . $e->getMessage(),
			], Response::HTTP_INTERNAL_SERVER_ERROR);
		}
	}

	#[Route('/{id}', name: 'api_trajets_delete', methods: ['DELETE'])]
	public function delete(int $id): JsonResponse
	{
		$trajet = $this->trajetsRepository->find($id);

		if (!$trajet) {
			return $this->json([
				'status' => 'error',
				'message' => 'Trajet not found',
			], Response::HTTP_NOT_FOUND);
		}

		$this->entityManager->remove($trajet);
		$this->entityManager->flush();

		return $this->json([
			'status' => 'success',
			'message' => 'Trajet deleted successfully',
		], Response::HTTP_OK);
	}

	#[Route('/by-conducteur/{conducteur_id}', name: 'api_trajets_by_conducteur', methods: ['GET'])]
	public function getTrajetsByConducteur(int $conducteur_id): JsonResponse
	{
		// Query trajets by conducteur ID
		$trajets = $this->trajetsRepository->findBy(['conducteur' => $conducteur_id]);

		return $this->json([
			'status' => 'success',
			'data' => $trajets,
		], Response::HTTP_OK);
	}
}
