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

	#[Route('/prestataires/available', name: 'api_annonces_prestataires_available', methods: ['GET'])]
	public function getAvailableForPrestataires(Request $request): JsonResponse
	{
		$session = $request->getSession();

		if (!$session->has('user_id')) {
			return $this->json(['status' => 'error', 'message' => 'Non authentifié'], Response::HTTP_UNAUTHORIZED);
		}

		$userId = $session->get('user_id');
		$user = $this->entityManager->getRepository(COMPTE::class)->find($userId);

		if (!$user || !$user->getPrestataire()) {
			return $this->json([
				'status' => 'error',
				'message' => 'Accès autorisé aux prestataires uniquement'
			], Response::HTTP_FORBIDDEN);
		}

		try {
			// Récupérer toutes les annonces de prestation actives qui ne sont pas encore acceptées
			// (y compris celles de l'utilisateur pour les afficher différemment)
			$qb = $this->annoncesPrestataireRepository->createQueryBuilder('ap')
				->join('ap.annonce_parent', 'a')
				->join('ap.type_presta', 'tp')
				->join('a.lieu_depart_connu', 'l')
				->join('a.auteur', 'auteur')
				->leftJoin('ap.Prestation', 'p')
				->where('a.statut = :statut')
				->andWhere('p.id IS NULL') // Pas encore de prestation créée (donc disponible)
				->setParameter('statut', \App\Enum\StatutAnnonce::ACTIVE)
				->orderBy('a.timestamp_upload', 'DESC');

			$annoncesPrestataire = $qb->getQuery()->getResult();

			$annoncesList = [];
			foreach ($annoncesPrestataire as $annoncePrestataire) {
				$annonce = $annoncePrestataire->getAnnonceParent();
				$estMonAnnonce = $annonce->getAuteur()->getId() == $userId;

				$annoncesList[] = [
					'id' => $annoncePrestataire->getId(),
					'annonce_id' => $annonce->getId(),
					'titre' => $annonce->getTitre(),
					'description' => $annonce->getDescription(),
					'prix' => $annonce->getPrix(),
					'date_debut' => $annonce->getDateHeureDebutIntervalle()?->format('Y-m-d H:i:s'),
					'date_fin' => $annonce->getDateHeureFinIntervalle()?->format('Y-m-d H:i:s'),
					'timestamp_upload' => $annonce->getTimestampUpload()?->format('Y-m-d H:i:s'),
					'statut' => $annonce->getStatut()->value,
					'auteur' => [
						'id' => $annonce->getAuteur()->getId(),
						'nom' => $annonce->getAuteur()->getNom(),
						'prenom' => $annonce->getAuteur()->getPrenom(),
						'email' => $annonce->getAuteur()->getEmail()
					],
					'lieu_depart' => [
						'id' => $annonce->getLieuDepartConnu()->getId(),
						'ville' => $annonce->getLieuDepartConnu()->getVille(),
						'code_postal' => $annonce->getLieuDepartConnu()->getCodePostal(),
						'nom_rue' => $annonce->getLieuDepartConnu()->getNomRue(),
						'numero_rue' => $annonce->getLieuDepartConnu()->getNumRue(),
						'pays' => $annonce->getLieuDepartConnu()->getPays()
					],
					'type_prestation' => [
						'id' => $annoncePrestataire->getTypePresta()->getId(),
						'nom' => $annoncePrestataire->getTypePresta()->getNom(),
						'description' => $annoncePrestataire->getTypePresta()->getDescription()
					],
					'est_disponible' => !$estMonAnnonce, // Disponible seulement si ce n'est pas son annonce
					'est_mon_annonce' => $estMonAnnonce
				];
			}

			return $this->json([
				'status' => 'success',
				'data' => $annoncesList,
				'total' => count($annoncesList)
			], Response::HTTP_OK);
		} catch (\Exception $e) {
			return $this->json([
				'status' => 'error',
				'message' => 'Erreur lors de la récupération des annonces : ' . $e->getMessage()
			], Response::HTTP_INTERNAL_SERVER_ERROR);
		}
	}

	#[Route('/prestataires/{id}/accept', name: 'api_annonces_prestataires_accept', methods: ['POST'])]
	public function acceptAnnonce(int $id, Request $request): JsonResponse
	{
		$session = $request->getSession();

		if (!$session->has('user_id')) {
			return $this->json(['status' => 'error', 'message' => 'Non authentifié'], Response::HTTP_UNAUTHORIZED);
		}

		$userId = $session->get('user_id');
		$user = $this->entityManager->getRepository(COMPTE::class)->find($userId);

		if (!$user || !$user->getPrestataire()) {
			return $this->json([
				'status' => 'error',
				'message' => 'Accès autorisé aux prestataires uniquement'
			], Response::HTTP_FORBIDDEN);
		}

		$annoncePrestataire = $this->annoncesPrestataireRepository->find($id);

		if (!$annoncePrestataire) {
			return $this->json([
				'status' => 'error',
				'message' => 'Annonce de prestation non trouvée'
			], Response::HTTP_NOT_FOUND);
		}

		// Vérifier que l'annonce n'est pas déjà acceptée
		if ($annoncePrestataire->getPrestation()) {
			return $this->json([
				'status' => 'error',
				'message' => 'Cette annonce a déjà été acceptée par un prestataire'
			], Response::HTTP_CONFLICT);
		}

		$data = json_decode($request->getContent(), true);
		$dateHeureRdv = $data['date_heure_rdv'] ?? null;
		$dureePrevu = $data['duree_prevu'] ?? null;

		if (!$dateHeureRdv || !$dureePrevu) {
			return $this->json([
				'status' => 'error',
				'message' => 'La date/heure de RDV et la durée prévue sont obligatoires'
			], Response::HTTP_BAD_REQUEST);
		}

		try {
			// Créer la prestation
			$prestation = new \App\Entity\PRESTATIONS();
			$prestation->setDateHeureRdv(new \DateTime($dateHeureRdv));

			// Pour la durée, on doit créer un DateTime avec juste la partie time
			// Si dureePrevu est au format "HH:MM", on le convertit en DateTime avec une date arbitraire
			$dureeDateTime = \DateTime::createFromFormat('H:i', $dureePrevu);
			if (!$dureeDateTime) {
				// Si le format H:i ne marche pas, essayer avec les secondes
				$dureeDateTime = \DateTime::createFromFormat('H:i:s', $dureePrevu);
			}
			if (!$dureeDateTime) {
				// En dernier recours, essayer de créer un DateTime complet
				$dureeDateTime = new \DateTime($dureePrevu);
			}

			$prestation->setDureePrevu($dureeDateTime);
			$prestation->setAnnoncePrestationParent($annoncePrestataire);

			$this->entityManager->persist($prestation);
			$this->entityManager->flush();

			return $this->json([
				'status' => 'success',
				'message' => 'Annonce acceptée avec succès',
				'data' => [
					'prestation_id' => $prestation->getId(),
					'annonce_prestataire_id' => $annoncePrestataire->getId(),
					'date_heure_rdv' => $prestation->getDateHeureRdv()->format('Y-m-d H:i:s'),
					'duree_prevu' => $prestation->getDureePrevu()->format('H:i:s')
				]
			], Response::HTTP_CREATED);
		} catch (\Exception $e) {
			return $this->json([
				'status' => 'error',
				'message' => 'Erreur lors de l\'acceptation : ' . $e->getMessage()
			], Response::HTTP_INTERNAL_SERVER_ERROR);
		}
	}

	#[Route('/prestataires/{id}/details', name: 'api_annonces_prestataires_details', methods: ['GET'])]
	public function getAnnonceDetails(int $id): JsonResponse
	{
		$annoncePrestataire = $this->annoncesPrestataireRepository->find($id);

		if (!$annoncePrestataire) {
			return $this->json([
				'status' => 'error',
				'message' => 'Annonce de prestation non trouvée'
			], Response::HTTP_NOT_FOUND);
		}

		try {
			$annonce = $annoncePrestataire->getAnnonceParent();

			$details = [
				'id' => $annoncePrestataire->getId(),
				'annonce_id' => $annonce->getId(),
				'titre' => $annonce->getTitre(),
				'description' => $annonce->getDescription(),
				'prix' => $annonce->getPrix(),
				'date_debut' => $annonce->getDateHeureDebutIntervalle()?->format('Y-m-d H:i:s'),
				'date_fin' => $annonce->getDateHeureFinIntervalle()?->format('Y-m-d H:i:s'),
				'timestamp_upload' => $annonce->getTimestampUpload()?->format('Y-m-d H:i:s'),
				'statut' => $annonce->getStatut()->value,
				'auteur' => [
					'id' => $annonce->getAuteur()->getId(),
					'nom' => $annonce->getAuteur()->getNom(),
					'prenom' => $annonce->getAuteur()->getPrenom(),
					'email' => $annonce->getAuteur()->getEmail()
				],
				'lieu_depart' => [
					'id' => $annonce->getLieuDepartConnu()->getId(),
					'ville' => $annonce->getLieuDepartConnu()->getVille(),
					'code_postal' => $annonce->getLieuDepartConnu()->getCodePostal(),
					'nom_rue' => $annonce->getLieuDepartConnu()->getNomRue(),
					'numero_rue' => $annonce->getLieuDepartConnu()->getNumRue(),
					'pays' => $annonce->getLieuDepartConnu()->getPays()
				],
				'type_prestation' => [
					'id' => $annoncePrestataire->getTypePresta()->getId(),
					'nom' => $annoncePrestataire->getTypePresta()->getNom(),
					'description' => $annoncePrestataire->getTypePresta()->getDescription()
				],
				'est_disponible' => !$annoncePrestataire->getPrestation(),
				'prestation' => null
			];

			// Si déjà acceptée, ajouter les détails de la prestation
			if ($annoncePrestataire->getPrestation()) {
				$prestation = $annoncePrestataire->getPrestation();
				$details['prestation'] = [
					'id' => $prestation->getId(),
					'date_heure_rdv' => $prestation->getDateHeureRdv()?->format('Y-m-d H:i:s'),
					'duree_prevu' => $prestation->getDureePrevu()?->format('H:i:s'),
					'note' => $prestation->getNote(),
					'commentaire' => $prestation->getCommentaire()
				];
			}

			return $this->json([
				'status' => 'success',
				'data' => $details
			], Response::HTTP_OK);
		} catch (\Exception $e) {
			return $this->json([
				'status' => 'error',
				'message' => 'Erreur lors de la récupération des détails : ' . $e->getMessage()
			], Response::HTTP_INTERNAL_SERVER_ERROR);
		}
	}

	#[Route('/debug/prestataires', name: 'api_annonces_debug_prestataires', methods: ['GET'])]
	public function debugPrestataires(Request $request): JsonResponse
	{
		$session = $request->getSession();
		$userId = $session->get('user_id');
		$user = null;

		if ($userId) {
			$user = $this->entityManager->getRepository(COMPTE::class)->find($userId);
		}

		try {
			// 1. Compter toutes les annonces de prestation
			$totalAnnoncesPrestataire = $this->annoncesPrestataireRepository
				->createQueryBuilder('ap')
				->select('COUNT(ap.id)')
				->getQuery()
				->getSingleScalarResult();

			// 2. Lister quelques annonces de prestation avec leur statut
			$sampleAnnonces = $this->annoncesPrestataireRepository
				->createQueryBuilder('ap')
				->join('ap.annonce_parent', 'a')
				->setMaxResults(5)
				->getQuery()
				->getResult();

			$sampleData = [];
			foreach ($sampleAnnonces as $ap) {
				$annonce = $ap->getAnnonceParent();
				$sampleData[] = [
					'id' => $ap->getId(),
					'titre' => $annonce->getTitre(),
					'statut' => $annonce->getStatut()->value,
					'auteur_id' => $annonce->getAuteur()->getId(),
					'has_prestation' => $ap->getPrestation() !== null
				];
			}

			// 3. Compter les comptes avec entité PRESTATAIRE
			$totalPrestataires = $this->entityManager
				->createQueryBuilder()
				->select('COUNT(p.id)')
				->from('App\Entity\PRESTATAIRE', 'p')
				->getQuery()
				->getSingleScalarResult();

			return $this->json([
				'debug_info' => [
					'user_id' => $userId,
					'user_exists' => $user !== null,
					'user_has_prestataire' => $user ? ($user->getPrestataire() !== null) : false,
					'total_annonces_prestataire' => (int)$totalAnnoncesPrestataire,
					'total_prestataires_in_db' => (int)$totalPrestataires,
					'sample_annonces' => $sampleData,
					'statut_enum_active' => \App\Enum\StatutAnnonce::ACTIVE->value
				]
			], Response::HTTP_OK);
		} catch (\Exception $e) {
			return $this->json([
				'status' => 'error',
				'message' => 'Erreur de debug : ' . $e->getMessage()
			], Response::HTTP_INTERNAL_SERVER_ERROR);
		}
	}

	#[Route('/user/{userId}', name: 'api_annonces_user_index', methods: ['GET'])]
	public function getUserAnnonces(int $userId): JsonResponse
	{
		try {
			// Récupérer l'utilisateur
			$user = $this->entityManager->getRepository(COMPTE::class)->find($userId);
			if (!$user) {
				return $this->json([
					'status' => 'error',
					'message' => 'Utilisateur non trouvé'
				], Response::HTTP_NOT_FOUND);
			}

			// Récupérer toutes les annonces de l'utilisateur
			$annonces = $this->annoncesRepository->findBy(['auteur' => $user], ['timestamp_upload' => 'DESC']);

			$annoncesList = [];
			foreach ($annonces as $annonce) {
				$annonceData = [
					'id' => $annonce->getId(),
					'titre' => $annonce->getTitre(),
					'description' => $annonce->getDescription(),
					'prix' => $annonce->getPrix(),
					'timestamp_upload' => $annonce->getTimestampUpload()?->format('Y-m-d H:i:s'),
					'date_debut' => $annonce->getDateHeureDebutIntervalle()?->format('Y-m-d H:i:s'),
					'date_fin' => $annonce->getDateHeureFinIntervalle()?->format('Y-m-d H:i:s'),
					'statut' => $annonce->getStatut()->value,
					'lieu_depart' => [
						'id' => $annonce->getLieuDepartConnu()->getId(),
						'ville' => $annonce->getLieuDepartConnu()->getVille(),
						'code_postal' => $annonce->getLieuDepartConnu()->getCodePostal(),
						'nom_rue' => $annonce->getLieuDepartConnu()->getNomRue()
					],
					'type' => null,
					'acceptation' => null
				];

				// Déterminer le type d'annonce et les informations d'acceptation
				if ($annonce->getAnnonceLivraison()) {
					$annonceData['type'] = 'livraison';
					$annonceData['details'] = [
						'lieu_arrivee' => [
							'ville' => $annonce->getAnnonceLivraison()->getLieuArrivee()->getVille(),
							'code_postal' => $annonce->getAnnonceLivraison()->getLieuArrivee()->getCodePostal()
						],
						'colis' => [
							'nom' => $annonce->getAnnonceLivraison()->getColis()->getNom(),
							'description' => $annonce->getAnnonceLivraison()->getColis()->getDescription()
						]
					];
				} elseif ($annonce->getAnnoncePrestataire()) {
					$annonceData['type'] = 'prestation';
					$annonceData['details'] = [
						'type_prestation' => [
							'nom' => $annonce->getAnnoncePrestataire()->getTypePresta()->getNom(),
							'description' => $annonce->getAnnoncePrestataire()->getTypePresta()->getDescription()
						]
					];

					// Vérifier si la prestation a été acceptée
					$prestation = $annonce->getAnnoncePrestataire()->getPrestation();
					if ($prestation) {
						// Pour le moment, nous devons récupérer le prestataire qui a accepté
						// En analysant les logs d'API ou en ajoutant une relation directe
						// Pour l'instant, nous affichons les informations de base de la prestation

						$annonceData['acceptation'] = [
							'est_acceptee' => true,
							'date_heure_rdv' => $prestation->getDateHeureRdv()->format('Y-m-d H:i:s'),
							'duree_prevu' => $prestation->getDureePrevu()->format('H:i:s'),
							'date_acceptation' => 'Information à ajouter', // TODO: ajouter timestamp d'acceptation
							'prestataire' => [
								'nom' => 'Prestataire',
								'prenom' => 'Accepté',
								'message' => 'Informations détaillées du prestataire à venir'
							],
							'note' => $prestation->getNote(),
							'commentaire' => $prestation->getCommentaire(),
							'statut_prestation' => 'Acceptée'
						];
					} else {
						$annonceData['acceptation'] = [
							'est_acceptee' => false,
							'message' => 'En attente d\'un prestataire',
							'statut_prestation' => 'En attente'
						];
					}
				} elseif ($annonce->getAnnonceTrajet()) {
					$annonceData['type'] = 'trajet';
					$annonceData['details'] = [
						'lieu_arrivee' => [
							'ville' => $annonce->getAnnonceTrajet()->getLieuArrivee()->getVille(),
							'code_postal' => $annonce->getAnnonceTrajet()->getLieuArrivee()->getCodePostal()
						],
						'nb_places' => $annonce->getAnnonceTrajet()->getNbPlaces()
					];
				}

				$annoncesList[] = $annonceData;
			}

			return $this->json([
				'status' => 'success',
				'data' => $annoncesList,
				'total' => count($annoncesList)
			], Response::HTTP_OK);
		} catch (\Exception $e) {
			return $this->json([
				'status' => 'error',
				'message' => 'Erreur lors de la récupération : ' . $e->getMessage()
			], Response::HTTP_INTERNAL_SERVER_ERROR);
		}
	}
}
