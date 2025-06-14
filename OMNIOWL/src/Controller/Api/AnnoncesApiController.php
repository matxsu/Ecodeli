<?php

namespace App\Controller\Api;

use App\Entity\ANNONCES;
use App\Entity\ANNONCESLIVRAISONS;
use App\Entity\ANNONCESPRESTATAIRE;
use App\Entity\ANNONCESTRAJETS;
use App\Repository\ANNONCESRepository;
use App\Repository\ANNONCESLIVRAISONSRepository;
use App\Repository\ANNONCESPRESTATAIRERepository;
use App\Repository\ANNONCESTRAJETSRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Serializer\SerializerInterface;
use Doctrine\ORM\EntityManagerInterface;
use App\Entity\COMPTE;
use App\Entity\LIEUXCONNU;
use App\Entity\COLIS;
use Symfony\Component\Serializer\Context\Normalizer\ObjectNormalizerContextBuilder;

#[Route('/api/annonces')]
class AnnoncesApiController extends AbstractController
{
	private $serializer;
	private $entityManager;
	private $annoncesRepository;
	private $annoncesLivraisonsRepository;
	private $annoncesPrestataireRepository;
	private $annoncesTrajetsRepository;

	public function __construct(
		SerializerInterface $serializer,
		EntityManagerInterface $entityManager,
		ANNONCESRepository $annoncesRepository,
		ANNONCESLIVRAISONSRepository $annoncesLivraisonsRepository,
		ANNONCESPRESTATAIRERepository $annoncesPrestataireRepository,
		ANNONCESTRAJETSRepository $annoncesTrajetsRepository
	) {
		$this->serializer = $serializer;
		$this->entityManager = $entityManager;
		$this->annoncesRepository = $annoncesRepository;
		$this->annoncesLivraisonsRepository = $annoncesLivraisonsRepository;
		$this->annoncesPrestataireRepository = $annoncesPrestataireRepository;
		$this->annoncesTrajetsRepository = $annoncesTrajetsRepository;
	}

	#[Route('', name: 'api_annonces_index', methods: ['GET'])]
	public function index(): JsonResponse
	{
		$annonces = $this->annoncesRepository->findAll();

		// Configuration du contexte pour éviter les références circulaires
		$context = [
			'groups' => ['annonce:read'],
			'circular_reference_handler' => function ($object) {
				return $object->getId();
			},
			'enable_max_depth' => true
		];

		return $this->json([
			'status' => 'success',
			'data' => $annonces,
		], Response::HTTP_OK, [], $context);
	}

	#[Route('/livraisons', name: 'api_annonces_livraisons_index', methods: ['GET'])]
	public function indexLivraisons(): JsonResponse
	{
		$annoncesLivraisons = $this->annoncesLivraisonsRepository->findAll();

		// Configuration du contexte pour éviter les références circulaires
		$context = [
			'groups' => ['annonce:read'],
			'circular_reference_handler' => function ($object) {
				return $object->getId();
			},
			'enable_max_depth' => true
		];

		return $this->json([
			'status' => 'success',
			'data' => $annoncesLivraisons,
		], Response::HTTP_OK, [], $context);
	}

	#[Route('/prestataires', name: 'api_annonces_prestataires_index', methods: ['GET'])]
	public function indexPrestataires(): JsonResponse
	{
		$annoncesPrestataires = $this->annoncesPrestataireRepository->findAll();

		// Configuration du contexte pour éviter les références circulaires
		$context = [
			'groups' => ['annonce:read'],
			'circular_reference_handler' => function ($object) {
				return $object->getId();
			},
			'enable_max_depth' => true
		];

		return $this->json([
			'status' => 'success',
			'data' => $annoncesPrestataires,
		], Response::HTTP_OK, [], $context);
	}

	#[Route('/trajets', name: 'api_annonces_trajets_index', methods: ['GET'])]
	public function indexTrajets(): JsonResponse
	{
		$annoncesTrajets = $this->annoncesTrajetsRepository->findAll();

		// Configuration du contexte pour éviter les références circulaires
		$context = [
			'groups' => ['annonce:read'],
			'circular_reference_handler' => function ($object) {
				return $object->getId();
			},
			'enable_max_depth' => true
		];

		return $this->json([
			'status' => 'success',
			'data' => $annoncesTrajets,
		], Response::HTTP_OK, [], $context);
	}

	#[Route('/livraisons', name: 'api_annonces_livraisons_create', methods: ['POST'])]
	public function createLivraison(Request $request): JsonResponse
	{
		$data = json_decode($request->getContent(), true);

		// Validate required fields
		if (
			!isset($data['titre']) || !isset($data['description']) || !isset($data['prix']) ||
			!isset($data['date_heure_debut']) || !isset($data['auteur_id']) ||
			!isset($data['lieu_depart_id']) || !isset($data['lieu_arrivee_id']) || !isset($data['colis_id'])
		) {
			return $this->json([
				'status' => 'error',
				'message' => 'Missing required fields',
			], Response::HTTP_BAD_REQUEST);
		}

		try {
			$entityManager = $this->entityManager;

			// Create parent Annonce first
			$annonce = new ANNONCES();
			$annonce->setTitre($data['titre']);
			$annonce->setDescription($data['description']);
			$annonce->setPrix($data['prix']);
			$annonce->setTimestampUpload(new \DateTimeImmutable());
			$annonce->setDateHeureDebutIntervalle(new \DateTime($data['date_heure_debut']));

			if (isset($data['date_heure_fin'])) {
				$annonce->setDateHeureFinIntervalle(new \DateTime($data['date_heure_fin']));
			}

			// Set statut to ACTIVE by default
			$annonce->setStatut(\App\Enum\StatutAnnonce::ACTIVE);

			// Set relationships
			$auteur = $entityManager->getRepository(COMPTE::class)->find($data['auteur_id']);
			if (!$auteur) {
				return $this->json([
					'status' => 'error',
					'message' => 'Auteur not found',
				], Response::HTTP_BAD_REQUEST);
			}
			$annonce->setAuteur($auteur);

			$lieuDepart = $entityManager->getRepository(LIEUXCONNU::class)->find($data['lieu_depart_id']);
			if (!$lieuDepart) {
				return $this->json([
					'status' => 'error',
					'message' => 'Lieu de départ not found',
				], Response::HTTP_BAD_REQUEST);
			}
			$annonce->setLieuDepartConnu($lieuDepart);

			// Create AnnonceLivraison
			$annonceLivraison = new ANNONCESLIVRAISONS();

			// Set relationships for AnnonceLivraison
			$lieuArrivee = $entityManager->getRepository(LIEUXCONNU::class)->find($data['lieu_arrivee_id']);
			if (!$lieuArrivee) {
				return $this->json([
					'status' => 'error',
					'message' => 'Lieu d\'arrivée not found',
				], Response::HTTP_BAD_REQUEST);
			}
			$annonceLivraison->setLieuArrivee($lieuArrivee);

			$colis = $entityManager->getRepository(COLIS::class)->find($data['colis_id']);
			if (!$colis) {
				return $this->json([
					'status' => 'error',
					'message' => 'Colis not found',
				], Response::HTTP_BAD_REQUEST);
			}
			$annonceLivraison->setColis($colis);

			// Set annonce_parent last to ensure bidirectional relationship
			$annonceLivraison->setAnnonceParent($annonce);

			// Persist both entities
			$entityManager->persist($annonce);
			$entityManager->persist($annonceLivraison);
			$entityManager->flush();

			// Configuration du contexte pour éviter les références circulaires
			$context = [
				'groups' => ['annonce:read'],
				'circular_reference_handler' => function ($object) {
					return $object->getId();
				},
				'enable_max_depth' => true
			];

			return $this->json([
				'status' => 'success',
				'message' => 'Annonce de livraison created successfully',
				'data' => $annonceLivraison,
			], Response::HTTP_CREATED, [], $context);
		} catch (\Exception $e) {
			return $this->json([
				'status' => 'error',
				'message' => 'Error creating annonce de livraison: ' . $e->getMessage(),
			], Response::HTTP_INTERNAL_SERVER_ERROR);
		}
	}

	#[Route('/prestataires', name: 'api_annonces_prestataires_create', methods: ['POST'])]
	public function createPrestataire(Request $request): JsonResponse
	{
		$data = json_decode($request->getContent(), true);

		// In a real implementation, you would validate the data and handle errors
		$annoncePrestataire = new ANNONCESPRESTATAIRE();
		// Set properties based on $data

		$this->entityManager->persist($annoncePrestataire);
		$this->entityManager->flush();

		// Configuration du contexte pour éviter les références circulaires
		$context = [
			'groups' => ['annonce:read'],
			'circular_reference_handler' => function ($object) {
				return $object->getId();
			},
			'enable_max_depth' => true
		];

		return $this->json([
			'status' => 'success',
			'message' => 'Annonce de prestataire created successfully',
			'data' => $annoncePrestataire,
		], Response::HTTP_CREATED, [], $context);
	}

	#[Route('/trajets', name: 'api_annonces_trajets_create', methods: ['POST'])]
	public function createTrajet(Request $request): JsonResponse
	{
		$data = json_decode($request->getContent(), true);

		// In a real implementation, you would validate the data and handle errors
		$annonceTrajet = new ANNONCESTRAJETS();
		// Set properties based on $data

		$this->entityManager->persist($annonceTrajet);
		$this->entityManager->flush();

		// Configuration du contexte pour éviter les références circulaires
		$context = [
			'groups' => ['annonce:read'],
			'circular_reference_handler' => function ($object) {
				return $object->getId();
			},
			'enable_max_depth' => true
		];

		return $this->json([
			'status' => 'success',
			'message' => 'Annonce de trajet created successfully',
			'data' => $annonceTrajet,
		], Response::HTTP_CREATED, [], $context);
	}

	#[Route('/{id}', name: 'api_annonces_show', methods: ['GET'])]
	public function show(int $id): JsonResponse
	{
		$annonce = $this->annoncesRepository->find($id);

		if (!$annonce) {
			return $this->json([
				'status' => 'error',
				'message' => 'Annonce not found',
			], Response::HTTP_NOT_FOUND);
		}

		// Configuration du contexte pour éviter les références circulaires
		$context = [
			'groups' => ['annonce:read'],
			'circular_reference_handler' => function ($object) {
				return $object->getId();
			},
			'enable_max_depth' => true
		];

		return $this->json([
			'status' => 'success',
			'data' => $annonce,
		], Response::HTTP_OK, [], $context);
	}

	#[Route('/livraisons/{id}', name: 'api_annonces_livraisons_update', methods: ['PUT'])]
	public function updateLivraison(int $id, Request $request): JsonResponse
	{
		$data = json_decode($request->getContent(), true);

		// Find the existing AnnonceLivraison
		$annonceLivraison = $this->annoncesLivraisonsRepository->find($id);
		if (!$annonceLivraison) {
			return $this->json([
				'status' => 'error',
				'message' => 'Annonce de livraison not found',
			], Response::HTTP_NOT_FOUND);
		}

		$annonce = $annonceLivraison->getAnnonceParent();
		if (!$annonce) {
			return $this->json([
				'status' => 'error',
				'message' => 'Parent annonce not found',
			], Response::HTTP_NOT_FOUND);
		}

		try {
			$entityManager = $this->entityManager;

			// Update parent Annonce
			if (isset($data['titre'])) {
				$annonce->setTitre($data['titre']);
			}
			if (isset($data['description'])) {
				$annonce->setDescription($data['description']);
			}
			if (isset($data['prix'])) {
				$annonce->setPrix($data['prix']);
			}
			if (isset($data['date_heure_debut'])) {
				$annonce->setDateHeureDebutIntervalle(new \DateTime($data['date_heure_debut']));
			}
			if (isset($data['date_heure_fin'])) {
				$annonce->setDateHeureFinIntervalle(new \DateTime($data['date_heure_fin']));
			}

			// Update relationships if provided
			if (isset($data['lieu_depart_id'])) {
				$lieuDepart = $entityManager->getRepository(LIEUXCONNU::class)->find($data['lieu_depart_id']);
				if ($lieuDepart) {
					$annonce->setLieuDepartConnu($lieuDepart);
				}
			}

			if (isset($data['lieu_arrivee_id'])) {
				$lieuArrivee = $entityManager->getRepository(LIEUXCONNU::class)->find($data['lieu_arrivee_id']);
				if ($lieuArrivee) {
					$annonceLivraison->setLieuArrivee($lieuArrivee);
				}
			}

			if (isset($data['colis_id'])) {
				$colis = $entityManager->getRepository(COLIS::class)->find($data['colis_id']);
				if ($colis) {
					$annonceLivraison->setColis($colis);
				}
			}

			$entityManager->flush();

			// Configuration du contexte pour éviter les références circulaires
			$context = [
				'groups' => ['annonce:read'],
				'circular_reference_handler' => function ($object) {
					return $object->getId();
				},
				'enable_max_depth' => true
			];

			return $this->json([
				'status' => 'success',
				'message' => 'Annonce de livraison updated successfully',
				'data' => $annonceLivraison,
			], Response::HTTP_OK, [], $context);
		} catch (\Exception $e) {
			return $this->json([
				'status' => 'error',
				'message' => 'Error updating annonce de livraison: ' . $e->getMessage(),
			], Response::HTTP_INTERNAL_SERVER_ERROR);
		}
	}

	#[Route('/prestataires/{id}', name: 'api_annonces_prestataires_update', methods: ['PUT'])]
	public function updatePrestataire(int $id, Request $request): JsonResponse
	{
		$data = json_decode($request->getContent(), true);

		// Find the existing AnnoncePrestataire
		$annoncePrestataire = $this->annoncesPrestataireRepository->find($id);
		if (!$annoncePrestataire) {
			return $this->json([
				'status' => 'error',
				'message' => 'Annonce de prestataire not found',
			], Response::HTTP_NOT_FOUND);
		}

		$annonce = $annoncePrestataire->getAnnonceParent();
		if (!$annonce) {
			return $this->json([
				'status' => 'error',
				'message' => 'Parent annonce not found',
			], Response::HTTP_NOT_FOUND);
		}

		try {
			$entityManager = $this->entityManager;

			// Update parent Annonce
			if (isset($data['titre'])) {
				$annonce->setTitre($data['titre']);
			}
			if (isset($data['description'])) {
				$annonce->setDescription($data['description']);
			}
			if (isset($data['prix'])) {
				$annonce->setPrix($data['prix']);
			}
			if (isset($data['date_heure_debut'])) {
				$annonce->setDateHeureDebutIntervalle(new \DateTime($data['date_heure_debut']));
			}
			if (isset($data['date_heure_fin'])) {
				$annonce->setDateHeureFinIntervalle(new \DateTime($data['date_heure_fin']));
			}

			// Update relationships if provided
			if (isset($data['lieu_depart_id'])) {
				$lieuDepart = $entityManager->getRepository(LIEUXCONNU::class)->find($data['lieu_depart_id']);
				if ($lieuDepart) {
					$annonce->setLieuDepartConnu($lieuDepart);
				}
			}

			if (isset($data['type_prestation_id'])) {
				$typePrestation = $entityManager->getRepository(\App\Entity\TYPESPRESTATION::class)->find($data['type_prestation_id']);
				if ($typePrestation) {
					$annoncePrestataire->setTypePresta($typePrestation);
				}
			}

			$entityManager->flush();

			// Configuration du contexte pour éviter les références circulaires
			$context = [
				'groups' => ['annonce:read'],
				'circular_reference_handler' => function ($object) {
					return $object->getId();
				},
				'enable_max_depth' => true
			];

			return $this->json([
				'status' => 'success',
				'message' => 'Annonce de prestataire updated successfully',
				'data' => $annoncePrestataire,
			], Response::HTTP_OK, [], $context);
		} catch (\Exception $e) {
			return $this->json([
				'status' => 'error',
				'message' => 'Error updating annonce de prestataire: ' . $e->getMessage(),
			], Response::HTTP_INTERNAL_SERVER_ERROR);
		}
	}

	#[Route('/trajets/{id}', name: 'api_annonces_trajets_update', methods: ['PUT'])]
	public function updateTrajet(int $id, Request $request): JsonResponse
	{
		$data = json_decode($request->getContent(), true);

		// Find the existing AnnonceTrajet
		$annonceTrajet = $this->annoncesTrajetsRepository->find($id);
		if (!$annonceTrajet) {
			return $this->json([
				'status' => 'error',
				'message' => 'Annonce de trajet not found',
			], Response::HTTP_NOT_FOUND);
		}

		$annonce = $annonceTrajet->getAnnonceParent();
		if (!$annonce) {
			return $this->json([
				'status' => 'error',
				'message' => 'Parent annonce not found',
			], Response::HTTP_NOT_FOUND);
		}

		try {
			$entityManager = $this->entityManager;

			// Update parent Annonce
			if (isset($data['titre'])) {
				$annonce->setTitre($data['titre']);
			}
			if (isset($data['description'])) {
				$annonce->setDescription($data['description']);
			}
			if (isset($data['prix'])) {
				$annonce->setPrix($data['prix']);
			}
			if (isset($data['date_heure_debut'])) {
				$annonce->setDateHeureDebutIntervalle(new \DateTime($data['date_heure_debut']));
			}
			if (isset($data['date_heure_fin'])) {
				$annonce->setDateHeureFinIntervalle(new \DateTime($data['date_heure_fin']));
			}

			// Update relationships if provided
			if (isset($data['lieu_depart_id'])) {
				$lieuDepart = $entityManager->getRepository(LIEUXCONNU::class)->find($data['lieu_depart_id']);
				if ($lieuDepart) {
					$annonce->setLieuDepartConnu($lieuDepart);
				}
			}

			if (isset($data['lieu_destination_id'])) {
				$lieuDestination = $entityManager->getRepository(LIEUXCONNU::class)->find($data['lieu_destination_id']);
				if ($lieuDestination) {
					$annonceTrajet->setLieuDestination($lieuDestination);
				}
			}

			if (isset($data['nombre_passager'])) {
				$annonceTrajet->setNombrePassager($data['nombre_passager']);
			}

			$entityManager->flush();

			// Configuration du contexte pour éviter les références circulaires
			$context = [
				'groups' => ['annonce:read'],
				'circular_reference_handler' => function ($object) {
					return $object->getId();
				},
				'enable_max_depth' => true
			];

			return $this->json([
				'status' => 'success',
				'message' => 'Annonce de trajet updated successfully',
				'data' => $annonceTrajet,
			], Response::HTTP_OK, [], $context);
		} catch (\Exception $e) {
			return $this->json([
				'status' => 'error',
				'message' => 'Error updating annonce de trajet: ' . $e->getMessage(),
			], Response::HTTP_INTERNAL_SERVER_ERROR);
		}
	}

	#[Route('/{id}', name: 'api_annonces_delete', methods: ['DELETE'])]
	public function delete(int $id): JsonResponse
	{
		$annonce = $this->annoncesRepository->find($id);

		if (!$annonce) {
			return $this->json([
				'status' => 'error',
				'message' => 'Annonce not found',
			], Response::HTTP_NOT_FOUND);
		}

		$this->entityManager->remove($annonce);
		$this->entityManager->flush();

		return $this->json([
			'status' => 'success',
			'message' => 'Annonce deleted successfully',
		], Response::HTTP_OK);
	}
}
