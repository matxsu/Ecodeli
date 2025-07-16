<?php

namespace App\Controller\Api;

use App\Entity\ANNONCES;
use App\Entity\ANNONCESLIVRAISONS;
use App\Entity\ANNONCESPRESTATAIRE;
use App\Entity\ANNONCESTRAJETS;
use App\Entity\STATUTANNONCEPRESTATION;
use App\Entity\STATUTANNONCELIVRAISON;
use App\Entity\STATUTANNONCETRAJET;
use App\Entity\EVENEMENT;
use App\Entity\PRESTATIONS;
use App\Entity\LIVRAISONS;
use App\Entity\TRAJETS;
use App\Enum\TypeEvenement;
use App\Enum\StatutAnnonce;
use App\Repository\ANNONCESRepository;
use App\Repository\ANNONCESLIVRAISONSRepository;
use App\Repository\ANNONCESPRESTATAIRERepository;
use App\Repository\ANNONCESTRAJETSRepository;
use App\Repository\STATUTANNONCEPRESTATIONRepository;
use App\Repository\STATUTANNONCELIVRAISONRepository;
use App\Repository\STATUTANNONCETRAJETRepository;
use App\Repository\EVENEMENTRepository;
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
use App\Service\ApiLoggerService;
use App\Service\AnnonceValidationService;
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
	private $statutAnnoncePrestationRepository;
	private $statutAnnonceLivraisonRepository;
	private $statutAnnonceTrajetRepository;
	private $evenementRepository;
	private ApiLoggerService $apiLogger;
	private AnnonceValidationService $validationService;

	public function __construct(
		SerializerInterface $serializer,
		EntityManagerInterface $entityManager,
		ANNONCESRepository $annoncesRepository,
		ANNONCESLIVRAISONSRepository $annoncesLivraisonsRepository,
		ANNONCESPRESTATAIRERepository $annoncesPrestataireRepository,
		ANNONCESTRAJETSRepository $annoncesTrajetsRepository,
		STATUTANNONCEPRESTATIONRepository $statutAnnoncePrestationRepository,
		STATUTANNONCELIVRAISONRepository $statutAnnonceLivraisonRepository,
		STATUTANNONCETRAJETRepository $statutAnnonceTrajetRepository,
		EVENEMENTRepository $evenementRepository,
		ApiLoggerService $apiLogger,
		AnnonceValidationService $validationService
	) {
		$this->serializer = $serializer;
		$this->entityManager = $entityManager;
		$this->annoncesRepository = $annoncesRepository;
		$this->annoncesLivraisonsRepository = $annoncesLivraisonsRepository;
		$this->annoncesPrestataireRepository = $annoncesPrestataireRepository;
		$this->annoncesTrajetsRepository = $annoncesTrajetsRepository;
		$this->statutAnnoncePrestationRepository = $statutAnnoncePrestationRepository;
		$this->statutAnnonceLivraisonRepository = $statutAnnonceLivraisonRepository;
		$this->statutAnnonceTrajetRepository = $statutAnnonceTrajetRepository;
		$this->evenementRepository = $evenementRepository;
		$this->apiLogger = $apiLogger;
		$this->validationService = $validationService;
	}

	/**
	 * Méthodes utilitaires pour remplacer les relations supprimées
	 */
	private function getAnnonceLivraisonByAnnonce(ANNONCES $annonce): ?ANNONCESLIVRAISONS
	{
		return $this->annoncesLivraisonsRepository->findOneBy(['annonce_parent' => $annonce]);
	}

	private function getAnnoncePrestataireByAnnonce(ANNONCES $annonce): ?ANNONCESPRESTATAIRE
	{
		return $this->annoncesPrestataireRepository->findOneBy(['annonce_parent' => $annonce]);
	}

	private function getAnnonceTrajetByAnnonce(ANNONCES $annonce): ?ANNONCESTRAJETS
	{
		return $this->annoncesTrajetsRepository->findOneBy(['annonce_parent' => $annonce]);
	}

	/**
	 * Créer un événement automatiquement après création d'une prestation
	 */
	private function createEvenementFromPrestation(\App\Entity\PRESTATIONS $prestation): \App\Entity\EVENEMENT
	{
		$evenement = new \App\Entity\EVENEMENT();

		// Mapper les données de la prestation vers l'événement
		$evenement->setTimestampDebut($prestation->getDateHeureRdv());
		$evenement->setDuree($prestation->getDureePrevu());
		$evenement->setCompte($prestation->getIdPrestataire()->getCompte());
		$evenement->setAnnonce($prestation->getAnnoncePrestationParent()->getAnnonceParent());
		$evenement->setTypeEvenement(TypeEvenement::PRESTATION);

		$this->entityManager->persist($evenement);

		return $evenement;
	}

	#[Route('', name: 'api_annonces_index', methods: ['GET'])]
	public function index(Request $request): JsonResponse
	{
		$userId = $request->query->get('user_id');

		// Si un user_id est fourni, filtrer par auteur
		if ($userId) {
			$user = $this->entityManager->getRepository(COMPTE::class)->find($userId);
			if (!$user) {
				return $this->json([
					'status' => 'error',
					'message' => 'User not found',
				], Response::HTTP_NOT_FOUND);
			}

			// ✅ FILTRAGE : Exclure les annonces supprimées
			$annonces = $this->annoncesRepository->createQueryBuilder('a')
				->where('a.auteur = :user')
				->andWhere('a.statut != :statutSupprimee')
				->setParameter('user', $user)
				->setParameter('statutSupprimee', \App\Enum\StatutAnnonce::SUPPRIMEE)
				->orderBy('a.timestamp_upload', 'DESC')
				->getQuery()
				->getResult();
		} else {
			// ✅ FILTRAGE : Exclure les annonces supprimées pour toutes les annonces
			$annonces = $this->annoncesRepository->createQueryBuilder('a')
				->where('a.statut != :statutSupprimee')
				->setParameter('statutSupprimee', \App\Enum\StatutAnnonce::SUPPRIMEE)
				->orderBy('a.timestamp_upload', 'DESC')
				->getQuery()
				->getResult();
		}

		// Transformer les annonces pour inclure les informations détaillées
		$annoncesData = array_map(function (ANNONCES $annonce) {
			$data = [
				'id' => $annonce->getId(),
				'titre' => $annonce->getTitre(),
				'description' => $annonce->getDescription(),
				'prix' => $annonce->getPrix(),
				'timestamp_upload' => $annonce->getTimestampUpload() ? $annonce->getTimestampUpload()->format('c') : null,
				'date_heure_debut_intervalle' => $annonce->getDateHeureDebutIntervalle() ? $annonce->getDateHeureDebutIntervalle()->format('c') : null,
				'date_heure_fin_intervalle' => $annonce->getDateHeureFinIntervalle() ? $annonce->getDateHeureFinIntervalle()->format('c') : null,
				'statut' => $annonce->getStatut() ? $annonce->getStatut()->value : null,
				'auteur' => [
					'id' => $annonce->getAuteur()->getId(),
					'nom' => $annonce->getAuteur()->getNom(),
					'prenom' => $annonce->getAuteur()->getPrenom(),
					'email' => $annonce->getAuteur()->getEmail()
				],
			];

			// Lieu de départ
			if ($annonce->getLieuDepartConnu()) {
				$lieu = $annonce->getLieuDepartConnu();
				$adresse = ($lieu->getNumRue() ? $lieu->getNumRue() . ' ' : '') . ($lieu->getNomRue() ?? '');

				$data['lieu_depart'] = [
					'id' => $lieu->getId(),
					'ville' => $lieu->getVille(),
					'code_postal' => $lieu->getCodePostal(),
					'adresse' => trim($adresse),
					'nom_rue' => $lieu->getNomRue(),
					'num_rue' => $lieu->getNumRue(),
					'region' => $lieu->getRegion(),
					'pays' => $lieu->getPays()
				];
			} else {
				$data['lieu_depart'] = null;
			}

			// Ajouter les détails spécifiques selon le type d'annonce
			$annonceLivraison = $this->getAnnonceLivraisonByAnnonce($annonce);
			$annoncePrestataire = $this->getAnnoncePrestataireByAnnonce($annonce);
			$annonceTrajet = $this->getAnnonceTrajetByAnnonce($annonce);

			if ($annonceLivraison) {
				$data['type'] = 'livraison';
				$data['details'] = [];

				// Lieu d'arrivée
				if ($annonceLivraison->getLieuArrivee()) {
					$lieuArrivee = $annonceLivraison->getLieuArrivee();
					$adresseArrivee = ($lieuArrivee->getNumRue() ? $lieuArrivee->getNumRue() . ' ' : '') . ($lieuArrivee->getNomRue() ?? '');

					$data['details']['lieu_arrivee'] = [
						'id' => $lieuArrivee->getId(),
						'ville' => $lieuArrivee->getVille(),
						'code_postal' => $lieuArrivee->getCodePostal(),
						'adresse' => trim($adresseArrivee),
						'nom_rue' => $lieuArrivee->getNomRue(),
						'num_rue' => $lieuArrivee->getNumRue(),
						'region' => $lieuArrivee->getRegion(),
						'pays' => $lieuArrivee->getPays()
					];
				} else {
					$data['details']['lieu_arrivee'] = null;
				}

				// Colis
				if ($annonceLivraison->getColis()) {
					$data['details']['colis'] = [
						'id' => $annonceLivraison->getColis()->getId(),
						'nom' => $annonceLivraison->getColis()->getNom()
					];
				} else {
					$data['details']['colis'] = null;
				}
			} elseif ($annoncePrestataire) {
				$data['type'] = 'prestation';
				$data['details'] = [];

				// Type de prestation
				if ($annoncePrestataire->getTypePresta()) {
					$data['details']['type_prestation'] = [
						'id' => $annoncePrestataire->getTypePresta()->getId(),
						'nom' => $annoncePrestataire->getTypePresta()->getNom()
					];
				} else {
					$data['details']['type_prestation'] = null;
				}
			} elseif ($annonceTrajet) {
				$data['type'] = 'trajet';
				$data['details'] = [];

				// Lieu de destination
				if ($annonceTrajet->getLieuDestination()) {
					$lieuDestination = $annonceTrajet->getLieuDestination();
					$adresseDestination = ($lieuDestination->getNumRue() ? $lieuDestination->getNumRue() . ' ' : '') . ($lieuDestination->getNomRue() ?? '');

					$data['details']['lieu_destination'] = [
						'id' => $lieuDestination->getId(),
						'ville' => $lieuDestination->getVille(),
						'code_postal' => $lieuDestination->getCodePostal(),
						'adresse' => trim($adresseDestination),
						'nom_rue' => $lieuDestination->getNomRue(),
						'num_rue' => $lieuDestination->getNumRue(),
						'region' => $lieuDestination->getRegion(),
						'pays' => $lieuDestination->getPays()
					];
				} else {
					$data['details']['lieu_destination'] = null;
				}

				$data['details']['nb_places'] = $annonceTrajet->getNombrePassager();
			} else {
				$data['type'] = 'unknown';
				$data['details'] = null;
			}

			return $data;
		}, $annonces);

		return $this->json([
			'status' => 'success',
			'user_id' => $userId,
			'data' => $annoncesData,
		]);
	}

	#[Route('/livraisons', name: 'api_annonces_livraisons_index', methods: ['GET'])]
	public function indexLivraisons(): JsonResponse
	{
		// ✅ FILTRAGE : Exclure les annonces supprimées
		$annoncesLivraisons = $this->annoncesLivraisonsRepository->createQueryBuilder('al')
			->join('al.annonce_parent', 'a')
			->where('a.statut != :statutSupprimee')
			->setParameter('statutSupprimee', \App\Enum\StatutAnnonce::SUPPRIMEE)
			->orderBy('a.timestamp_upload', 'DESC')
			->getQuery()
			->getResult();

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
		// ✅ FILTRAGE : Exclure les annonces supprimées
		$annoncesPrestataires = $this->annoncesPrestataireRepository->createQueryBuilder('ap')
			->join('ap.annonce_parent', 'a')
			->where('a.statut != :statutSupprimee')
			->setParameter('statutSupprimee', \App\Enum\StatutAnnonce::SUPPRIMEE)
			->orderBy('a.timestamp_upload', 'DESC')
			->getQuery()
			->getResult();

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
		// ✅ FILTRAGE : Exclure les annonces supprimées
		$annoncesTrajets = $this->annoncesTrajetsRepository->createQueryBuilder('at')
			->join('at.annonce_parent', 'a')
			->where('a.statut != :statutSupprimee')
			->setParameter('statutSupprimee', \App\Enum\StatutAnnonce::SUPPRIMEE)
			->orderBy('a.timestamp_upload', 'DESC')
			->getQuery()
			->getResult();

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
		// Récupérer les données depuis JSON ou formulaire
		$data = json_decode($request->getContent(), true);
		if (!$data) {
			// Fallback vers les données de formulaire avec transformation des noms
			// Le frontend envoie lieu_depart, lieu_arrivee, colis, date_debut
			// L'API attend lieu_depart_id, lieu_arrivee_id, colis_id, date_heure_debut
			$data = [
				'titre' => $request->request->get('titre'),
				'description' => $request->request->get('description'),
				'prix' => $request->request->get('prix'),
				'date_heure_debut' => $request->request->get('date_debut'), // transformation!
				'date_heure_fin' => $request->request->get('date_fin'), // transformation!
				'auteur_id' => $request->getSession()->get('user_id'), // depuis la session
				'lieu_depart_id' => $request->request->get('lieu_depart'), // transformation!
				'lieu_arrivee_id' => $request->request->get('lieu_arrivee'), // transformation!
				'colis_id' => $request->request->get('colis'), // transformation!
			];
		}

		// Ajouter l'auteur depuis la session si pas présent
		if (!isset($data['auteur_id'])) {
			$data['auteur_id'] = $request->getSession()->get('user_id');
		}

		// Validation basique des champs obligatoires avec messages détaillés
		$missingFields = [];
		if (empty($data['titre'])) $missingFields[] = 'titre';
		if (empty($data['description'])) $missingFields[] = 'description';
		if (empty($data['prix'])) $missingFields[] = 'prix';
		if (empty($data['date_heure_debut'])) $missingFields[] = 'date_heure_debut (date de début)';
		if (empty($data['auteur_id'])) $missingFields[] = 'auteur_id (utilisateur non connecté)';
		if (empty($data['lieu_depart_id'])) $missingFields[] = 'lieu_depart_id (lieu de départ)';
		if (empty($data['lieu_arrivee_id'])) $missingFields[] = 'lieu_arrivee_id (lieu d\'arrivée)';
		if (empty($data['colis_id'])) $missingFields[] = 'colis_id (colis)';

		// ✅ NOUVEAU : Pour les livraisons, la date de fin est obligatoire
		if (empty($data['date_heure_fin'])) $missingFields[] = 'date_heure_fin (date de fin obligatoire pour les livraisons)';

		if (!empty($missingFields)) {
			return $this->json([
				'status' => 'error',
				'message' => 'Champs obligatoires manquants: ' . implode(', ', $missingFields),
				'missing_fields' => $missingFields,
				'received_data' => $data
			], Response::HTTP_BAD_REQUEST);
		}

		// ✅ NOUVEAU : Validation des dates pour les livraisons
		try {
			$dateDebut = new \DateTime($data['date_heure_debut']);
			$dateFin = new \DateTime($data['date_heure_fin']);

			if ($dateFin <= $dateDebut) {
				return $this->json([
					'status' => 'error',
					'message' => 'La date de fin doit être postérieure à la date de début',
					'received_data' => $data
				], Response::HTTP_BAD_REQUEST);
			}
		} catch (\Exception $e) {
			return $this->json([
				'status' => 'error',
				'message' => 'Format de date invalide',
				'received_data' => $data
			], Response::HTTP_BAD_REQUEST);
		}

		// Utiliser le service de validation
		$errors = $this->validationService->validateLivraisonData($data);
		if (!empty($errors)) {
			return $this->json([
				'status' => 'error',
				'message' => 'Validation échouée',
				'errors' => $errors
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

			// Logger la création
			$this->apiLogger->logCreate('ANNONCES', $annonce->getId(), $auteur, [
				'type' => 'livraison',
				'titre' => $annonce->getTitre(),
				'prix' => $annonce->getPrix()
			]);

			return $this->json([
				'status' => 'success',
				'message' => 'Annonce de livraison created successfully',
				'data' => [
					'id' => $annonce->getId(),
					'titre' => $annonce->getTitre(),
					'description' => $annonce->getDescription(),
					'prix' => $annonce->getPrix(),
					'type' => 'livraison'
				]
			], Response::HTTP_CREATED);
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
		// Récupérer les données depuis JSON ou formulaire
		$data = json_decode($request->getContent(), true);
		if (!$data) {
			// Fallback vers les données de formulaire avec transformation des noms
			// Le frontend envoie lieu_depart, type_prestation, date_debut
			// L'API attend lieu_depart_id, type_prestation_id, date_heure_debut
			$data = [
				'titre' => $request->request->get('titre'),
				'description' => $request->request->get('description'),
				'prix' => $request->request->get('prix'),
				'date_heure_debut' => $request->request->get('date_debut'), // transformation!
				'date_heure_fin' => $request->request->get('date_fin'), // transformation!
				'auteur_id' => $request->getSession()->get('user_id'), // depuis la session
				'lieu_depart_id' => $request->request->get('lieu_depart'), // transformation!
				'type_prestation_id' => $request->request->get('type_prestation'), // transformation!
			];
		}

		// Ajouter l'auteur depuis la session si pas présent
		if (!isset($data['auteur_id'])) {
			$data['auteur_id'] = $request->getSession()->get('user_id');
		}

		// Validation basique des champs obligatoires avec messages détaillés
		$missingFields = [];
		if (empty($data['titre'])) $missingFields[] = 'titre';
		if (empty($data['description'])) $missingFields[] = 'description';
		if (empty($data['prix'])) $missingFields[] = 'prix';
		if (empty($data['date_heure_debut'])) $missingFields[] = 'date_heure_debut (date de début)';
		if (empty($data['auteur_id'])) $missingFields[] = 'auteur_id (utilisateur non connecté)';
		if (empty($data['lieu_depart_id'])) $missingFields[] = 'lieu_depart_id (lieu de départ)';
		if (empty($data['type_prestation_id'])) $missingFields[] = 'type_prestation_id (type de prestation)';

		if (!empty($missingFields)) {
			return $this->json([
				'status' => 'error',
				'message' => 'Champs obligatoires manquants: ' . implode(', ', $missingFields),
				'missing_fields' => $missingFields,
				'received_data' => $data
			], Response::HTTP_BAD_REQUEST);
		}

		// ✅ NOUVEAU : Validation des dates pour les prestations (date fin optionnelle mais si fournie, doit être après le début)
		if (!empty($data['date_heure_fin'])) {
			try {
				$dateDebut = new \DateTime($data['date_heure_debut']);
				$dateFin = new \DateTime($data['date_heure_fin']);

				if ($dateFin <= $dateDebut) {
					return $this->json([
						'status' => 'error',
						'message' => 'La date de fin doit être postérieure à la date de début',
						'received_data' => $data
					], Response::HTTP_BAD_REQUEST);
				}
			} catch (\Exception $e) {
				return $this->json([
					'status' => 'error',
					'message' => 'Format de date invalide',
					'received_data' => $data
				], Response::HTTP_BAD_REQUEST);
			}
		}

		// Utiliser le service de validation
		$errors = $this->validationService->validatePrestationData($data);
		if (!empty($errors)) {
			return $this->json([
				'status' => 'error',
				'message' => 'Validation échouée',
				'errors' => $errors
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

			// Create AnnoncePrestataire
			$annoncePrestataire = new ANNONCESPRESTATAIRE();

			// Set relationships for AnnoncePrestataire
			$typePrestation = $entityManager->getRepository(\App\Entity\TYPESPRESTATION::class)->find($data['type_prestation_id']);
			if (!$typePrestation) {
				return $this->json([
					'status' => 'error',
					'message' => 'Type de prestation not found',
				], Response::HTTP_BAD_REQUEST);
			}
			$annoncePrestataire->setTypePresta($typePrestation);

			// Set annonce_parent last to ensure bidirectional relationship
			$annoncePrestataire->setAnnonceParent($annonce);

			// Persist both entities
			$entityManager->persist($annonce);
			$entityManager->persist($annoncePrestataire);
			$entityManager->flush();

			// Logger la création
			$this->apiLogger->logCreate('ANNONCES', $annonce->getId(), $auteur, [
				'type' => 'prestation',
				'titre' => $annonce->getTitre(),
				'prix' => $annonce->getPrix()
			]);

			return $this->json([
				'status' => 'success',
				'message' => 'Annonce de prestataire created successfully',
				'data' => [
					'id' => $annonce->getId(),
					'titre' => $annonce->getTitre(),
					'description' => $annonce->getDescription(),
					'prix' => $annonce->getPrix(),
					'type' => 'prestation'
				]
			], Response::HTTP_CREATED);
		} catch (\Exception $e) {
			return $this->json([
				'status' => 'error',
				'message' => 'Error creating annonce de prestataire: ' . $e->getMessage(),
			], Response::HTTP_INTERNAL_SERVER_ERROR);
		}
	}

	#[Route('/trajets', name: 'api_annonces_trajets_create', methods: ['POST'])]
	public function createTrajet(Request $request): JsonResponse
	{
		// Récupérer les données depuis JSON ou formulaire
		$data = json_decode($request->getContent(), true);
		if (!$data) {
			// Fallback vers les données de formulaire avec transformation des noms
			// Le frontend envoie lieu_depart, lieu_destination, nb_places, date_debut
			// L'API attend lieu_depart_id, lieu_destination_id, nombre_passager, date_heure_debut
			$data = [
				'titre' => $request->request->get('titre'),
				'description' => $request->request->get('description'),
				'prix' => $request->request->get('prix'),
				'date_heure_debut' => $request->request->get('date_debut'), // transformation!
				'date_heure_fin' => $request->request->get('date_fin'), // transformation!
				'auteur_id' => $request->getSession()->get('user_id'), // depuis la session
				'lieu_depart_id' => $request->request->get('lieu_depart'), // transformation!
				'lieu_destination_id' => $request->request->get('lieu_destination'), // transformation!
				'nombre_passager' => $request->request->get('nb_places'), // transformation!
			];
		}

		// Ajouter l'auteur depuis la session si pas présent
		if (!isset($data['auteur_id'])) {
			$data['auteur_id'] = $request->getSession()->get('user_id');
		}

		// Validation basique des champs obligatoires avec messages détaillés
		$missingFields = [];
		if (empty($data['titre'])) $missingFields[] = 'titre';
		if (empty($data['description'])) $missingFields[] = 'description';
		if (empty($data['prix'])) $missingFields[] = 'prix';
		if (empty($data['date_heure_debut'])) $missingFields[] = 'date_heure_debut (date de début)';
		if (empty($data['auteur_id'])) $missingFields[] = 'auteur_id (utilisateur non connecté)';
		if (empty($data['lieu_depart_id'])) $missingFields[] = 'lieu_depart_id (lieu de départ)';
		if (empty($data['lieu_destination_id'])) $missingFields[] = 'lieu_destination_id (lieu de destination)';
		if (empty($data['nombre_passager'])) $missingFields[] = 'nombre_passager (nombre de places)';

		// ✅ NOUVEAU : Pour les trajets, la date de fin est obligatoire
		if (empty($data['date_heure_fin'])) $missingFields[] = 'date_heure_fin (date de fin obligatoire pour les trajets)';

		if (!empty($missingFields)) {
			return $this->json([
				'status' => 'error',
				'message' => 'Champs obligatoires manquants: ' . implode(', ', $missingFields),
				'missing_fields' => $missingFields,
				'received_data' => $data
			], Response::HTTP_BAD_REQUEST);
		}

		// ✅ NOUVEAU : Validation des dates pour les trajets
		try {
			$dateDebut = new \DateTime($data['date_heure_debut']);
			$dateFin = new \DateTime($data['date_heure_fin']);

			if ($dateFin <= $dateDebut) {
				return $this->json([
					'status' => 'error',
					'message' => 'La date de fin doit être postérieure à la date de début',
					'received_data' => $data
				], Response::HTTP_BAD_REQUEST);
			}
		} catch (\Exception $e) {
			return $this->json([
				'status' => 'error',
				'message' => 'Format de date invalide',
				'received_data' => $data
			], Response::HTTP_BAD_REQUEST);
		}

		// Utiliser le service de validation
		$errors = $this->validationService->validateTrajetData($data);
		if (!empty($errors)) {
			return $this->json([
				'status' => 'error',
				'message' => 'Validation échouée',
				'errors' => $errors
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

			// Create AnnonceTrajet
			$annonceTrajet = new ANNONCESTRAJETS();

			// Set relationships for AnnonceTrajet
			$lieuDestination = $entityManager->getRepository(LIEUXCONNU::class)->find($data['lieu_destination_id']);
			if (!$lieuDestination) {
				return $this->json([
					'status' => 'error',
					'message' => 'Lieu de destination not found',
				], Response::HTTP_BAD_REQUEST);
			}
			$annonceTrajet->setLieuDestination($lieuDestination);
			$annonceTrajet->setNombrePassager((int)$data['nombre_passager']);

			// Set annonce_parent last to ensure bidirectional relationship
			$annonceTrajet->setAnnonceParent($annonce);

			// Persist both entities
			$entityManager->persist($annonce);
			$entityManager->persist($annonceTrajet);
			$entityManager->flush();

			// Logger la création
			$this->apiLogger->logCreate('ANNONCES', $annonce->getId(), $auteur, [
				'type' => 'trajet',
				'titre' => $annonce->getTitre(),
				'prix' => $annonce->getPrix()
			]);

			return $this->json([
				'status' => 'success',
				'message' => 'Annonce de trajet created successfully',
				'data' => [
					'id' => $annonce->getId(),
					'titre' => $annonce->getTitre(),
					'description' => $annonce->getDescription(),
					'prix' => $annonce->getPrix(),
					'type' => 'trajet'
				]
			], Response::HTTP_CREATED);
		} catch (\Exception $e) {
			return $this->json([
				'status' => 'error',
				'message' => 'Error creating annonce de trajet: ' . $e->getMessage(),
			], Response::HTTP_INTERNAL_SERVER_ERROR);
		}
	}

	#[Route('/{id}', name: 'api_annonces_show', methods: ['GET'])]
	public function show(int $id): JsonResponse
	{
		$annonce = $this->annoncesRepository->find($id);

		if (!$annonce) {
			return $this->json([
				'status' => 'error',
				'message' => 'Annonce non trouvée',
			], Response::HTTP_NOT_FOUND);
		}

		// Construire les données de la même façon que dans index()
		$data = [
			'id' => $annonce->getId(),
			'titre' => $annonce->getTitre(),
			'description' => $annonce->getDescription(),
			'prix' => $annonce->getPrix(),
			'statut' => $annonce->getStatut() ? $annonce->getStatut()->value : 'unknown',
			'timestamp_upload' => $annonce->getTimestampUpload() ? $annonce->getTimestampUpload()->format('Y-m-d H:i:s') : null,
			'date_heure_debut_intervalle' => $annonce->getDateHeureDebutIntervalle() ? $annonce->getDateHeureDebutIntervalle()->format('Y-m-d H:i:s') : null,
			'date_heure_fin_intervalle' => $annonce->getDateHeureFinIntervalle() ? $annonce->getDateHeureFinIntervalle()->format('Y-m-d H:i:s') : null,
		];

		// Ajouter les informations de l'auteur
		if ($annonce->getAuteur()) {
			$data['auteur'] = [
				'id' => $annonce->getAuteur()->getId(),
				'nom' => $annonce->getAuteur()->getNom(),
				'prenom' => $annonce->getAuteur()->getPrenom(),
				'email' => $annonce->getAuteur()->getEmail()
			];
		} else {
			$data['auteur'] = null;
		}

		// Ajouter les informations du lieu de départ
		if ($annonce->getLieuDepartConnu()) {
			$lieu = $annonce->getLieuDepartConnu();
			$adresse = ($lieu->getNumRue() ? $lieu->getNumRue() . ' ' : '') . ($lieu->getNomRue() ?? '');

			$data['lieu_depart'] = [
				'id' => $lieu->getId(),
				'ville' => $lieu->getVille(),
				'code_postal' => $lieu->getCodePostal(),
				'adresse' => trim($adresse),
				'nom_rue' => $lieu->getNomRue(),
				'num_rue' => $lieu->getNumRue(),
				'region' => $lieu->getRegion(),
				'pays' => $lieu->getPays()
			];
		} else {
			$data['lieu_depart'] = null;
		}

		// ✅ Déterminer le type et les détails + ajouter l'ID spécialisé pour la modification
		$annonceLivraison = $this->getAnnonceLivraisonByAnnonce($annonce);
		$annoncePrestataire = $this->getAnnoncePrestataireByAnnonce($annonce);
		$annonceTrajet = $this->getAnnonceTrajetByAnnonce($annonce);

		if ($annonceLivraison) {
			$data['type'] = 'livraison';
			$data['specialized_id'] = $annonceLivraison->getId(); // ✅ ID pour la modification
			$data['details'] = [];

			if ($annonceLivraison->getLieuArrivee()) {
				$lieuArrivee = $annonceLivraison->getLieuArrivee();
				$adresseArrivee = ($lieuArrivee->getNumRue() ? $lieuArrivee->getNumRue() . ' ' : '') . ($lieuArrivee->getNomRue() ?? '');

				$data['details']['lieu_arrivee'] = [
					'id' => $lieuArrivee->getId(),
					'ville' => $lieuArrivee->getVille(),
					'code_postal' => $lieuArrivee->getCodePostal(),
					'adresse' => trim($adresseArrivee),
					'nom_rue' => $lieuArrivee->getNomRue(),
					'num_rue' => $lieuArrivee->getNumRue(),
					'region' => $lieuArrivee->getRegion(),
					'pays' => $lieuArrivee->getPays()
				];
			}

			if ($annonceLivraison->getColis()) {
				$colis = $annonceLivraison->getColis();
				$data['details']['colis'] = [
					'id' => $colis->getId(),
					'nom' => $colis->getNom(),
					'poids' => $colis->getPoids(),
					'hauteur' => $colis->getHauteur(),
					'longueur' => $colis->getLongueur(),
					'largeur' => $colis->getLargeur(),
					'fragile' => $colis->isFragile(),
					'infos' => $colis->getInfos()
				];
			}
		} elseif ($annoncePrestataire) {
			$data['type'] = 'prestation';
			$data['specialized_id'] = $annoncePrestataire->getId(); // ✅ ID pour la modification
			$data['details'] = [];

			if ($annoncePrestataire->getTypePresta()) {
				$data['details']['type_prestation'] = [
					'id' => $annoncePrestataire->getTypePresta()->getId(),
					'nom' => $annoncePrestataire->getTypePresta()->getNom()
				];
			}
		} elseif ($annonceTrajet) {
			$data['type'] = 'trajet';
			$data['specialized_id'] = $annonceTrajet->getId(); // ✅ ID pour la modification
			$data['details'] = [];

			if ($annonceTrajet->getLieuDestination()) {
				$lieuDestination = $annonceTrajet->getLieuDestination();
				$adresseDestination = ($lieuDestination->getNumRue() ? $lieuDestination->getNumRue() . ' ' : '') . ($lieuDestination->getNomRue() ?? '');

				$data['details']['lieu_destination'] = [
					'id' => $lieuDestination->getId(),
					'ville' => $lieuDestination->getVille(),
					'code_postal' => $lieuDestination->getCodePostal(),
					'adresse' => trim($adresseDestination),
					'nom_rue' => $lieuDestination->getNomRue(),
					'num_rue' => $lieuDestination->getNumRue(),
					'region' => $lieuDestination->getRegion(),
					'pays' => $lieuDestination->getPays()
				];
			}

			$data['details']['nb_places'] = $annonceTrajet->getNombrePassager();
		} else {
			$data['type'] = 'unknown';
			$data['specialized_id'] = null;
			$data['details'] = null;
		}

		return $this->json([
			'status' => 'success',
			'data' => $data,
		]);
	}

	#[Route('/livraisons/{id}', name: 'api_annonces_livraisons_update', methods: ['PUT'])]
	public function updateLivraison(int $id, Request $request): JsonResponse
	{
		$data = json_decode($request->getContent(), true);

		// Find the existing AnnonceLivraison by its ID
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

		// DEBUG TEMPORAIRE
		error_log("🚀 DEBUG API PRESTATAIRE: Méthode appelée avec ID = $id");
		error_log("🚀 DEBUG API PRESTATAIRE: Données reçues = " . json_encode($data));
		error_log("🚀 DEBUG API PRESTATAIRE: Content-Type = " . $request->headers->get('Content-Type'));
		error_log("🚀 DEBUG API PRESTATAIRE: Raw content = " . $request->getContent());



		// Find the existing AnnoncePrestataire by its ID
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
				error_log("🚀 DEBUG API PRESTATAIRE: Recherche type_prestation_id = " . $data['type_prestation_id']);
				$typePrestation = $entityManager->getRepository(\App\Entity\TYPESPRESTATION::class)->find($data['type_prestation_id']);
				if ($typePrestation) {
					error_log("🚀 DEBUG API PRESTATAIRE: Type trouvé = " . $typePrestation->getNom() . " (ID: " . $typePrestation->getId() . ")");
					$annoncePrestataire->setTypePresta($typePrestation);
					error_log("🚀 DEBUG API PRESTATAIRE: setTypePresta() appelé");
				} else {
					error_log("❌ DEBUG API PRESTATAIRE: Type prestation NON TROUVÉ pour ID = " . $data['type_prestation_id']);
				}
			} else {
				error_log("❌ DEBUG API PRESTATAIRE: type_prestation_id NON PRÉSENT dans les données");
			}

			$entityManager->flush();

			// DEBUG TEMPORAIRE - Vérifier l'état après flush
			$annoncePrestataire = $this->annoncesPrestataireRepository->find($id); // Recharger depuis la DB
			error_log("🚀 DEBUG API PRESTATAIRE: Après flush - Type = " . ($annoncePrestataire->getTypePresta() ? $annoncePrestataire->getTypePresta()->getNom() . " (ID: " . $annoncePrestataire->getTypePresta()->getId() . ")" : "NULL"));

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

		// Find the existing AnnonceTrajet by its ID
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

	/**
	 * 🔄 NOUVEAU : Soft delete - Change le statut en "supprimée" au lieu de supprimer physiquement
	 */
	#[Route('/{id}', name: 'api_annonces_delete', methods: ['DELETE'])]
	public function delete(int $id, Request $request): JsonResponse
	{
		$session = $request->getSession();

		if (!$session->has('user_id')) {
			return $this->json(['status' => 'error', 'message' => 'Non authentifié'], Response::HTTP_UNAUTHORIZED);
		}

		$userId = $session->get('user_id');
		$user = $this->entityManager->getRepository(\App\Entity\COMPTE::class)->find($userId);

		$annonce = $this->annoncesRepository->find($id);

		if (!$annonce) {
			return $this->json([
				'status' => 'error',
				'message' => 'Annonce non trouvée',
			], Response::HTTP_NOT_FOUND);
		}

		// Vérifier que l'utilisateur est propriétaire de l'annonce
		if ($annonce->getAuteur()->getId() !== $userId) {
			return $this->json([
				'status' => 'error',
				'message' => 'Vous ne pouvez supprimer que vos propres annonces'
			], Response::HTTP_FORBIDDEN);
		}

		// Vérifier que l'annonce n'est pas déjà supprimée
		if ($annonce->getStatut() === \App\Enum\StatutAnnonce::SUPPRIMEE) {
			return $this->json([
				'status' => 'error',
				'message' => 'Cette annonce est déjà supprimée'
			], Response::HTTP_BAD_REQUEST);
		}

		try {
			$ancienStatut = $annonce->getStatut()->value;

			// ✅ SOFT DELETE : Changer le statut au lieu de supprimer physiquement
			$annonce->setStatut(\App\Enum\StatutAnnonce::SUPPRIMEE);
			$this->entityManager->persist($annonce);
			$this->entityManager->flush();

			// Logger la suppression soft
			$this->apiLogger->logUpdate(
				'ANNONCES',
				$annonce->getId(),
				$user,
				['statut' => $ancienStatut],
				['statut' => 'supprimee']
			);

			return $this->json([
				'status' => 'success',
				'message' => 'Annonce supprimée avec succès',
				'data' => [
					'annonce_id' => $annonce->getId(),
					'ancien_statut' => $ancienStatut,
					'nouveau_statut' => 'supprimee'
				]
			], Response::HTTP_OK);
		} catch (\Exception $e) {
			return $this->json([
				'status' => 'error',
				'message' => 'Erreur lors de la suppression : ' . $e->getMessage()
			], Response::HTTP_INTERNAL_SERVER_ERROR);
		}
	}

	#[Route('/prestataires/available', name: 'api_annonces_prestataires_available', methods: ['GET'])]
	public function getAvailableForPrestataires(Request $request): JsonResponse
	{
		try {
			// Récupérer TOUTES les annonces de prestation actives avec leurs relations
			$qb = $this->annoncesPrestataireRepository->createQueryBuilder('ap')
				->join('ap.annonce_parent', 'a')
				->join('ap.type_presta', 'tp')
				->join('a.lieu_depart_connu', 'l')
				->join('a.auteur', 'auteur')
				->leftJoin('ap.Prestation', 'p')
				->where('a.statut = :statut')
				->setParameter('statut', \App\Enum\StatutAnnonce::ACTIVE)
				->orderBy('a.timestamp_upload', 'DESC');

			$annoncesPrestataire = $qb->getQuery()->getResult();

			$annoncesList = [];

			foreach ($annoncesPrestataire as $annoncePrestataire) {
				$annonce = $annoncePrestataire->getAnnonceParent();
				$aPrestation = $annoncePrestataire->getPrestation() !== null;

				$annoncesList[] = [
					'id' => $annoncePrestataire->getId(),
					'annonce_id' => $annonce->getId(),
					'type' => 'prestation',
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
					'a_prestation' => $aPrestation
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
				'message' => 'Erreur lors de la récupération des annonces : ' . $e->getMessage(),
				'trace' => $e->getTraceAsString()
			], Response::HTTP_INTERNAL_SERVER_ERROR);
		}
	}

	#[Route('/livraisons/available', name: 'api_annonces_livraisons_available', methods: ['GET'])]
	public function getAvailableForLivraisons(Request $request): JsonResponse
	{
		try {
			// Récupérer TOUTES les annonces de livraison actives avec leurs relations
			$qb = $this->annoncesLivraisonsRepository->createQueryBuilder('al')
				->join('al.annonce_parent', 'a')
				->join('a.lieu_depart_connu', 'ld')
				->join('al.lieu_arrivee', 'la')
				->join('al.colis', 'c')
				->join('a.auteur', 'auteur')
				->leftJoin('al.Livraison', 'l')
				->where('a.statut = :statut')
				->setParameter('statut', \App\Enum\StatutAnnonce::ACTIVE)
				->orderBy('a.timestamp_upload', 'DESC');

			$annoncesLivraison = $qb->getQuery()->getResult();

			$annoncesList = [];

			foreach ($annoncesLivraison as $annonceLivraison) {
				$annonce = $annonceLivraison->getAnnonceParent();
				$aLivraison = $annonceLivraison->getLivraison() !== null;

				$annoncesList[] = [
					'id' => $annonceLivraison->getId(),
					'annonce_id' => $annonce->getId(),
					'type' => 'livraison',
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
					'lieu_arrivee' => [
						'id' => $annonceLivraison->getLieuArrivee()->getId(),
						'ville' => $annonceLivraison->getLieuArrivee()->getVille(),
						'code_postal' => $annonceLivraison->getLieuArrivee()->getCodePostal(),
						'nom_rue' => $annonceLivraison->getLieuArrivee()->getNomRue(),
						'numero_rue' => $annonceLivraison->getLieuArrivee()->getNumRue(),
						'pays' => $annonceLivraison->getLieuArrivee()->getPays()
					],
					'details_livraison' => [
						'colis' => [
							'nom' => $annonceLivraison->getColis()->getNom(),
							'poids' => $annonceLivraison->getColis()->getPoids(),
							'dimensions' => [
								'hauteur' => $annonceLivraison->getColis()->getHauteur(),
								'longueur' => $annonceLivraison->getColis()->getLongueur(),
								'largeur' => $annonceLivraison->getColis()->getLargeur()
							],
							'fragile' => $annonceLivraison->getColis()->isFragile(),
							'couleur' => $annonceLivraison->getColis()->getCouleurMaj(),
							'materiau' => $annonceLivraison->getColis()->getMateriauMaj(),
							'infos' => $annonceLivraison->getColis()->getInfos()
						]
					],
					'a_livraison' => $aLivraison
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
				'message' => 'Erreur lors de la récupération des annonces : ' . $e->getMessage(),
				'trace' => $e->getTraceAsString()
			], Response::HTTP_INTERNAL_SERVER_ERROR);
		}
	}

	#[Route('/trajets/available', name: 'api_annonces_trajets_available', methods: ['GET'])]
	public function getAvailableForTrajets(Request $request): JsonResponse
	{
		try {
			// Récupérer TOUTES les annonces de trajet actives avec leurs relations
			$qb = $this->annoncesTrajetsRepository->createQueryBuilder('at')
				->join('at.annonce_parent', 'a')
				->join('a.lieu_depart_connu', 'ld')
				->join('at.lieu_destination', 'la')
				->join('a.auteur', 'auteur')
				->leftJoin('at.Trajet', 't')
				->where('a.statut = :statut')
				->setParameter('statut', \App\Enum\StatutAnnonce::ACTIVE)
				->orderBy('a.timestamp_upload', 'DESC');

			$annoncesTrajets = $qb->getQuery()->getResult();

			$annoncesList = [];

			foreach ($annoncesTrajets as $annonceTrajet) {
				$annonce = $annonceTrajet->getAnnonceParent();
				$aTrajet = $annonceTrajet->getTrajet() !== null;

				$annoncesList[] = [
					'id' => $annonceTrajet->getId(),
					'annonce_id' => $annonce->getId(),
					'type' => 'trajet',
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
					'lieu_arrivee' => [
						'id' => $annonceTrajet->getLieuDestination()->getId(),
						'ville' => $annonceTrajet->getLieuDestination()->getVille(),
						'code_postal' => $annonceTrajet->getLieuDestination()->getCodePostal(),
						'nom_rue' => $annonceTrajet->getLieuDestination()->getNomRue(),
						'numero_rue' => $annonceTrajet->getLieuDestination()->getNumRue(),
						'pays' => $annonceTrajet->getLieuDestination()->getPays()
					],
					'details_trajet' => [
						'nb_places' => $annonceTrajet->getNombrePassager()
					],
					'a_trajet' => $aTrajet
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
				'message' => 'Erreur lors de la récupération des annonces : ' . $e->getMessage(),
				'trace' => $e->getTraceAsString()
			], Response::HTTP_INTERNAL_SERVER_ERROR);
		}
	}

	/**
	 * 🔍 NOUVEAU : Route de diagnostic pour comprendre pourquoi les prestataires ne voient rien
	 */
	#[Route('/debug/prestataires-diagnostic', name: 'api_annonces_debug_prestataires_diagnostic', methods: ['GET'])]
	public function debugPrestataireDiagnostic(Request $request): JsonResponse
	{
		$session = $request->getSession();

		if (!$session->has('user_id')) {
			return $this->json(['status' => 'error', 'message' => 'Non authentifié'], Response::HTTP_UNAUTHORIZED);
		}

		$userId = $session->get('user_id');
		$user = $this->entityManager->getRepository(\App\Entity\COMPTE::class)->find($userId);

		try {
			// 1. Compter toutes les annonces de prestation par statut
			$qbStats = $this->annoncesPrestataireRepository->createQueryBuilder('ap')
				->select('a.statut as statut, COUNT(ap.id) as count')
				->join('ap.annonce_parent', 'a')
				->groupBy('a.statut');

			$statsParStatut = $qbStats->getQuery()->getResult();

			// 2. Compter les annonces de prestation actives
			$qbActives = $this->annoncesPrestataireRepository->createQueryBuilder('ap')
				->select('COUNT(ap.id)')
				->join('ap.annonce_parent', 'a')
				->where('a.statut = :statut')
				->setParameter('statut', \App\Enum\StatutAnnonce::ACTIVE);

			$totalActives = $qbActives->getQuery()->getSingleScalarResult();

			// 3. Compter celles avec déjà une prestation
			$qbAvecPrestation = $this->annoncesPrestataireRepository->createQueryBuilder('ap')
				->select('COUNT(ap.id)')
				->join('ap.annonce_parent', 'a')
				->join('ap.Prestation', 'p')
				->where('a.statut = :statut')
				->setParameter('statut', \App\Enum\StatutAnnonce::ACTIVE);

			$totalAvecPrestation = $qbAvecPrestation->getQuery()->getSingleScalarResult();

			// 4. Compter celles de l'utilisateur actuel
			$qbMesAnnonces = $this->annoncesPrestataireRepository->createQueryBuilder('ap')
				->select('COUNT(ap.id)')
				->join('ap.annonce_parent', 'a')
				->where('a.statut = :statut')
				->andWhere('a.auteur = :user')
				->setParameter('statut', \App\Enum\StatutAnnonce::ACTIVE)
				->setParameter('user', $user);

			$totalMesAnnonces = $qbMesAnnonces->getQuery()->getSingleScalarResult();

			// 5. Quelques exemples d'annonces actives
			$qbExemples = $this->annoncesPrestataireRepository->createQueryBuilder('ap')
				->join('ap.annonce_parent', 'a')
				->join('ap.type_presta', 'tp')
				->leftJoin('ap.Prestation', 'p')
				->where('a.statut = :statut')
				->setParameter('statut', \App\Enum\StatutAnnonce::ACTIVE)
				->setMaxResults(5);

			$exemples = [];
			foreach ($qbExemples->getQuery()->getResult() as $ap) {
				$annonce = $ap->getAnnonceParent();
				$exemples[] = [
					'id' => $ap->getId(),
					'annonce_id' => $annonce->getId(),
					'titre' => $annonce->getTitre(),
					'auteur_id' => $annonce->getAuteur()->getId(),
					'auteur_nom' => $annonce->getAuteur()->getNom(),
					'est_mes_annonces' => $annonce->getAuteur()->getId() === $userId,
					'a_prestation' => $ap->getPrestation() !== null,
					'statut' => $annonce->getStatut()->value,
					'type_prestation' => $ap->getTypePresta()->getNom()
				];
			}

			return $this->json([
				'status' => 'success',
				'diagnostic' => [
					'user_info' => [
						'user_id' => $userId,
						'is_prestataire' => $user->getPrestataire() !== null,
						'nom' => $user->getNom() . ' ' . $user->getPrenom()
					],
					'stats_par_statut' => $statsParStatut,
					'annonces_actives_total' => (int)$totalActives,
					'annonces_avec_prestation' => (int)$totalAvecPrestation,
					'annonces_sans_prestation' => (int)$totalActives - (int)$totalAvecPrestation,
					'mes_annonces_actives' => (int)$totalMesAnnonces,
					'annonces_autres_disponibles' => (int)$totalActives - (int)$totalAvecPrestation - (int)$totalMesAnnonces,
					'exemples_annonces' => $exemples
				]
			], Response::HTTP_OK);
		} catch (\Exception $e) {
			return $this->json([
				'status' => 'error',
				'message' => 'Erreur lors du diagnostic : ' . $e->getMessage(),
				'trace' => $e->getTraceAsString()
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
			// Récupérer l'annonce parent avant la modification
			$annonce = $annoncePrestataire->getAnnonceParent();
			$ancienStatut = $annonce->getStatut()->value;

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
			$prestation->setIdPrestataire($user->getPrestataire());

			// Changer le statut de l'annonce à ACCEPTEE
			$annonce->setStatut(\App\Enum\StatutAnnonce::ACCEPTEE);
			$nouveauStatut = $annonce->getStatut()->value;

			// Créer l'événement automatiquement après la prestation
			$evenement = $this->createEvenementFromPrestation($prestation);

			$this->entityManager->persist($prestation);
			$this->entityManager->persist($annonce);
			$this->entityManager->flush();

			// Logger l'acceptation de la prestation
			$this->apiLogger->logCreate('PRESTATIONS', $prestation->getId(), $user, [
				'annonce_id' => $annonce->getId(),
				'annonce_prestataire_id' => $annoncePrestataire->getId(),
				'prestataire_id' => $user->getPrestataire()->getId(),
				'date_heure_rdv' => $prestation->getDateHeureRdv()->format('Y-m-d H:i:s'),
				'duree_prevu' => $prestation->getDureePrevu()->format('H:i:s'),
				'ancien_statut_annonce' => $ancienStatut,
				'nouveau_statut_annonce' => $nouveauStatut,
				'evenement_id' => $evenement->getId()
			]);

			// Logger la création de l'événement
			$this->apiLogger->logCreate('EVENEMENT', $evenement->getId(), $user, [
				'prestation_id' => $prestation->getId(),
				'annonce_id' => $annonce->getId(),
				'prestataire_compte_id' => $user->getId(),
				'type_evenement' => 'prestation',
				'timestamp_debut' => $evenement->getTimestampDebut()->format('Y-m-d H:i:s'),
				'duree' => $evenement->getDuree()->format('H:i:s')
			]);

			// Vérifier que le changement a bien été persisté
			$this->entityManager->refresh($annonce);
			$statutFinal = $annonce->getStatut()->value;

			return $this->json([
				'status' => 'success',
				'message' => 'Annonce acceptée avec succès - Prestation et événement créés',
				'data' => [
					'prestation_id' => $prestation->getId(),
					'evenement_id' => $evenement->getId(),
					'annonce_prestataire_id' => $annoncePrestataire->getId(),
					'annonce_id' => $annonce->getId(),
					'prestataire_id' => $user->getPrestataire()->getId(),
					'prestataire_compte_id' => $user->getId(),
					'prestataire_nom' => $user->getNom() . ' ' . $user->getPrenom(),
					'date_heure_rdv' => $prestation->getDateHeureRdv()->format('Y-m-d H:i:s'),
					'duree_prevu' => $prestation->getDureePrevu()->format('H:i:s'),
					'evenement' => [
						'timestamp_debut' => $evenement->getTimestampDebut()->format('Y-m-d H:i:s'),
						'duree' => $evenement->getDuree()->format('H:i:s'),
						'type_evenement' => $evenement->getTypeEvenement()->value
					],
					'debug_statut' => [
						'ancien_statut' => $ancienStatut,
						'nouveau_statut' => $nouveauStatut,
						'statut_final' => $statutFinal
					]
				]
			], Response::HTTP_CREATED);
		} catch (\Exception $e) {
			return $this->json([
				'status' => 'error',
				'message' => 'Erreur lors de l\'acceptation : ' . $e->getMessage(),
				'debug' => [
					'trace' => $e->getTraceAsString()
				]
			], Response::HTTP_INTERNAL_SERVER_ERROR);
		}
	}

	#[Route('/prestataires/{id}/details', name: 'api_annonces_prestataires_details', methods: ['GET'])]
	public function getAnnonceDetails(int $id): JsonResponse
	{
		// Récupérer avec les relations nécessaires
		$annoncePrestataire = $this->annoncesPrestataireRepository
			->createQueryBuilder('ap')
			->leftJoin('ap.Prestation', 'p')
			->leftJoin('p.id_prestataire', 'prestataire')
			->leftJoin('prestataire.compte', 'compte')
			->where('ap.id = :id')
			->setParameter('id', $id)
			->getQuery()
			->getOneOrNullResult();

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
				'type' => 'prestation', // 🆕 Ajouter le type pour cohérence
				'specialized_id' => $annoncePrestataire->getId(), // 🆕 Ajouter l'ID spécialisé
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
					'commentaire' => $prestation->getCommentaire(),
					'prestataire' => null
				];

				// Ajouter les informations du prestataire qui a accepté
				$prestataire = $prestation->getIdPrestataire();
				if ($prestataire) {
					$prestataireCompte = $prestataire->getCompte();
					if ($prestataireCompte) {
						$details['prestation']['prestataire'] = [
							'id' => $prestataire->getId(),
							'nom' => $prestataireCompte->getNom(),
							'prenom' => $prestataireCompte->getPrenom(),
							'email' => $prestataireCompte->getEmail()
						];
					} else {
						// Debug: prestataire trouvé mais pas de compte
						$details['prestation']['prestataire'] = [
							'id' => $prestataire->getId(),
							'nom' => 'Compte non trouvé',
							'prenom' => '',
							'email' => 'N/A'
						];
					}
				} else {
					// Debug: pas de prestataire associé - problème critique
					$details['prestation']['prestataire'] = [
						'id' => null,
						'nom' => 'ERREUR: Prestataire non trouvé',
						'prenom' => '',
						'email' => 'N/A',
						'error' => 'La prestation n\'a pas d\'ID prestataire associé - problème de base de données'
					];
				}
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

	#[Route('/debug/prestations-acceptees', name: 'api_annonces_debug_prestations_acceptees', methods: ['GET'])]
	public function debugPrestationsAcceptees(Request $request): JsonResponse
	{
		try {
			// Récupérer toutes les prestations avec leurs relations
			$qb = $this->entityManager->createQueryBuilder();
			$prestations = $qb->select('p, pr, c, ap, a')
				->from('App\Entity\PRESTATIONS', 'p')
				->leftJoin('p.id_prestataire', 'pr')
				->leftJoin('pr.compte', 'c')
				->leftJoin('p.annonce_prestation_parent', 'ap')
				->leftJoin('ap.annonce_parent', 'a')
				->orderBy('p.id', 'DESC')
				->getQuery()
				->getResult();

			$debugData = [];
			$problemes = [];

			foreach ($prestations as $prestation) {
				$annoncePrestataire = $prestation->getAnnoncePrestationParent();
				$annonce = $annoncePrestataire ? $annoncePrestataire->getAnnonceParent() : null;
				$prestataire = $prestation->getIdPrestataire();
				$compte = $prestataire ? $prestataire->getCompte() : null;

				$prestationData = [
					'id' => $prestation->getId(),
					'date_heure_rdv' => $prestation->getDateHeureRdv()?->format('Y-m-d H:i:s'),
					'duree_prevu' => $prestation->getDureePrevu()?->format('H:i:s'),
					'annonce_titre' => $annonce ? $annonce->getTitre() : 'N/A',
					'annonce_statut' => $annonce ? $annonce->getStatut()->value : 'N/A',
					'has_prestataire_id' => $prestataire !== null,
					'prestataire_id' => $prestataire ? $prestataire->getId() : null,
					'compte_id' => $compte ? $compte->getId() : null,
					'compte_nom' => $compte ? $compte->getNom() . ' ' . $compte->getPrenom() : 'N/A',
				];

				// Identifier les problèmes
				if (!$prestataire) {
					$problemes[] = [
						'prestation_id' => $prestation->getId(),
						'probleme' => 'Aucun prestataire associé à cette prestation',
						'details' => 'La prestation existe mais n\'a pas d\'ID prestataire'
					];
				} elseif (!$compte) {
					$problemes[] = [
						'prestation_id' => $prestation->getId(),
						'prestataire_id' => $prestataire->getId(),
						'probleme' => 'Prestataire existe mais compte associé introuvable',
						'details' => 'Le prestataire existe mais son compte est null'
					];
				}

				$debugData[] = $prestationData;
			}

			return $this->json([
				'status' => 'success',
				'data' => [
					'total_prestations' => count($prestations),
					'problemes_count' => count($problemes),
					'prestations' => $debugData,
					'problemes' => $problemes
				]
			]);
		} catch (\Exception $e) {
			return $this->json([
				'status' => 'error',
				'message' => 'Erreur lors du debug : ' . $e->getMessage()
			], Response::HTTP_INTERNAL_SERVER_ERROR);
		}
	}

	#[Route('/{id}/prestation-acceptee', name: 'api_annonces_prestation_acceptee', methods: ['GET'])]
	public function getPrestationAcceptee(int $id): JsonResponse
	{
		try {
			// Récupérer l'annonce générale
			$annonce = $this->annoncesRepository->find($id);

			if (!$annonce) {
				return $this->json([
					'status' => 'error',
					'message' => 'Annonce non trouvée'
				], Response::HTTP_NOT_FOUND);
			}

			// Vérifier que c'est bien une annonce de prestation
			if ($annonce->getStatut() !== \App\Enum\StatutAnnonce::ACCEPTEE) {
				return $this->json([
					'status' => 'error',
					'message' => 'Cette annonce n\'est pas acceptée'
				], Response::HTTP_BAD_REQUEST);
			}

			// Trouver l'ANNONCESPRESTATAIRE liée à cette annonce
			$annoncePrestataire = $this->annoncesPrestataireRepository->findOneBy([
				'annonce_parent' => $annonce
			]);

			if (!$annoncePrestataire) {
				return $this->json([
					'status' => 'error',
					'message' => 'Annonce de prestataire non trouvée'
				], Response::HTTP_NOT_FOUND);
			}

			// Récupérer la prestation acceptée avec ses relations
			$prestation = $this->entityManager->createQueryBuilder()
				->select('p, prestataire, compte')
				->from('App\Entity\PRESTATIONS', 'p')
				->leftJoin('p.id_prestataire', 'prestataire')
				->leftJoin('prestataire.compte', 'compte')
				->where('p.annonce_prestation_parent = :annoncePrestataire')
				->setParameter('annoncePrestataire', $annoncePrestataire)
				->getQuery()
				->getOneOrNullResult();

			if (!$prestation) {
				return $this->json([
					'status' => 'error',
					'message' => 'Aucune prestation trouvée pour cette annonce'
				], Response::HTTP_NOT_FOUND);
			}

			// Construire les détails de la prestation acceptée
			$prestationData = [
				'id' => $prestation->getId(),
				'date_heure_rdv' => $prestation->getDateHeureRdv()?->format('Y-m-d H:i:s'),
				'duree_prevu' => $prestation->getDureePrevu()?->format('H:i:s'),
				'note' => $prestation->getNote(),
				'commentaire' => $prestation->getCommentaire(),
				'prestataire' => null
			];

			// Récupérer les informations du prestataire
			$prestataire = $prestation->getIdPrestataire();
			if ($prestataire) {
				$compte = $prestataire->getCompte();
				if ($compte) {
					$prestationData['prestataire'] = [
						'id' => $prestataire->getId(),
						'nom' => $compte->getNom(),
						'prenom' => $compte->getPrenom(),
						'email' => $compte->getEmail(),
						'note_moyenne' => $prestataire->getNoteMoyenne()
					];
				} else {
					$prestationData['prestataire'] = [
						'id' => $prestataire->getId(),
						'nom' => 'Compte non trouvé',
						'prenom' => '',
						'email' => 'N/A',
						'note_moyenne' => null,
						'error' => 'Compte associé au prestataire introuvable'
					];
				}
			} else {
				$prestationData['prestataire'] = [
					'id' => null,
					'nom' => 'Prestataire non trouvé',
					'prenom' => '',
					'email' => 'N/A',
					'note_moyenne' => null,
					'error' => 'Aucun prestataire associé à cette prestation'
				];
			}

			return $this->json([
				'status' => 'success',
				'data' => $prestationData
			], Response::HTTP_OK);
		} catch (\Exception $e) {
			return $this->json([
				'status' => 'error',
				'message' => 'Erreur lors de la récupération des détails de prestation : ' . $e->getMessage()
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

	#[Route('/prestataires/debug-all', name: 'api_annonces_prestataires_debug_all', methods: ['GET'])]
	public function debugAllAnnoncesPrestataires(Request $request): JsonResponse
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
			// Récupérer TOUTES les annonces de prestation, peu importe leur statut
			$qb = $this->annoncesPrestataireRepository->createQueryBuilder('ap')
				->join('ap.annonce_parent', 'a')
				->join('ap.type_presta', 'tp')
				->join('a.lieu_depart_connu', 'l')
				->join('a.auteur', 'auteur')
				->leftJoin('ap.Prestation', 'p')
				->orderBy('a.timestamp_upload', 'DESC');

			$annoncesPrestataire = $qb->getQuery()->getResult();

			$annoncesList = [];
			$statistiques = [
				'total' => 0,
				'par_statut' => [],
				'avec_prestation' => 0,
				'sans_prestation' => 0,
				'actives_sans_prestation' => 0
			];

			foreach ($annoncesPrestataire as $annoncePrestataire) {
				$annonce = $annoncePrestataire->getAnnonceParent();
				$estMonAnnonce = $annonce->getAuteur()->getId() == $userId;
				$aPrestation = $annoncePrestataire->getPrestation() !== null;
				$statut = $annonce->getStatut()->value;

				// Statistiques
				$statistiques['total']++;
				$statistiques['par_statut'][$statut] = ($statistiques['par_statut'][$statut] ?? 0) + 1;

				if ($aPrestation) {
					$statistiques['avec_prestation']++;
				} else {
					$statistiques['sans_prestation']++;
					if ($statut === \App\Enum\StatutAnnonce::ACTIVE->value) {
						$statistiques['actives_sans_prestation']++;
					}
				}

				$annoncesList[] = [
					'id' => $annoncePrestataire->getId(),
					'annonce_id' => $annonce->getId(),
					'titre' => $annonce->getTitre(),
					'description' => $annonce->getDescription(),
					'prix' => $annonce->getPrix(),
					'date_debut' => $annonce->getDateHeureDebutIntervalle()?->format('Y-m-d H:i:s'),
					'date_fin' => $annonce->getDateHeureFinIntervalle()?->format('Y-m-d H:i:s'),
					'timestamp_upload' => $annonce->getTimestampUpload()?->format('Y-m-d H:i:s'),
					'statut' => $statut,
					'a_prestation' => $aPrestation,
					'prestation_id' => $aPrestation ? $annoncePrestataire->getPrestation()->getId() : null,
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
					'est_disponible' => !$estMonAnnonce && !$aPrestation,
					'est_mon_annonce' => $estMonAnnonce
				];
			}

			// Vérifier aussi les types de prestation disponibles
			$typesPrestation = $this->entityManager->getRepository(\App\Entity\TYPESPRESTATION::class)->findAll();
			$typesData = [];
			foreach ($typesPrestation as $type) {
				$typesData[] = [
					'id' => $type->getId(),
					'nom' => $type->getNom(),
					'description' => $type->getDescription()
				];
			}

			return $this->json([
				'status' => 'success',
				'data' => $annoncesList,
				'statistiques' => $statistiques,
				'types_prestation_disponibles' => $typesData,
				'total' => count($annoncesList)
			], Response::HTTP_OK);
		} catch (\Exception $e) {
			return $this->json([
				'status' => 'error',
				'message' => 'Erreur lors de la récupération des annonces : ' . $e->getMessage(),
				'trace' => $e->getTraceAsString()
			], Response::HTTP_INTERNAL_SERVER_ERROR);
		}
	}

	// ================================
	// 🆕 NOUVEAU SYSTÈME DE PROPOSITIONS
	// ================================

	/**
	 * 🚀 NOUVELLE API : Prestataire fait une proposition sur une annonce
	 */
	#[Route('/prestataires/{id}/propose', name: 'api_annonces_prestataires_propose', methods: ['POST'])]
	public function proposeAnnonce(int $id, Request $request): JsonResponse
	{
		$data = json_decode($request->getContent(), true);

		// 🆕 Récupérer l'ID utilisateur depuis les données de la requête
		$userId = $data['user_id'] ?? null;

		if (!$userId) {
			return $this->json(['status' => 'error', 'message' => 'ID utilisateur manquant'], Response::HTTP_UNAUTHORIZED);
		}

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

		// Vérifier que l'annonce n'est pas déjà acceptée définitivement
		if ($annoncePrestataire->getPrestation()) {
			return $this->json([
				'status' => 'error',
				'message' => 'Cette annonce a déjà été acceptée par un prestataire'
			], Response::HTTP_CONFLICT);
		}

		// Vérifier que ce n'est pas sa propre annonce
		$annonce = $annoncePrestataire->getAnnonceParent();
		if ($annonce->getAuteur()->getId() === $userId) {
			return $this->json([
				'status' => 'error',
				'message' => 'Vous ne pouvez pas faire une proposition sur votre propre annonce',
				'debug' => [
					'annonce_id' => $annonce->getId(),
					'annonce_prestataire_id' => $annoncePrestataire->getId(),
					'user_id' => $userId,
					'user_prestataire_id' => $user->getPrestataire()->getId(),
					'auteur_id' => $annonce->getAuteur()->getId()
				]
			], Response::HTTP_FORBIDDEN);
		}

		// Vérifier la logique des propositions de ce prestataire pour cette annonce
		$derniereProposition = $this->statutAnnoncePrestationRepository->findOneBy([
			'id_annonce_prestation' => $annoncePrestataire,
			'id_prestataire' => $user->getPrestataire()
		], ['timestamp' => 'DESC']);

		// Si une proposition existe, vérifier son statut
		if ($derniereProposition) {
			$statutDerniereProposition = $derniereProposition->getStatut();

			// Autoriser seulement si la dernière proposition a été refusée
			if ($statutDerniereProposition !== 'refusé') {
				$message = match ($statutDerniereProposition) {
					'proposé' => 'Vous avez déjà une proposition en cours pour cette annonce',
					'accepté' => 'Votre proposition pour cette annonce a déjà été acceptée',
					default => 'Vous avez déjà une proposition pour cette annonce'
				};

				return $this->json([
					'status' => 'error',
					'message' => $message
				], Response::HTTP_CONFLICT);
			}
		}

		// Les données ont déjà été parsées au début de la fonction
		$dateHeureProposed = $data['date_heure_proposed'] ?? null;
		$dateHeureFinProposed = $data['date_heure_fin_proposed'] ?? null;
		$description = $data['description'] ?? '';
		$prixPropose = $data['prix_propose'] ?? null;

		if (!$dateHeureProposed) {
			return $this->json([
				'status' => 'error',
				'message' => 'La date/heure de début proposée est obligatoire'
			], Response::HTTP_BAD_REQUEST);
		}

		try {
			// Créer la proposition
			$proposition = new STATUTANNONCEPRESTATION();
			$proposition->setIdAnnoncePrestation($annoncePrestataire);
			$proposition->setIdPrestataire($user->getPrestataire());
			$proposition->setStatut('proposé');
			$proposition->setDescription($description);
			$proposition->setTimestamp(new \DateTimeImmutable());
			$proposition->setDateHeureProposed(new \DateTime($dateHeureProposed));

			if ($dateHeureFinProposed) {
				$proposition->setDateHeureFinProposed(new \DateTime($dateHeureFinProposed));
			}

			if ($prixPropose !== null && is_numeric($prixPropose)) {
				$proposition->setPrix((float) $prixPropose);
			}

			$this->entityManager->persist($proposition);
			$this->entityManager->flush();

			// Logger la proposition
			$this->apiLogger->logCreate('STATUTANNONCEPRESTATION', $proposition->getId(), $user, [
				'annonce_id' => $annonce->getId(),
				'annonce_prestataire_id' => $annoncePrestataire->getId(),
				'prestataire_id' => $user->getPrestataire()->getId(),
				'statut' => 'proposé',
				'date_heure_proposed' => $proposition->getDateHeureProposed()->format('Y-m-d H:i:s'),
				'date_heure_fin_proposed' => $proposition->getDateHeureFinProposed()?->format('Y-m-d H:i:s'),
				'description' => $description,
				'prix_propose' => $proposition->getPrix()
			]);

			return $this->json([
				'status' => 'success',
				'message' => 'Proposition envoyée avec succès',
				'data' => [
					'proposition_id' => $proposition->getId(),
					'annonce_prestataire_id' => $annoncePrestataire->getId(),
					'annonce_id' => $annonce->getId(),
					'prestataire_id' => $user->getPrestataire()->getId(),
					'prestataire_nom' => $user->getNom() . ' ' . $user->getPrenom(),
					'statut' => $proposition->getStatut(),
					'date_heure_proposed' => $proposition->getDateHeureProposed()->format('Y-m-d H:i:s'),
					'date_heure_fin_proposed' => $proposition->getDateHeureFinProposed()?->format('Y-m-d H:i:s'),
					'description' => $proposition->getDescription(),
					'prix_propose' => $proposition->getPrix(),
					'timestamp' => $proposition->getTimestamp()->format('Y-m-d H:i:s')
				]
			], Response::HTTP_CREATED);
		} catch (\Exception $e) {
			return $this->json([
				'status' => 'error',
				'message' => 'Erreur lors de la création de la proposition : ' . $e->getMessage(),
				'debug' => [
					'trace' => $e->getTraceAsString()
				]
			], Response::HTTP_INTERNAL_SERVER_ERROR);
		}
	}

	/**
	 * 🔍 NOUVELLE API : Voir toutes les propositions d'une annonce de prestation
	 */
	#[Route('/prestataires/{id}/propositions', name: 'api_annonces_prestataires_propositions', methods: ['GET'])]
	public function getPropositionsAnnonce(int $id, Request $request): JsonResponse
	{
		// 🔍 DEBUG: Logger toutes les informations reçues
		error_log("🔍 [API PROPOSITIONS] === DEBUT DEBUG ===");
		error_log("🔍 [API PROPOSITIONS] Annonce Prestataire ID reçu: " . $id);
		error_log("🔍 [API PROPOSITIONS] Query parameters: " . json_encode($request->query->all()));

		// 🆕 Récupérer l'ID utilisateur depuis les paramètres de requête pour les GET
		$userId = $request->query->get('user_id');
		error_log("🔍 [API PROPOSITIONS] User ID extrait: " . ($userId ?? 'NULL'));

		if (!$userId) {
			error_log("🚨 [API PROPOSITIONS] User ID manquant");
			return $this->json(['status' => 'error', 'message' => 'ID utilisateur manquant'], Response::HTTP_UNAUTHORIZED);
		}

		$user = $this->entityManager->getRepository(COMPTE::class)->find($userId);
		error_log("🔍 [API PROPOSITIONS] User trouvé: " . ($user ? $user->getEmail() . " (ID: " . $user->getId() . ")" : 'NULL'));

		if (!$user) {
			error_log("🚨 [API PROPOSITIONS] User non trouvé");
			return $this->json([
				'status' => 'error',
				'message' => 'Utilisateur non trouvé'
			], Response::HTTP_NOT_FOUND);
		}

		$annoncePrestataire = $this->annoncesPrestataireRepository->find($id);
		error_log("🔍 [API PROPOSITIONS] Annonce Prestataire trouvée: " . ($annoncePrestataire ? "ID " . $annoncePrestataire->getId() : 'NULL'));

		if (!$annoncePrestataire) {
			error_log("🚨 [API PROPOSITIONS] Annonce Prestataire non trouvée pour ID: " . $id);
			return $this->json([
				'status' => 'error',
				'message' => 'Annonce de prestation non trouvée'
			], Response::HTTP_NOT_FOUND);
		}

		$annonce = $annoncePrestataire->getAnnonceParent();
		error_log("🔍 [API PROPOSITIONS] Annonce parent: " . ($annonce ? "ID " . $annonce->getId() . " - " . $annonce->getTitre() : 'NULL'));

		// Vérifier les permissions : 
		// - Le particulier auteur peut voir toutes les propositions
		// - Un prestataire peut voir ses propres propositions et celles acceptées
		$auteurId = $annonce->getAuteur()->getId();
		$userIdInt = (int)$userId; // Conversion explicite en entier

		error_log("🔍 [API PROPOSITIONS] === VERIFICATION AUTEUR ===");
		error_log("🔍 [API PROPOSITIONS] User ID reçu (string): '" . $userId . "' (type: " . gettype($userId) . ")");
		error_log("🔍 [API PROPOSITIONS] User ID converti (int): " . $userIdInt . " (type: " . gettype($userIdInt) . ")");
		error_log("🔍 [API PROPOSITIONS] Auteur annonce ID: " . $auteurId . " (type: " . gettype($auteurId) . ")");
		error_log("🔍 [API PROPOSITIONS] Auteur annonce objet: " . json_encode([
			'id' => $auteurId,
			'email' => $annonce->getAuteur()->getEmail(),
			'nom' => $annonce->getAuteur()->getNom(),
			'prenom' => $annonce->getAuteur()->getPrenom()
		]));

		// Essayer les deux comparaisons
		$estAuteurString = $annonce->getAuteur()->getId() === $userId;
		$estAuteurInt = $annonce->getAuteur()->getId() === $userIdInt;

		error_log("🔍 [API PROPOSITIONS] Comparaison string: " . ($estAuteurString ? 'VRAI' : 'FAUX') . " (" . $auteurId . " === '" . $userId . "')");
		error_log("🔍 [API PROPOSITIONS] Comparaison int: " . ($estAuteurInt ? 'VRAI' : 'FAUX') . " (" . $auteurId . " === " . $userIdInt . ")");

		$estAuteur = $estAuteurInt; // Utiliser la comparaison avec entier
		$estPrestataire = $user->getPrestataire() !== null;

		error_log("🔍 [API PROPOSITIONS] === RESULTAT FINAL ===");
		error_log("🔍 [API PROPOSITIONS] Est auteur: " . ($estAuteur ? 'OUI' : 'NON'));
		error_log("🔍 [API PROPOSITIONS] Est prestataire: " . ($estPrestataire ? 'OUI' : 'NON'));

		if ($estPrestataire) {
			error_log("🔍 [API PROPOSITIONS] Prestataire ID: " . $user->getPrestataire()->getId());
		}

		if (!$estAuteur && !$estPrestataire) {
			return $this->json([
				'status' => 'error',
				'message' => 'Accès non autorisé'
			], Response::HTTP_FORBIDDEN);
		}

		try {
			// 🔍 DEBUG: Récupérer les propositions selon les permissions
			error_log("🔍 [API PROPOSITIONS] === CONSTRUCTION REQUETE ===");
			error_log("🔍 [API PROPOSITIONS] Annonce Prestataire ID pour requête: " . $annoncePrestataire->getId());

			$qb = $this->statutAnnoncePrestationRepository->createQueryBuilder('sap')
				->join('sap.id_prestataire', 'p')
				->join('p.compte', 'c')
				->where('sap.id_annonce_prestation = :annonceId')
				->setParameter('annonceId', $annoncePrestataire->getId())
				->orderBy('sap.timestamp', 'DESC');

			// Si c'est un prestataire (pas l'auteur), il ne voit que ses propositions + les acceptées
			if (!$estAuteur && $estPrestataire) {
				error_log("🔍 [API PROPOSITIONS] Ajout de filtres prestataire - ID: " . $user->getPrestataire()->getId());
				$qb->andWhere('(sap.id_prestataire = :prestataireId OR sap.statut = :statutAccepte)')
					->setParameter('prestataireId', $user->getPrestataire()->getId())
					->setParameter('statutAccepte', 'accepté');
			}

			// 🔍 DEBUG: Logger la requête SQL générée
			$query = $qb->getQuery();
			error_log("🔍 [API PROPOSITIONS] SQL: " . $query->getSQL());
			error_log("🔍 [API PROPOSITIONS] Paramètres: " . json_encode($query->getParameters()->toArray()));

			$propositions = $query->getResult();
			error_log("🔍 [API PROPOSITIONS] Nombre de propositions trouvées: " . count($propositions));

			// 🔍 DEBUG: Logger les détails de chaque proposition
			if (count($propositions) > 0) {
				foreach ($propositions as $prop) {
					error_log("🔍 [API PROPOSITIONS] - Proposition ID: " . $prop->getId() .
						", Statut: " . $prop->getStatut() .
						", Prestataire ID: " . $prop->getIdPrestataire()->getId() .
						", Date: " . $prop->getTimestamp()->format('Y-m-d H:i:s'));
				}
			} else {
				error_log("🔍 [API PROPOSITIONS] Aucune proposition trouvée - vérification directe en DB...");

				// 🔍 DEBUG: Vérifier directement dans la DB s'il y a des données
				$allPropositions = $this->statutAnnoncePrestationRepository->findBy(['id_annonce_prestation' => $annoncePrestataire->getId()]);
				error_log("🔍 [API PROPOSITIONS] Propositions totales dans la DB pour cette annonce prestataire: " . count($allPropositions));

				// 🔍 DEBUG: Afficher chaque proposition trouvée dans la DB
				foreach ($allPropositions as $prop) {
					error_log("🔍 [API PROPOSITIONS] - Proposition DB ID: " . $prop->getId() .
						", Statut: " . $prop->getStatut() .
						", Prestataire ID: " . $prop->getIdPrestataire()->getId() .
						", Description: " . $prop->getDescription() .
						", Date: " . $prop->getTimestamp()->format('Y-m-d H:i:s'));
				}

				// 🔍 DEBUG: Vérifier pourquoi la requête avec jointures ne fonctionne pas
				error_log("🔍 [API PROPOSITIONS] === DEBUG REQUETE AVEC JOINTURES ===");
				$testQb = $this->statutAnnoncePrestationRepository->createQueryBuilder('sap')
					->where('sap.id_annonce_prestation = :annonceId')
					->setParameter('annonceId', $annoncePrestataire->getId());

				$testPropositions = $testQb->getQuery()->getResult();
				error_log("🔍 [API PROPOSITIONS] Propositions sans jointures: " . count($testPropositions));

				// Test avec jointures
				$testQbWithJoins = $this->statutAnnoncePrestationRepository->createQueryBuilder('sap')
					->join('sap.id_prestataire', 'p')
					->join('p.compte', 'c')
					->where('sap.id_annonce_prestation = :annonceId')
					->setParameter('annonceId', $annoncePrestataire->getId());

				try {
					$testPropositionsWithJoins = $testQbWithJoins->getQuery()->getResult();
					error_log("🔍 [API PROPOSITIONS] Propositions avec jointures: " . count($testPropositionsWithJoins));
				} catch (\Exception $e) {
					error_log("🚨 [API PROPOSITIONS] Erreur avec jointures: " . $e->getMessage());
				}

				// Vérifier aussi toutes les annonces prestataires disponibles
				$allAnnoncesPrestataires = $this->annoncesPrestataireRepository->findAll();
				error_log("🔍 [API PROPOSITIONS] Total annonces prestataires en DB: " . count($allAnnoncesPrestataires));

				foreach ($allAnnoncesPrestataires as $ap) {
					if ($ap->getAnnonceParent() && $ap->getAnnonceParent()->getId() === $annonce->getId()) {
						error_log("🔍 [API PROPOSITIONS] - Trouvé annonce prestataire ID: " . $ap->getId() . " pour annonce parent: " . $annonce->getId());

						$propsForThis = $this->statutAnnoncePrestationRepository->findBy(['id_annonce_prestation' => $ap->getId()]);
						error_log("🔍 [API PROPOSITIONS] - Propositions pour cette annonce prestataire: " . count($propsForThis));
					}
				}
			}

			// 🆕 Grouper les propositions par prestataire pour créer un historique
			$propositionsGroupees = [];
			$propositionsData = [];

			foreach ($propositions as $proposition) {
				$prestataire = $proposition->getIdPrestataire();
				$prestataireCompte = $prestataire->getCompte();
				$prestataireId = $prestataire->getId();

				$propositionData = [
					'id' => $proposition->getId(),
					'statut' => $proposition->getStatut(),
					'description' => $proposition->getDescription(),
					'date_heure_proposed' => $proposition->getDateHeureProposed()?->format('Y-m-d H:i:s'),
					'date_heure_fin_proposed' => $proposition->getDateHeureFinProposed()?->format('Y-m-d H:i:s'),
					'prix_propose' => $proposition->getPrix(),
					'timestamp' => $proposition->getTimestamp()->format('Y-m-d H:i:s'),
					'prestataire' => [
						'id' => $prestataire->getId(),
						'compte_id' => $prestataireCompte->getId(),
						'nom' => $prestataireCompte->getNom(),
						'prenom' => $prestataireCompte->getPrenom(),
						'email' => $prestataireCompte->getEmail()
					],
					'est_ma_proposition' => $estPrestataire && $prestataire->getId() === $user->getPrestataire()->getId(),
					'peut_repondre' => $estAuteur && $proposition->getStatut() === 'proposé',
					'est_refus_avec_message' => $proposition->getStatut() === 'refusé' && str_starts_with($proposition->getDescription(), 'REFUS:'),
					'message_refus' => $proposition->getStatut() === 'refusé' && str_starts_with($proposition->getDescription(), 'REFUS:') ?
						substr($proposition->getDescription(), 7) : null
				];

				// Grouper par prestataire pour l'historique
				if (!isset($propositionsGroupees[$prestataireId])) {
					$propositionsGroupees[$prestataireId] = [
						'prestataire' => $propositionData['prestataire'],
						'historique' => []
					];
				}

				$propositionsGroupees[$prestataireId]['historique'][] = $propositionData;

				// Ajouter aussi à la liste plate pour compatibilité
				$propositionsData[] = $propositionData;
			}

			// 🔍 DEBUG: Logger la réponse finale
			$responseData = [
				'status' => 'success',
				'data' => [
					'annonce_id' => $annonce->getId(),
					'annonce_prestataire_id' => $annoncePrestataire->getId(),
					'titre_annonce' => $annonce->getTitre(),
					'propositions' => $propositionsData, // Liste plate pour compatibilité
					'historique_par_prestataire' => array_values($propositionsGroupees), // 🆕 Historique groupé
					'permissions' => [
						'est_auteur' => $estAuteur,
						'est_prestataire' => $estPrestataire,
						'peut_faire_proposition' => $estPrestataire && !$estAuteur && !$annoncePrestataire->getPrestation()
					]
				],
				'total' => count($propositionsData)
			];

			error_log("🔍 [API PROPOSITIONS] === REPONSE FINALE ===");
			error_log("🔍 [API PROPOSITIONS] Total propositions retournées: " . count($propositionsData));
			error_log("🔍 [API PROPOSITIONS] Response data: " . json_encode($responseData, JSON_PRETTY_PRINT));
			error_log("🔍 [API PROPOSITIONS] === FIN DEBUG ===");

			return $this->json($responseData, Response::HTTP_OK);
		} catch (\Exception $e) {
			return $this->json([
				'status' => 'error',
				'message' => 'Erreur lors de la récupération des propositions : ' . $e->getMessage()
			], Response::HTTP_INTERNAL_SERVER_ERROR);
		}
	}

	/**
	 * 🔄 API GÉNÉRIQUE : Détecte le type d'annonce et redirige vers la bonne API
	 */
	#[Route('/propositions/{propositionId}/respond', name: 'api_annonces_propositions_respond', methods: ['POST'])]
	public function respondToProposition(int $propositionId, Request $request): JsonResponse
	{
		// 🚨 DEBUG CRITIQUE : Vérifier si cette méthode est appelée
		file_put_contents('debug_api.log', "🚨 [API RESPOND] MÉTHODE GÉNÉRIQUE APPELÉE - ID: " . $propositionId . " - " . date('Y-m-d H:i:s') . "\n", FILE_APPEND);

		// Récupérer l'ID utilisateur depuis les paramètres de requête
		$userId = $request->query->get('user_id');

		// 🔍 DEBUG: Logger le début de la requête
		error_log("🔍 [API RESPOND] === DEBUT DEBUG RESPOND ===");
		error_log("🔍 [API RESPOND] Proposition ID: " . $propositionId);
		error_log("🔍 [API RESPOND] User ID from URL: " . ($userId ?? 'NULL'));
		error_log("🔍 [API RESPOND] Request method: " . $request->getMethod());
		error_log("🔍 [API RESPOND] Request content: " . $request->getContent());

		$data = json_decode($request->getContent(), true);

		// 🆕 Utiliser l'ID utilisateur depuis l'URL ou depuis les données
		if (!$userId) {
			$userId = $data['user_id'] ?? null;
		}

		error_log("🔍 [API RESPOND] Final User ID: " . ($userId ?? 'NULL'));

		if (!$userId) {
			error_log("🔍 [API RESPOND] ERROR: User ID manquant");
			return $this->json(['status' => 'error', 'message' => 'ID utilisateur manquant'], Response::HTTP_UNAUTHORIZED);
		}

		// 🆕 Ajouter l'ID utilisateur dans les données pour les méthodes spécialisées
		$data['user_id'] = $userId;

		// Créer une nouvelle Request avec les données modifiées
		$modifiedRequest = new Request(
			$request->query->all(),
			$request->request->all(),
			$request->attributes->all(),
			$request->cookies->all(),
			$request->files->all(),
			$request->server->all(),
			json_encode($data)
		);
		$modifiedRequest->headers->add($request->headers->all());

		// Essayer de détecter le type de proposition
		// 1. Vérifier si c'est une proposition de prestation
		error_log("🔍 [API RESPOND] Checking PRESTATION...");
		$propositionPrestation = $this->statutAnnoncePrestationRepository->find($propositionId);
		if ($propositionPrestation) {
			error_log("🔍 [API RESPOND] ✅ PRESTATION found - redirecting to respondToPrestationProposition");
			return $this->respondToPrestationProposition($propositionId, $modifiedRequest);
		}

		// 2. Vérifier si c'est une proposition de livraison
		error_log("🔍 [API RESPOND] Checking LIVRAISON...");
		$propositionLivraison = $this->statutAnnonceLivraisonRepository->find($propositionId);
		if ($propositionLivraison) {
			error_log("🔍 [API RESPOND] ✅ LIVRAISON found - redirecting to respondToLivraisonProposition");
			return $this->respondToLivraisonProposition($propositionId, $modifiedRequest);
		}

		// 3. Vérifier si c'est une proposition de trajet
		error_log("🔍 [API RESPOND] Checking TRAJET...");
		$propositionTrajet = $this->statutAnnonceTrajetRepository->find($propositionId);
		if ($propositionTrajet) {
			error_log("🔍 [API RESPOND] ✅ TRAJET found - redirecting to respondToTrajetProposition");
			return $this->respondToTrajetProposition($propositionId, $modifiedRequest);
		}

		// Aucune proposition trouvée
		error_log("🔍 [API RESPOND] ❌ No proposition found in any table");
		error_log("🔍 [API RESPOND] === FIN DEBUG RESPOND ===");
		return $this->json([
			'status' => 'error',
			'message' => 'Proposition non trouvée'
		], Response::HTTP_NOT_FOUND);
	}

	/**
	 * 🔄 API GÉNÉRIQUE : Détecte le type d'annonce et redirige vers la bonne API (ANCIENNE VERSION)
	 */
	#[Route('/propositions/{propositionId}/respond/old', name: 'api_annonces_propositions_respond_old', methods: ['POST'])]
	public function respondToPropositionOld(int $propositionId, Request $request): JsonResponse
	{
		// 🔍 DEBUG: Logger le début de la requête
		error_log("🔍 [API RESPOND] === DEBUT DEBUG RESPOND ===");
		error_log("🔍 [API RESPOND] Proposition ID: " . $propositionId);
		error_log("🔍 [API RESPOND] Request method: " . $request->getMethod());
		error_log("🔍 [API RESPOND] Request content: " . $request->getContent());

		$data = json_decode($request->getContent(), true);

		// Récupérer l'ID utilisateur
		$userId = $data['user_id'] ?? null;
		error_log("🔍 [API RESPOND] User ID: " . ($userId ?? 'NULL'));

		if (!$userId) {
			error_log("🔍 [API RESPOND] ERROR: User ID manquant");
			return $this->json(['status' => 'error', 'message' => 'ID utilisateur manquant'], Response::HTTP_UNAUTHORIZED);
		}

		// Essayer de détecter le type de proposition
		// 1. Vérifier si c'est une proposition de prestation
		error_log("🔍 [API RESPOND] Checking PRESTATION...");
		$propositionPrestation = $this->statutAnnoncePrestationRepository->find($propositionId);
		if ($propositionPrestation) {
			error_log("🔍 [API RESPOND] ✅ PRESTATION found - redirecting to respondToPrestationProposition");
			return $this->respondToPrestationProposition($propositionId, $request);
		}

		// 2. Vérifier si c'est une proposition de livraison
		error_log("🔍 [API RESPOND] Checking LIVRAISON...");
		$propositionLivraison = $this->statutAnnonceLivraisonRepository->find($propositionId);
		if ($propositionLivraison) {
			error_log("🔍 [API RESPOND] ✅ LIVRAISON found - redirecting to respondToLivraisonProposition");
			return $this->respondToLivraisonProposition($propositionId, $request);
		}

		// 3. Vérifier si c'est une proposition de trajet
		error_log("🔍 [API RESPOND] Checking TRAJET...");
		$propositionTrajet = $this->statutAnnonceTrajetRepository->find($propositionId);
		if ($propositionTrajet) {
			error_log("🔍 [API RESPOND] ✅ TRAJET found - redirecting to respondToTrajetProposition");
			return $this->respondToTrajetProposition($propositionId, $request);
		}

		// Aucune proposition trouvée
		error_log("🔍 [API RESPOND] ❌ No proposition found in any table");
		error_log("🔍 [API RESPOND] === FIN DEBUG RESPOND ===");
		return $this->json([
			'status' => 'error',
			'message' => 'Proposition non trouvée'
		], Response::HTTP_NOT_FOUND);
	}

	/**
	 * ✅❌ NOUVELLE API : Particulier accepte ou refuse une proposition de prestation
	 */
	#[Route('/prestations/propositions/{propositionId}/respond', name: 'api_annonces_prestations_propositions_respond', methods: ['POST'])]
	public function respondToPrestationProposition(int $propositionId, Request $request): JsonResponse
	{
		// 🆕 Récupérer l'ID utilisateur depuis les paramètres de requête ou depuis les données
		$userId = $request->query->get('user_id');

		$data = json_decode($request->getContent(), true);

		// Fallback sur les données du body si pas dans l'URL
		if (!$userId) {
			$userId = $data['user_id'] ?? null;
		}

		if (!$userId) {
			return $this->json(['status' => 'error', 'message' => 'ID utilisateur manquant'], Response::HTTP_UNAUTHORIZED);
		}

		$user = $this->entityManager->getRepository(COMPTE::class)->find($userId);

		if (!$user) {
			return $this->json([
				'status' => 'error',
				'message' => 'Utilisateur non trouvé'
			], Response::HTTP_NOT_FOUND);
		}

		$proposition = $this->statutAnnoncePrestationRepository->find($propositionId);

		if (!$proposition) {
			return $this->json([
				'status' => 'error',
				'message' => 'Proposition non trouvée'
			], Response::HTTP_NOT_FOUND);
		}

		$annoncePrestataire = $proposition->getIdAnnoncePrestation();
		$annonce = $annoncePrestataire->getAnnonceParent();

		// 🔍 DEBUG: Logger les informations d'autorisation
		error_log("🔍 [PRESTATION RESPOND] === AUTORISATION DEBUG ===");
		error_log("🔍 [PRESTATION RESPOND] User ID reçu: " . $userId . " (type: " . gettype($userId) . ")");
		error_log("🔍 [PRESTATION RESPOND] Auteur ID: " . $annonce->getAuteur()->getId() . " (type: " . gettype($annonce->getAuteur()->getId()) . ")");
		error_log("🔍 [PRESTATION RESPOND] Comparaison stricte: " . ($annonce->getAuteur()->getId() !== $userId ? 'FAUX' : 'VRAI'));
		error_log("🔍 [PRESTATION RESPOND] Comparaison non stricte: " . ($annonce->getAuteur()->getId() != $userId ? 'FAUX' : 'VRAI'));

		// Vérifier que c'est bien l'auteur de l'annonce (conversion en entier pour être sûr)
		if ((int)$annonce->getAuteur()->getId() !== (int)$userId) {
			error_log("🔍 [PRESTATION RESPOND] ❌ AUTORISATION REFUSÉE");
			return $this->json([
				'status' => 'error',
				'message' => 'Seul l\'auteur de l\'annonce peut répondre aux propositions'
			], Response::HTTP_FORBIDDEN);
		}

		error_log("🔍 [PRESTATION RESPOND] ✅ AUTORISATION ACCORDÉE");

		// Vérifier que la proposition est en statut "proposé"
		if ($proposition->getStatut() !== 'proposé') {
			return $this->json([
				'status' => 'error',
				'message' => 'Cette proposition a déjà reçu une réponse'
			], Response::HTTP_CONFLICT);
		}

		// Vérifier que l'annonce n'est pas déjà acceptée
		if ($annoncePrestataire->getPrestation()) {
			return $this->json([
				'status' => 'error',
				'message' => 'Cette annonce a déjà été acceptée par un prestataire'
			], Response::HTTP_CONFLICT);
		}

		// Les données ont déjà été parsées au début de la fonction
		$reponse = $data['reponse'] ?? null; // 'accepter' ou 'refuser'
		$messageRefus = $data['message_refus'] ?? null; // Message personnalisé en cas de refus

		if (!in_array($reponse, ['accepter', 'refuser'])) {
			return $this->json([
				'status' => 'error',
				'message' => 'La réponse doit être "accepter" ou "refuser"'
			], Response::HTTP_BAD_REQUEST);
		}

		try {
			$nouveauStatut = $reponse === 'accepter' ? 'accepté' : 'refusé';

			// 🆕 Initialiser les variables pour éviter les erreurs
			$propositionsRefuseesAuto = [];
			$prestation = null;
			$evenement = null;

			// Créer une nouvelle ligne dans STATUTANNONCEPRESTATION avec la réponse
			$reponseProposition = new STATUTANNONCEPRESTATION();
			$reponseProposition->setIdAnnoncePrestation($proposition->getIdAnnoncePrestation());
			$reponseProposition->setIdPrestataire($proposition->getIdPrestataire());
			$reponseProposition->setStatut($nouveauStatut);

			// 🆕 Utiliser le message de refus personnalisé ou la description originale
			if ($reponse === 'refuser' && $messageRefus) {
				$reponseProposition->setDescription("REFUS: " . $messageRefus);
			} else {
				$reponseProposition->setDescription($proposition->getDescription());
			}

			$reponseProposition->setTimestamp(new \DateTimeImmutable());
			$reponseProposition->setDateHeureProposed($proposition->getDateHeureProposed());
			$reponseProposition->setDateHeureFinProposed($proposition->getDateHeureFinProposed());
			$reponseProposition->setPrix($proposition->getPrix());

			$this->entityManager->persist($reponseProposition);

			// Si accepté, créer la PRESTATIONS et changer le statut de l'annonce
			if ($reponse === 'accepter') {
				// Créer la prestation
				$prestation = new \App\Entity\PRESTATIONS();
				$prestation->setDateHeureRdv($proposition->getDateHeureProposed());

				// Calculer la durée si on a une fin
				if ($proposition->getDateHeureFinProposed()) {
					$debut = $proposition->getDateHeureProposed();
					$fin = $proposition->getDateHeureFinProposed();
					$duree = $debut->diff($fin);
					$dureeDateTime = new \DateTime('00:00:00');
					$dureeDateTime->add($duree);
					$prestation->setDureePrevu($dureeDateTime);
				} else {
					// Durée par défaut de 1 heure
					$prestation->setDureePrevu(new \DateTime('01:00:00'));
				}

				$prestation->setAnnoncePrestationParent($annoncePrestataire);
				$prestation->setIdPrestataire($proposition->getIdPrestataire());

				// Créer l'événement automatiquement après la prestation
				$evenement = $this->createEvenementFromPrestation($prestation);

				// Changer le statut de l'annonce à ACCEPTEE
				$annonce->setStatut(\App\Enum\StatutAnnonce::ACCEPTEE);

				// 🆕 Refuser automatiquement toutes les autres propositions en cours
				// Récupérer tous les prestataires qui ont fait des propositions (sauf celui accepté)
				$prestatairesAutres = $this->statutAnnoncePrestationRepository->createQueryBuilder('sap')
					->select('DISTINCT p.id')
					->join('sap.id_prestataire', 'p')
					->where('sap.id_annonce_prestation = :annoncePrestataire')
					->andWhere('sap.id_prestataire != :prestataireAccepte')
					->setParameter('annoncePrestataire', $annoncePrestataire)
					->setParameter('prestataireAccepte', $proposition->getIdPrestataire())
					->getQuery()
					->getScalarResult();

				$autresPropositionsEnCours = [];
				// Pour chaque prestataire, récupérer sa dernière proposition
				foreach ($prestatairesAutres as $prestataireData) {
					$prestataireId = $prestataireData['id'];
					// Récupérer l'objet prestataire
					$prestataireEntity = $this->entityManager->getRepository(\App\Entity\PRESTATAIRE::class)->find($prestataireId);

					if ($prestataireEntity) {
						$derniereProposition = $this->statutAnnoncePrestationRepository->findOneBy([
							'id_annonce_prestation' => $annoncePrestataire,
							'id_prestataire' => $prestataireEntity
						], ['timestamp' => 'DESC']);

						// Ajouter seulement si la dernière proposition est "proposé"
						if ($derniereProposition && $derniereProposition->getStatut() === 'proposé') {
							$autresPropositionsEnCours[] = $derniereProposition;
						}
					}
				}

				$propositionsRefuseesAuto = [];
				foreach ($autresPropositionsEnCours as $propositionEnCours) {
					// Créer une nouvelle entrée avec statut "refusé" pour chaque proposition en cours
					$refusAuto = new STATUTANNONCEPRESTATION();
					$refusAuto->setIdAnnoncePrestation($propositionEnCours->getIdAnnoncePrestation());
					$refusAuto->setIdPrestataire($propositionEnCours->getIdPrestataire());
					$refusAuto->setStatut('refusé');
					$refusAuto->setDescription("REFUS AUTOMATIQUE: Une autre proposition a été acceptée pour cette annonce.");
					$refusAuto->setTimestamp(new \DateTimeImmutable());
					$refusAuto->setDateHeureProposed($propositionEnCours->getDateHeureProposed());
					$refusAuto->setDateHeureFinProposed($propositionEnCours->getDateHeureFinProposed());
					$refusAuto->setPrix($propositionEnCours->getPrix());

					$this->entityManager->persist($refusAuto);
					$propositionsRefuseesAuto[] = $refusAuto;
				}

				$this->entityManager->persist($prestation);
				$this->entityManager->persist($annonce);
			}

			$this->entityManager->persist($reponseProposition);
			$this->entityManager->flush(); // ✅ Flush AVANT les logs pour que les IDs soient générés

			// 🆕 Logger l'acceptation de prestation si c'est une acceptation
			if ($reponse === 'accepter') {
				$this->apiLogger->logCreate('PRESTATIONS', $prestation->getId(), $user, [
					'annonce_id' => $annonce->getId(),
					'annonce_prestataire_id' => $annoncePrestataire->getId(),
					'proposition_id' => $proposition->getId(),
					'prestataire_id' => $proposition->getIdPrestataire()->getId(),
					'date_heure_rdv' => $prestation->getDateHeureRdv()->format('Y-m-d H:i:s'),
					'duree_prevu' => $prestation->getDureePrevu()->format('H:i:s'),
					'statut_annonce' => 'ACCEPTEE',
					'evenement_id' => $evenement->getId(),
					'propositions_refusees_auto' => count($propositionsRefuseesAuto)
				]);

				// Logger la création de l'événement
				$this->apiLogger->logCreate('EVENEMENT', $evenement->getId(), $user, [
					'prestation_id' => $prestation->getId(),
					'annonce_id' => $annonce->getId(),
					'proposition_id' => $proposition->getId(),
					'prestataire_compte_id' => $proposition->getIdPrestataire()->getCompte()->getId(),
					'type_evenement' => 'prestation',
					'timestamp_debut' => $evenement->getTimestampDebut()->format('Y-m-d H:i:s'),
					'duree' => $evenement->getDuree()->format('H:i:s')
				]);

				// 🆕 Logger chaque refus automatique
				foreach ($propositionsRefuseesAuto as $refusAuto) {
					$this->apiLogger->logCreate('STATUTANNONCEPRESTATION', $refusAuto->getId(), $user, [
						'type' => 'refus_automatique',
						'annonce_id' => $annonce->getId(),
						'prestataire_refuse_id' => $refusAuto->getIdPrestataire()->getId(),
						'prestataire_accepte_id' => $proposition->getIdPrestataire()->getId(),
						'proposition_acceptee_id' => $proposition->getId(),
						'statut' => 'refusé',
						'description' => $refusAuto->getDescription()
					]);
				}
			}

			// Logger la réponse à la proposition (APRÈS flush)
			$this->apiLogger->logCreate('STATUTANNONCEPRESTATION', $reponseProposition->getId(), $user, [
				'proposition_originale_id' => $proposition->getId(),
				'annonce_id' => $annonce->getId(),
				'reponse' => $reponse,
				'nouveau_statut' => $nouveauStatut,
				'prestation_creee' => $reponse === 'accepter'
			]);

			$responseData = [
				'status' => 'success',
				'message' => $reponse === 'accepter' ? 'Proposition acceptée avec succès' : 'Proposition refusée',
				'data' => [
					'reponse_id' => $reponseProposition->getId(),
					'proposition_originale_id' => $proposition->getId(),
					'statut' => $nouveauStatut,
					'annonce_id' => $annonce->getId(),
					'prestataire_id' => $proposition->getIdPrestataire()->getId()
				]
			];

			// 🆕 Ajouter les informations sur les refus automatiques si acceptation
			if ($reponse === 'accepter') {
				$responseData['data']['prestation_id'] = $prestation->getId();
				$responseData['data']['evenement_id'] = $evenement->getId();
				$responseData['data']['propositions_refusees_automatiquement'] = count($propositionsRefuseesAuto);

				if (count($propositionsRefuseesAuto) > 0) {
					$responseData['message'] .= sprintf(
						' (%d autre%s proposition%s refusée%s automatiquement)',
						count($propositionsRefuseesAuto),
						count($propositionsRefuseesAuto) > 1 ? 's' : '',
						count($propositionsRefuseesAuto) > 1 ? 's' : '',
						count($propositionsRefuseesAuto) > 1 ? 's' : ''
					);
				}
			}

			if ($reponse === 'accepter') {
				$responseData['data']['prestation_id'] = $prestation->getId();
				$responseData['data']['evenement_id'] = $evenement->getId();
				$responseData['data']['annonce_statut'] = 'ACCEPTEE';
				$responseData['data']['evenement'] = [
					'timestamp_debut' => $evenement->getTimestampDebut()->format('Y-m-d H:i:s'),
					'duree' => $evenement->getDuree()->format('H:i:s'),
					'type_evenement' => $evenement->getTypeEvenement()->value
				];
				$responseData['message'] = 'Proposition acceptée avec succès - Prestation et événement créés';
			}

			return $this->json($responseData, Response::HTTP_CREATED);
		} catch (\Exception $e) {
			return $this->json([
				'status' => 'error',
				'message' => 'Erreur lors de la réponse à la proposition : ' . $e->getMessage(),
				'debug' => [
					'trace' => $e->getTraceAsString()
				]
			], Response::HTTP_INTERNAL_SERVER_ERROR);
		}
	}

	/**
	 * 🚫 NOUVELLE API : Annuler une prestation acceptée
	 */
	#[Route('/{id}/cancel-prestation', name: 'api_annonces_cancel_prestation', methods: ['POST'])]
	public function cancelPrestation(int $id, Request $request): JsonResponse
	{
		$data = json_decode($request->getContent(), true);
		$userId = $data['user_id'] ?? null;
		$raison = $data['raison'] ?? 'Annulation sans raison spécifiée';

		if (!$userId) {
			return $this->json(['status' => 'error', 'message' => 'ID utilisateur manquant'], Response::HTTP_UNAUTHORIZED);
		}

		$user = $this->entityManager->getRepository(COMPTE::class)->find($userId);
		if (!$user) {
			return $this->json([
				'status' => 'error',
				'message' => 'Utilisateur non trouvé'
			], Response::HTTP_NOT_FOUND);
		}

		$annonce = $this->annoncesRepository->find($id);
		if (!$annonce) {
			return $this->json([
				'status' => 'error',
				'message' => 'Annonce non trouvée'
			], Response::HTTP_NOT_FOUND);
		}

		// Vérifier que c'est bien l'auteur de l'annonce
		if ($annonce->getAuteur()->getId() !== $userId) {
			return $this->json([
				'status' => 'error',
				'message' => 'Seul l\'auteur de l\'annonce peut annuler la prestation'
			], Response::HTTP_FORBIDDEN);
		}

		// Vérifier que l'annonce est en statut "acceptee"
		if ($annonce->getStatut() !== \App\Enum\StatutAnnonce::ACCEPTEE) {
			return $this->json([
				'status' => 'error',
				'message' => 'Seules les prestations acceptées peuvent être annulées'
			], Response::HTTP_BAD_REQUEST);
		}

		try {
			// Récupérer l'annonce prestataire associée
			$annoncePrestataire = $this->getAnnoncePrestataireByAnnonce($annonce);
			if (!$annoncePrestataire) {
				return $this->json([
					'status' => 'error',
					'message' => 'Aucune prestation associée à cette annonce'
				], Response::HTTP_BAD_REQUEST);
			}

			// Récupérer la prestation acceptée
			$prestation = $annoncePrestataire->getPrestation();
			if (!$prestation) {
				return $this->json([
					'status' => 'error',
					'message' => 'Aucune prestation acceptée trouvée'
				], Response::HTTP_BAD_REQUEST);
			}

			// Changer le statut de l'annonce à ARCHIVEE (annulée)
			$annonce->setStatut(\App\Enum\StatutAnnonce::ARCHIVEE);

			// Créer une entrée dans STATUTANNONCEPRESTATION pour documenter l'annulation
			$statutAnnulation = new STATUTANNONCEPRESTATION();
			$statutAnnulation->setIdAnnoncePrestation($annoncePrestataire);
			$statutAnnulation->setIdPrestataire($prestation->getIdPrestataire());
			$statutAnnulation->setStatut('annulé');
			$statutAnnulation->setDescription('ANNULATION: ' . $raison);
			$statutAnnulation->setTimestamp(new \DateTimeImmutable());
			$statutAnnulation->setDateHeureProposed($prestation->getDateHeureRdv());
			$statutAnnulation->setPrix(0.0); // Prix à 0 pour l'annulation

			$this->entityManager->persist($statutAnnulation);
			$this->entityManager->persist($annonce);
			$this->entityManager->flush();

			// Logger l'annulation
			$this->apiLogger->logUpdate(
				'ANNONCES',
				$annonce->getId(),
				$user,
				// Old data
				[
					'statut' => 'ACCEPTEE',
					'prestation_active' => true
				],
				// New data
				[
					'statut' => 'ARCHIVEE',
					'prestation_active' => false,
					'action' => 'ANNULATION_PRESTATION',
					'prestation_id' => $prestation->getId(),
					'prestataire_id' => $prestation->getIdPrestataire()->getId(),
					'raison' => $raison,
					'statut_annulation_id' => $statutAnnulation->getId()
				]
			);

			return $this->json([
				'status' => 'success',
				'message' => 'Prestation annulée avec succès',
				'data' => [
					'annonce_id' => $annonce->getId(),
					'ancien_statut' => 'ACCEPTEE',
					'nouveau_statut' => 'ARCHIVEE',
					'statut_annulation_id' => $statutAnnulation->getId(),
					'timestamp_annulation' => $statutAnnulation->getTimestamp()->format('Y-m-d H:i:s')
				]
			], Response::HTTP_OK);
		} catch (\Exception $e) {
			return $this->json([
				'status' => 'error',
				'message' => 'Erreur lors de l\'annulation de la prestation : ' . $e->getMessage(),
				'debug' => [
					'trace' => $e->getTraceAsString()
				]
			], Response::HTTP_INTERNAL_SERVER_ERROR);
		}
	}

	// ================================
	// 🆕 SYSTÈME DE PROPOSITIONS LIVRAISONS
	// ================================

	/**
	 * 🚀 NOUVELLE API : Livreur fait une proposition sur une annonce de livraison
	 */
	#[Route('/livraisons/{id}/propose', name: 'api_annonces_livraisons_propose', methods: ['POST'])]
	public function proposeLivraison(int $id, Request $request): JsonResponse
	{
		$data = json_decode($request->getContent(), true);

		// Récupérer l'ID utilisateur depuis les données de la requête
		$userId = $data['user_id'] ?? null;

		if (!$userId) {
			return $this->json(['status' => 'error', 'message' => 'ID utilisateur manquant'], Response::HTTP_UNAUTHORIZED);
		}

		$user = $this->entityManager->getRepository(COMPTE::class)->find($userId);

		if (!$user || !$user->getLivreur()) {
			return $this->json([
				'status' => 'error',
				'message' => 'Accès autorisé aux livreurs uniquement'
			], Response::HTTP_FORBIDDEN);
		}

		$annonceLivraison = $this->annoncesLivraisonsRepository->find($id);

		if (!$annonceLivraison) {
			return $this->json([
				'status' => 'error',
				'message' => 'Annonce de livraison non trouvée'
			], Response::HTTP_NOT_FOUND);
		}

		$annonce = $annonceLivraison->getAnnonceParent();

		// Vérifier que l'utilisateur ne propose pas sur sa propre annonce
		if ($annonce->getAuteur()->getId() === $userId) {
			return $this->json([
				'status' => 'error',
				'message' => 'Vous ne pouvez pas proposer sur votre propre annonce'
			], Response::HTTP_FORBIDDEN);
		}

		// Vérifier qu'une livraison n'a pas déjà été acceptée
		if ($annonceLivraison->getLivraison()) {
			return $this->json([
				'status' => 'error',
				'message' => 'Cette annonce a déjà une livraison acceptée'
			], Response::HTTP_CONFLICT);
		}

		try {
			// 🔍 DEBUG : Logger les données reçues
			error_log("🔍 [API LIVRAISON PROPOSE] Données reçues: " . json_encode($data, JSON_PRETTY_PRINT));
			error_log("🔍 [API LIVRAISON PROPOSE] User ID: " . $userId);
			error_log("🔍 [API LIVRAISON PROPOSE] Annonce ID: " . $id);

			// 🎯 VALIDATION DES PRIX POUR LES DÉTOURS
			$lieuOriginal = $annonceLivraison->getLieuArrivee();
			$lieuPropose = null;
			$proposeLieuDifferent = false;

			error_log("🔍 [VALIDATION DÉTOUR] Lieu original ID: " . $lieuOriginal->getId());
			error_log("🔍 [VALIDATION DÉTOUR] Lieu proposé ID: " . ($data['lieu_arrivee_proposed_id'] ?? 'null'));

			if (isset($data['lieu_arrivee_proposed_id']) && $data['lieu_arrivee_proposed_id']) {
				$lieuPropose = $this->entityManager->getRepository(LIEUXCONNU::class)->find($data['lieu_arrivee_proposed_id']);
				if ($lieuPropose && $lieuPropose->getId() !== $lieuOriginal->getId()) {
					$proposeLieuDifferent = true;
					error_log("🚨 [DÉTOUR DÉTECTÉ] Lieu différent proposé: " . $lieuPropose->getId() . " vs " . $lieuOriginal->getId());
				}
			}

			// Si le lieu est différent, obliger un prix proposé inférieur
			if ($proposeLieuDifferent) {
				error_log("🚨 [VALIDATION DÉTOUR] Validation prix pour détour...");
				
				$prixPropose = $data['prix_propose'] ?? null;
				error_log("🔍 [PRIX VALIDATION] Prix proposé reçu: " . ($prixPropose ?? 'null') . " (type: " . gettype($prixPropose) . ")");
				
				if (!$prixPropose || !is_numeric($prixPropose)) {
					error_log("❌ [ERREUR VALIDATION] Prix manquant ou non numérique pour détour");
					return $this->json([
						'status' => 'error',
						'message' => 'Un prix proposé est obligatoire quand vous modifiez le lieu de destination'
					], Response::HTTP_BAD_REQUEST);
				}

				$prixOriginal = $annonce->getPrix();
				$prixProposeParsed = (float) $prixPropose;
				
				error_log("🔍 [PRIX VALIDATION] Prix original: " . $prixOriginal . "€");
				error_log("🔍 [PRIX VALIDATION] Prix proposé (float): " . $prixProposeParsed . "€");
				error_log("🔍 [PRIX VALIDATION] Condition: " . $prixProposeParsed . " >= " . $prixOriginal . " ? " . ($prixProposeParsed >= $prixOriginal ? 'OUI' : 'NON'));
				
				if ($prixProposeParsed >= $prixOriginal) {
					error_log("❌ [ERREUR VALIDATION] Prix trop élevé pour détour: " . $prixProposeParsed . " >= " . $prixOriginal);
					return $this->json([
						'status' => 'error',
						'message' => "Le prix proposé ({$prixPropose}€) doit être inférieur au prix original ({$prixOriginal}€) lors d'un détour"
					], Response::HTTP_BAD_REQUEST);
				}
				
				error_log("✅ [VALIDATION OK] Prix valide pour détour: " . $prixProposeParsed . " < " . $prixOriginal);
			} else {
				error_log("✅ [VALIDATION] Pas de détour, prix optionnel");
			}

			// Créer le statut de proposition
			$statutProposition = new \App\Entity\STATUTANNONCELIVRAISON();
			$statutProposition->setIdAnnonceLivraison($annonceLivraison);
			$statutProposition->setIdLivreur($user->getLivreur());
			$statutProposition->setDescription($data['message'] ?? 'Proposition de livraison');
			$statutProposition->setTimestamp(new \DateTimeImmutable());
			$statutProposition->setStatut('EN_ATTENTE');

			// 🆕 Traiter les nouveaux champs selon l'entité STATUTANNONCELIVRAISON
			if (isset($data['date_heure_proposed'])) {
				$statutProposition->setDateHeureProposed(new \DateTime($data['date_heure_proposed']));
			}

			if (isset($data['date_heure_fin_proposed'])) {
				$statutProposition->setDateTimeArriveeProposed(new \DateTime($data['date_heure_fin_proposed']));
			}

			// 🆕 Traiter le lieu de destination proposé pour les livraisons
			if ($lieuPropose) {
				$statutProposition->setIdLieuArriveeProposed($lieuPropose);
			}

			// 🆕 Traiter le prix proposé
			if (isset($data['prix_propose']) && is_numeric($data['prix_propose'])) {
				$statutProposition->setPrix((float) $data['prix_propose']);
			}

			$this->entityManager->persist($statutProposition);
			$this->entityManager->flush();

			return $this->json([
				'status' => 'success',
				'message' => 'Proposition envoyée avec succès',
				'data' => [
					'proposition_id' => $statutProposition->getId(),
					'message' => $statutProposition->getDescription(),
					'date_proposition' => $statutProposition->getTimestamp()->format('Y-m-d H:i:s'),
					'statut' => $statutProposition->getStatut(),
					'date_heure_proposed' => $statutProposition->getDateHeureProposed()?->format('Y-m-d H:i:s'),
					'date_heure_fin_proposed' => $statutProposition->getDateTimeArriveeProposed()?->format('Y-m-d H:i:s'),
					'lieu_arrivee_proposed' => $statutProposition->getIdLieuArriveeProposed() ? [
						'id' => $statutProposition->getIdLieuArriveeProposed()->getId(),
						'ville' => $statutProposition->getIdLieuArriveeProposed()->getVille(),
						'code_postal' => $statutProposition->getIdLieuArriveeProposed()->getCodePostal(),
						'nom_rue' => $statutProposition->getIdLieuArriveeProposed()->getNomRue(),
						'num_rue' => $statutProposition->getIdLieuArriveeProposed()->getNumRue()
					] : null
				]
			], Response::HTTP_CREATED);
		} catch (\Exception $e) {
			return $this->json([
				'status' => 'error',
				'message' => 'Erreur lors de la création de la proposition : ' . $e->getMessage()
			], Response::HTTP_INTERNAL_SERVER_ERROR);
		}
	}

	/**
	 * 🚀 NOUVELLE API : Récupérer les propositions pour une annonce de livraison
	 */
	#[Route('/livraisons/{id}/propositions', name: 'api_annonces_livraisons_propositions', methods: ['GET'])]
	public function getPropositionsLivraison(int $id, Request $request): JsonResponse
	{
		$annonceLivraison = $this->annoncesLivraisonsRepository->find($id);

		if (!$annonceLivraison) {
			return $this->json([
				'status' => 'error',
				'message' => 'Annonce de livraison non trouvée'
			], Response::HTTP_NOT_FOUND);
		}

		$annonce = $annonceLivraison->getAnnonceParent();

		// Récupérer l'utilisateur pour les vérifications de permissions
		$userId = $request->query->get('user_id');
		$user = null;
		$estAuteur = false;
		$estLivreur = false;

		if ($userId) {
			$user = $this->entityManager->getRepository(COMPTE::class)->find($userId);
			if ($user) {
				$estAuteur = $annonce->getAuteur()->getId() === $user->getId();
				$estLivreur = $user->getLivreur() !== null;
			}
		}

		try {
			$qb = $this->statutAnnonceLivraisonRepository->createQueryBuilder('sal')
				->join('sal.id_livreur', 'l')
				->join('l.compte', 'c')
				->where('sal.id_annonce_livraison = :annonceLivraison')
				->setParameter('annonceLivraison', $annonceLivraison->getId())
				->orderBy('sal.timestamp', 'DESC');

			// Si c'est un livreur (pas l'auteur), il ne voit que ses propositions + les acceptées
			if (!$estAuteur && $estLivreur) {
				$qb->andWhere('(sal.id_livreur = :livreurId OR sal.statut = :statutAccepte)')
					->setParameter('livreurId', $user->getLivreur()->getId())
					->setParameter('statutAccepte', 'ACCEPTE');
			}

			$propositions = $qb->getQuery()->getResult();

			// Grouper les propositions par livreur pour créer un historique
			$propositionsGroupees = [];
			$propositionsData = [];

			foreach ($propositions as $proposition) {
				$livreur = $proposition->getIdLivreur();
				$livreurCompte = $livreur->getCompte();
				$livreurId = $livreur->getId();

				$propositionData = [
					'id' => $proposition->getId(),
					'statut' => $proposition->getStatut(),
					'description' => $proposition->getDescription(),
					'date_heure_proposed' => $proposition->getDateHeureProposed()?->format('Y-m-d H:i:s'),
					'date_time_arrivee_proposed' => $proposition->getDateTimeArriveeProposed()?->format('Y-m-d H:i:s'),
					'prix_propose' => $proposition->getPrix(),
					'timestamp' => $proposition->getTimestamp()->format('Y-m-d H:i:s'),
					'livreur' => [
						'id' => $livreur->getId(),
						'compte_id' => $livreurCompte->getId(),
						'nom' => $livreurCompte->getNom(),
						'prenom' => $livreurCompte->getPrenom(),
						'email' => $livreurCompte->getEmail()
					],
					'lieu_arrivee_proposed' => $proposition->getIdLieuArriveeProposed() ? [
						'id' => $proposition->getIdLieuArriveeProposed()->getId(),
						'ville' => $proposition->getIdLieuArriveeProposed()->getVille(),
						'nom_rue' => $proposition->getIdLieuArriveeProposed()->getNomRue(),
						'num_rue' => $proposition->getIdLieuArriveeProposed()->getNumRue(),
						'code_postal' => $proposition->getIdLieuArriveeProposed()->getCodePostal()
					] : null,
					'est_ma_proposition' => $estLivreur && $livreur->getId() === $user->getLivreur()->getId(),
					'peut_repondre' => $estAuteur && $proposition->getStatut() === 'EN_ATTENTE',
					'est_refus_avec_message' => $proposition->getStatut() === 'REFUSE' && str_starts_with($proposition->getDescription(), 'REFUS:'),
					'message_refus' => $proposition->getStatut() === 'REFUSE' && str_starts_with($proposition->getDescription(), 'REFUS:') ?
						substr($proposition->getDescription(), 7) : null
				];

				// Grouper par livreur pour l'historique
				if (!isset($propositionsGroupees[$livreurId])) {
					$propositionsGroupees[$livreurId] = [
						'livreur' => $propositionData['livreur'],
						'historique' => []
					];
				}

				$propositionsGroupees[$livreurId]['historique'][] = $propositionData;
				$propositionsData[] = $propositionData;
			}

			return $this->json([
				'status' => 'success',
				'data' => $propositionsData,
				'propositions_groupees' => array_values($propositionsGroupees),
				'total' => count($propositionsData),
				'permissions' => [
					'est_auteur' => $estAuteur,
					'est_livreur' => $estLivreur,
					'peut_voir_toutes' => $estAuteur
				]
			], Response::HTTP_OK);
		} catch (\Exception $e) {
			return $this->json([
				'status' => 'error',
				'message' => 'Erreur lors de la récupération des propositions : ' . $e->getMessage()
			], Response::HTTP_INTERNAL_SERVER_ERROR);
		}
	}

	// ================================
	// 🆕 SYSTÈME DE PROPOSITIONS TRAJETS
	// ================================

	/**
	 * 🚀 NOUVELLE API : Conducteur fait une proposition sur une annonce de trajet
	 */
	#[Route('/trajets/{id}/propose', name: 'api_annonces_trajets_propose', methods: ['POST'])]
	public function proposeTrajet(int $id, Request $request): JsonResponse
	{
		$data = json_decode($request->getContent(), true);

		// Récupérer l'ID utilisateur depuis les données de la requête
		$userId = $data['user_id'] ?? null;

		if (!$userId) {
			return $this->json(['status' => 'error', 'message' => 'ID utilisateur manquant'], Response::HTTP_UNAUTHORIZED);
		}

		$user = $this->entityManager->getRepository(COMPTE::class)->find($userId);

		if (!$user || !$user->getLivreur()) { // Les livreurs font aussi les trajets
			return $this->json([
				'status' => 'error',
				'message' => 'Accès autorisé aux conducteurs/livreurs uniquement'
			], Response::HTTP_FORBIDDEN);
		}

		$annonceTrajet = $this->annoncesTrajetsRepository->find($id);

		if (!$annonceTrajet) {
			return $this->json([
				'status' => 'error',
				'message' => 'Annonce de trajet non trouvée'
			], Response::HTTP_NOT_FOUND);
		}

		$annonce = $annonceTrajet->getAnnonceParent();

		// Vérifier que l'utilisateur ne propose pas sur sa propre annonce
		if ($annonce->getAuteur()->getId() === $userId) {
			return $this->json([
				'status' => 'error',
				'message' => 'Vous ne pouvez pas proposer sur votre propre annonce'
			], Response::HTTP_FORBIDDEN);
		}

		// Vérifier qu'un trajet n'a pas déjà été accepté
		if ($annonceTrajet->getTrajet()) {
			return $this->json([
				'status' => 'error',
				'message' => 'Cette annonce a déjà un trajet accepté'
			], Response::HTTP_CONFLICT);
		}

		try {
			// Créer le statut de proposition
			$statutProposition = new \App\Entity\STATUTANNONCETRAJET();
			$statutProposition->setIdAnnonceTrajet($annonceTrajet);
			$statutProposition->setIdLivreur($user->getLivreur()); // Le livreur fait aussi les trajets
			$statutProposition->setDescription($data['message'] ?? 'Proposition de trajet');
			$statutProposition->setTimestamp(new \DateTimeImmutable());
			$statutProposition->setStatut('EN_ATTENTE');

			// 🆕 Traiter les nouveaux champs selon l'entité STATUTANNONCETRAJET
			if (isset($data['date_heure_proposed'])) {
				$statutProposition->setDateHeureProposed(new \DateTime($data['date_heure_proposed']));
			}

			if (isset($data['date_heure_fin_proposed'])) {
				$statutProposition->setDateHeureArriveeProposed(new \DateTime($data['date_heure_fin_proposed']));
			}

			// 🆕 Traiter le prix proposé pour les trajets
			if (isset($data['prix_propose']) && is_numeric($data['prix_propose'])) {
				$statutProposition->setPrix((float) $data['prix_propose']);
			}

			$this->entityManager->persist($statutProposition);
			$this->entityManager->flush();

			return $this->json([
				'status' => 'success',
				'message' => 'Proposition envoyée avec succès',
				'data' => [
					'proposition_id' => $statutProposition->getId(),
					'message' => $statutProposition->getDescription(),
					'date_proposition' => $statutProposition->getTimestamp()->format('Y-m-d H:i:s'),
					'statut' => $statutProposition->getStatut(),
					'date_heure_proposed' => $statutProposition->getDateHeureProposed()?->format('Y-m-d H:i:s'),
					'date_heure_fin_proposed' => $statutProposition->getDateHeureArriveeProposed()?->format('Y-m-d H:i:s'),
					'prix_propose' => $statutProposition->getPrix()
				]
			], Response::HTTP_CREATED);
		} catch (\Exception $e) {
			return $this->json([
				'status' => 'error',
				'message' => 'Erreur lors de la création de la proposition : ' . $e->getMessage()
			], Response::HTTP_INTERNAL_SERVER_ERROR);
		}
	}

	/**
	 * 🚀 NOUVELLE API : Récupérer les propositions pour une annonce de trajet
	 */
	#[Route('/trajets/{id}/propositions', name: 'api_annonces_trajets_propositions', methods: ['GET'])]
	public function getPropositionsTrajet(int $id, Request $request): JsonResponse
	{
		$annonceTrajet = $this->annoncesTrajetsRepository->find($id);

		if (!$annonceTrajet) {
			return $this->json([
				'status' => 'error',
				'message' => 'Annonce de trajet non trouvée'
			], Response::HTTP_NOT_FOUND);
		}

		$annonce = $annonceTrajet->getAnnonceParent();

		// Récupérer l'utilisateur pour les vérifications de permissions
		$userId = $request->query->get('user_id');
		$user = null;
		$estAuteur = false;
		$estConducteur = false;

		if ($userId) {
			$user = $this->entityManager->getRepository(COMPTE::class)->find($userId);
			if ($user) {
				$estAuteur = $annonce->getAuteur()->getId() === $user->getId();
				$estConducteur = $user->getLivreur() !== null; // Les livreurs font aussi les trajets
			}
		}

		try {
			$qb = $this->statutAnnonceTrajetRepository->createQueryBuilder('sat')
				->join('sat.id_livreur', 'l')
				->join('l.compte', 'c')
				->where('sat.id_annonce_trajet = :annonceTrajet')
				->setParameter('annonceTrajet', $annonceTrajet->getId())
				->orderBy('sat.timestamp', 'DESC');

			// Si c'est un conducteur (pas l'auteur), il ne voit que ses propositions + les acceptées
			if (!$estAuteur && $estConducteur) {
				$qb->andWhere('(sat.id_livreur = :conducteurId OR sat.statut = :statutAccepte)')
					->setParameter('conducteurId', $user->getLivreur()->getId())
					->setParameter('statutAccepte', 'ACCEPTE');
			}

			$propositions = $qb->getQuery()->getResult();

			// Grouper les propositions par conducteur pour créer un historique
			$propositionsGroupees = [];
			$propositionsData = [];

			foreach ($propositions as $proposition) {
				$conducteur = $proposition->getIdLivreur();
				$conducteurCompte = $conducteur->getCompte();
				$conducteurId = $conducteur->getId();

				$propositionData = [
					'id' => $proposition->getId(),
					'statut' => $proposition->getStatut(),
					'description' => $proposition->getDescription(),
					'date_heure_proposed' => $proposition->getDateHeureProposed()?->format('Y-m-d H:i:s'),
					'date_heure_arrivee_proposed' => $proposition->getDateHeureArriveeProposed()?->format('Y-m-d H:i:s'),
					'prix_propose' => $proposition->getPrix(),
					'timestamp' => $proposition->getTimestamp()->format('Y-m-d H:i:s'),
					'conducteur' => [
						'id' => $conducteur->getId(),
						'compte_id' => $conducteurCompte->getId(),
						'nom' => $conducteurCompte->getNom(),
						'prenom' => $conducteurCompte->getPrenom(),
						'email' => $conducteurCompte->getEmail()
					],
					'est_ma_proposition' => $estConducteur && $conducteur->getId() === $user->getLivreur()->getId(),
					'peut_repondre' => $estAuteur && $proposition->getStatut() === 'EN_ATTENTE',
					'est_refus_avec_message' => $proposition->getStatut() === 'REFUSE' && str_starts_with($proposition->getDescription(), 'REFUS:'),
					'message_refus' => $proposition->getStatut() === 'REFUSE' && str_starts_with($proposition->getDescription(), 'REFUS:') ?
						substr($proposition->getDescription(), 7) : null
				];

				// Grouper par conducteur pour l'historique
				if (!isset($propositionsGroupees[$conducteurId])) {
					$propositionsGroupees[$conducteurId] = [
						'conducteur' => $propositionData['conducteur'],
						'historique' => []
					];
				}

				$propositionsGroupees[$conducteurId]['historique'][] = $propositionData;
				$propositionsData[] = $propositionData;
			}

			return $this->json([
				'status' => 'success',
				'data' => $propositionsData,
				'propositions_groupees' => array_values($propositionsGroupees),
				'total' => count($propositionsData),
				'permissions' => [
					'est_auteur' => $estAuteur,
					'est_conducteur' => $estConducteur,
					'peut_voir_toutes' => $estAuteur
				]
			], Response::HTTP_OK);
		} catch (\Exception $e) {
			return $this->json([
				'status' => 'error',
				'message' => 'Erreur lors de la récupération des propositions : ' . $e->getMessage()
			], Response::HTTP_INTERNAL_SERVER_ERROR);
		}
	}

	// ================================
	// 🆕 SYSTÈME D'ACCEPTATION DES PROPOSITIONS LIVRAISONS
	// ================================

	/**
	 * 🚀 NOUVELLE API : Particulier accepte ou refuse une proposition de livraison
	 */
	#[Route('/livraisons/propositions/{propositionId}/respond', name: 'api_annonces_livraisons_propositions_respond', methods: ['POST'])]
	public function respondToLivraisonProposition(int $propositionId, Request $request): JsonResponse
	{
		// 🆕 Récupérer l'ID utilisateur depuis les paramètres de requête ou depuis les données
		$userId = $request->query->get('user_id');

		$data = json_decode($request->getContent(), true);

		// Fallback sur les données du body si pas dans l'URL
		if (!$userId) {
			$userId = $data['user_id'] ?? null;
		}

		if (!$userId) {
			return $this->json(['status' => 'error', 'message' => 'ID utilisateur manquant'], Response::HTTP_UNAUTHORIZED);
		}

		$user = $this->entityManager->getRepository(COMPTE::class)->find($userId);

		if (!$user) {
			return $this->json([
				'status' => 'error',
				'message' => 'Utilisateur non trouvé'
			], Response::HTTP_NOT_FOUND);
		}

		$proposition = $this->statutAnnonceLivraisonRepository->find($propositionId);

		if (!$proposition) {
			return $this->json([
				'status' => 'error',
				'message' => 'Proposition non trouvée'
			], Response::HTTP_NOT_FOUND);
		}

		$annonceLivraison = $proposition->getIdAnnonceLivraison();
		$annonce = $annonceLivraison->getAnnonceParent();

		// 🔍 DEBUG: Logger les informations d'autorisation
		error_log("🔍 [LIVRAISON RESPOND] === AUTORISATION DEBUG ===");
		error_log("🔍 [LIVRAISON RESPOND] User ID reçu: " . $userId . " (type: " . gettype($userId) . ")");
		error_log("🔍 [LIVRAISON RESPOND] Auteur ID: " . $annonce->getAuteur()->getId() . " (type: " . gettype($annonce->getAuteur()->getId()) . ")");
		error_log("🔍 [LIVRAISON RESPOND] Comparaison stricte: " . ($annonce->getAuteur()->getId() !== $userId ? 'FAUX' : 'VRAI'));
		error_log("🔍 [LIVRAISON RESPOND] Comparaison non stricte: " . ($annonce->getAuteur()->getId() != $userId ? 'FAUX' : 'VRAI'));

		// Vérifier que c'est bien l'auteur de l'annonce (conversion en entier pour être sûr)
		if ((int)$annonce->getAuteur()->getId() !== (int)$userId) {
			error_log("🔍 [LIVRAISON RESPOND] ❌ AUTORISATION REFUSÉE");
			return $this->json([
				'status' => 'error',
				'message' => 'Seul l\'auteur de l\'annonce peut répondre aux propositions'
			], Response::HTTP_FORBIDDEN);
		}

		error_log("🔍 [LIVRAISON RESPOND] ✅ AUTORISATION ACCORDÉE");

		// Vérifier que la proposition est en statut "EN_ATTENTE"
		if ($proposition->getStatut() !== 'EN_ATTENTE') {
			return $this->json([
				'status' => 'error',
				'message' => 'Cette proposition a déjà reçu une réponse'
			], Response::HTTP_CONFLICT);
		}

		// Vérifier que l'annonce n'a pas déjà une livraison acceptée
		if ($annonceLivraison->getLivraison()) {
			return $this->json([
				'status' => 'error',
				'message' => 'Cette annonce a déjà une livraison acceptée'
			], Response::HTTP_CONFLICT);
		}

		$reponse = $data['reponse'] ?? null; // 'accepter' ou 'refuser'
		$messageRefus = $data['message_refus'] ?? null;

		if (!in_array($reponse, ['accepter', 'refuser'])) {
			return $this->json([
				'status' => 'error',
				'message' => 'La réponse doit être "accepter" ou "refuser"'
			], Response::HTTP_BAD_REQUEST);
		}

		try {
			$nouveauStatut = $reponse === 'accepter' ? 'ACCEPTE' : 'REFUSE';

			// Initialiser les variables
			$propositionsRefuseesAuto = [];
			$livraison = null;
			$evenement = null;
			$nouvelleAnnonce = null;

			// Créer une nouvelle ligne dans STATUTANNONCELIVRAISON avec la réponse
			$reponseProposition = new \App\Entity\STATUTANNONCELIVRAISON();
			$reponseProposition->setIdAnnonceLivraison($proposition->getIdAnnonceLivraison());
			$reponseProposition->setIdLivreur($proposition->getIdLivreur());
			$reponseProposition->setStatut($nouveauStatut);

			if ($reponse === 'refuser' && $messageRefus) {
				$reponseProposition->setDescription("REFUS: " . $messageRefus);
			} else {
				$reponseProposition->setDescription($proposition->getDescription());
			}

			$reponseProposition->setTimestamp(new \DateTimeImmutable());
			$reponseProposition->setDateHeureProposed($proposition->getDateHeureProposed());
			$reponseProposition->setDateTimeArriveeProposed($proposition->getDateTimeArriveeProposed());
			$reponseProposition->setIdLieuArriveeProposed($proposition->getIdLieuArriveeProposed());
			$reponseProposition->setPrix($proposition->getPrix());

			$this->entityManager->persist($reponseProposition);

			// Si accepté, créer la LIVRAISONS et gérer la logique des nouvelles annonces
			if ($reponse === 'accepter') {
				// Créer la livraison
				$livraison = new \App\Entity\LIVRAISONS();
				$livraison->setAnnonceLivraison($annonceLivraison);
				$livraison->setLivreur($proposition->getIdLivreur());
				$livraison->setHeureDepartReel($proposition->getDateHeureProposed() ?: new \DateTime());

				// Calculer la durée si on a une fin
				if ($proposition->getDateTimeArriveeProposed()) {
					$debut = $proposition->getDateHeureProposed() ?: new \DateTime();
					$fin = $proposition->getDateTimeArriveeProposed();
					$duree = $debut->diff($fin);
					$dureeDateTime = new \DateTime('00:00:00');
					$dureeDateTime->add($duree);
					$livraison->setDureePrevu($dureeDateTime);
					$livraison->setDureeTotale($dureeDateTime);
				} else {
					// Durée par défaut de 1 heure
					$livraison->setDureePrevu(new \DateTime('01:00:00'));
					$livraison->setDureeTotale(new \DateTime('01:00:00'));
				}

				// 🎯 LOGIQUE PRINCIPALE : Vérifier si le lieu de destination proposé diffère de l'original
				$lieuOriginal = $annonceLivraison->getLieuArrivee();
				$lieuPropose = $proposition->getIdLieuArriveeProposed();

				if ($lieuPropose && $lieuPropose->getId() !== $lieuOriginal->getId()) {
					// 🎯 CALCUL DU PRIX POUR LA NOUVELLE ANNONCE
					$prixOriginal = $annonce->getPrix();
					$prixPropose = $proposition->getPrix();
					$prixNouvelleAnnonce = $prixOriginal;

					// Si un prix a été proposé, calculer la différence pour la nouvelle annonce
					if ($prixPropose !== null && $prixPropose > 0) {
						$prixNouvelleAnnonce = $prixOriginal - $prixPropose;

						// S'assurer que le prix de la nouvelle annonce est positif
						if ($prixNouvelleAnnonce <= 0) {
							return $this->json([
								'status' => 'error',
								'message' => 'Erreur de calcul : le prix proposé est trop élevé par rapport au prix original. Une nouvelle annonce ne peut être créée avec un prix de ' . $prixNouvelleAnnonce . '€.'
							], Response::HTTP_BAD_REQUEST);
						}
					}

					// 🆕 CRÉER UNE NOUVELLE ANNONCE : Point C → Point B
					$nouvelleAnnonce = new \App\Entity\ANNONCES();
					$nouvelleAnnonce->setTitre("Livraison complémentaire - " . $annonce->getTitre());
					$nouvelleAnnonce->setDescription($annonce->getDescription() . " [Livraison complémentaire automatique]");
					$nouvelleAnnonce->setPrix($prixNouvelleAnnonce); // 🎯 Prix calculé = Prix original - Prix proposé
					$nouvelleAnnonce->setTimestampUpload(new \DateTimeImmutable());
					$nouvelleAnnonce->setDateHeureDebutIntervalle($annonce->getDateHeureDebutIntervalle());
					$nouvelleAnnonce->setDateHeureFinIntervalle($annonce->getDateHeureFinIntervalle());
					$nouvelleAnnonce->setStatut(StatutAnnonce::ACTIVE);
					$nouvelleAnnonce->setAuteur($annonce->getAuteur());

					// 🔄 Point de départ = lieu proposé (Point C), Point d'arrivée = lieu original (Point B)
					$nouvelleAnnonce->setLieuDepartConnu($lieuPropose);

					$this->entityManager->persist($nouvelleAnnonce);

					// Créer l'annonce livraison associée
					$nouvelleAnnonceLivraison = new \App\Entity\ANNONCESLIVRAISONS();
					$nouvelleAnnonceLivraison->setAnnonceParent($nouvelleAnnonce);
					$nouvelleAnnonceLivraison->setLieuArrivee($lieuOriginal); // Destination originale
					$nouvelleAnnonceLivraison->setColis($annonceLivraison->getColis());

					$this->entityManager->persist($nouvelleAnnonceLivraison);
				}

				// Changer le statut de l'annonce originale à ACCEPTEE
				$annonce->setStatut(\App\Enum\StatutAnnonce::ACCEPTEE);

				// Refuser automatiquement toutes les autres propositions en cours
				$autresPropositions = $this->statutAnnonceLivraisonRepository->findBy([
					'id_annonce_livraison' => $annonceLivraison,
					'statut' => 'EN_ATTENTE'
				]);

				foreach ($autresPropositions as $autreProposition) {
					if ($autreProposition->getId() !== $proposition->getId()) {
						$refusAuto = new \App\Entity\STATUTANNONCELIVRAISON();
						$refusAuto->setIdAnnonceLivraison($autreProposition->getIdAnnonceLivraison());
						$refusAuto->setIdLivreur($autreProposition->getIdLivreur());
						$refusAuto->setStatut('REFUSE');
						$refusAuto->setDescription("REFUS AUTOMATIQUE: Une autre proposition a été acceptée pour cette annonce.");
						$refusAuto->setTimestamp(new \DateTimeImmutable());
						$refusAuto->setDateHeureProposed($autreProposition->getDateHeureProposed());
						$refusAuto->setDateTimeArriveeProposed($autreProposition->getDateTimeArriveeProposed());
						$refusAuto->setIdLieuArriveeProposed($autreProposition->getIdLieuArriveeProposed());
						$refusAuto->setPrix($autreProposition->getPrix());

						$this->entityManager->persist($refusAuto);
						$propositionsRefuseesAuto[] = $refusAuto;
					}
				}

				// Créer l'événement automatiquement
				$evenement = $this->createEvenementFromLivraison($livraison);

				$this->entityManager->persist($livraison);
				$this->entityManager->persist($annonce);
			}

			$this->entityManager->persist($reponseProposition);
			$this->entityManager->flush();

			// Logger les actions
			if ($reponse === 'accepter') {
				$this->apiLogger->logCreate('LIVRAISONS', $livraison->getId(), $user, [
					'annonce_id' => $annonce->getId(),
					'annonce_livraison_id' => $annonceLivraison->getId(),
					'proposition_id' => $proposition->getId(),
					'livreur_id' => $proposition->getIdLivreur()->getId(),
					'statut_annonce' => 'ACCEPTEE',
					'evenement_id' => $evenement->getId(),
					'propositions_refusees_auto' => count($propositionsRefuseesAuto),
					'nouvelle_annonce_creee' => $nouvelleAnnonce ? $nouvelleAnnonce->getId() : null
				]);

				if ($nouvelleAnnonce) {
					$this->apiLogger->logCreate('ANNONCES', $nouvelleAnnonce->getId(), $user, [
						'type' => 'livraison_complementaire',
						'annonce_originale_id' => $annonce->getId(),
						'prix_original' => $annonce->getPrix(),
						'prix_propose' => $proposition->getPrix(),
						'prix_nouvelle_annonce' => $nouvelleAnnonce->getPrix(),
						'lieu_depart_id' => $nouvelleAnnonce->getLieuDepartConnu()->getId(),
						'lieu_arrivee_id' => $nouvelleAnnonceLivraison->getLieuArrivee()->getId(),
						'creation_automatique' => true
					]);
				}
			}

			$responseData = [
				'status' => 'success',
				'message' => $reponse === 'accepter' ? 'Proposition acceptée avec succès' : 'Proposition refusée',
				'data' => [
					'reponse_id' => $reponseProposition->getId(),
					'proposition_originale_id' => $proposition->getId(),
					'statut' => $nouveauStatut,
					'annonce_id' => $annonce->getId(),
					'livreur_id' => $proposition->getIdLivreur()->getId()
				]
			];

			if ($reponse === 'accepter') {
				$responseData['data']['livraison_id'] = $livraison->getId();
				$responseData['data']['evenement_id'] = $evenement->getId();
				$responseData['data']['propositions_refusees_automatiquement'] = count($propositionsRefuseesAuto);

				if ($nouvelleAnnonce) {
					$responseData['data']['nouvelle_annonce_creee'] = [
						'id' => $nouvelleAnnonce->getId(),
						'titre' => $nouvelleAnnonce->getTitre(),
						'prix_original' => $annonce->getPrix(),
						'prix_propose' => $proposition->getPrix(),
						'prix_nouvelle_annonce' => $nouvelleAnnonce->getPrix(),
						'lieu_depart' => $nouvelleAnnonce->getLieuDepartConnu()->getVille(),
						'lieu_arrivee' => $nouvelleAnnonceLivraison->getLieuArrivee()->getVille()
					];
					$prixPropose = $proposition->getPrix();
					$prixNouvelleAnnonce = $nouvelleAnnonce->getPrix();
					$responseData['message'] .= " - Une nouvelle annonce a été créée automatiquement pour {$prixNouvelleAnnonce}€ (complément de la livraison détournée).";
				}
			}

			return $this->json($responseData, Response::HTTP_CREATED);
		} catch (\Exception $e) {
			return $this->json([
				'status' => 'error',
				'message' => 'Erreur lors de la réponse à la proposition : ' . $e->getMessage(),
				'debug' => [
					'trace' => $e->getTraceAsString()
				]
			], Response::HTTP_INTERNAL_SERVER_ERROR);
		}
	}

	/**
	 * Helper method to create event from delivery
	 */
	private function createEvenementFromLivraison(\App\Entity\LIVRAISONS $livraison): \App\Entity\EVENEMENT
	{
		$evenement = new \App\Entity\EVENEMENT();
		$evenement->setTimestampDebut($livraison->getHeureDepartReel());
		$evenement->setDuree($livraison->getDureePrevu() ?: new \DateTime('01:00:00'));
		$evenement->setCompte($livraison->getLivreur()->getCompte());
		$evenement->setAnnonce($livraison->getAnnonceLivraison()->getAnnonceParent());
		$evenement->setTypeEvenement(TypeEvenement::LIVRAISON);

		$this->entityManager->persist($evenement);

		return $evenement;
	}

	// ================================
	// 🆕 SYSTÈME D'ACCEPTATION DES PROPOSITIONS TRAJETS
	// ================================

	/**
	 * 🚀 NOUVELLE API : Particulier accepte ou refuse une proposition de trajet
	 */
	#[Route('/trajets/propositions/{propositionId}/respond', name: 'api_annonces_trajets_propositions_respond', methods: ['POST'])]
	public function respondToTrajetProposition(int $propositionId, Request $request): JsonResponse
	{
		// 🆕 Récupérer l'ID utilisateur depuis les paramètres de requête ou depuis les données
		$userId = $request->query->get('user_id');

		$data = json_decode($request->getContent(), true);

		// Fallback sur les données du body si pas dans l'URL
		if (!$userId) {
			$userId = $data['user_id'] ?? null;
		}

		if (!$userId) {
			return $this->json(['status' => 'error', 'message' => 'ID utilisateur manquant'], Response::HTTP_UNAUTHORIZED);
		}

		$user = $this->entityManager->getRepository(COMPTE::class)->find($userId);

		if (!$user) {
			return $this->json([
				'status' => 'error',
				'message' => 'Utilisateur non trouvé'
			], Response::HTTP_NOT_FOUND);
		}

		$proposition = $this->statutAnnonceTrajetRepository->find($propositionId);

		if (!$proposition) {
			return $this->json([
				'status' => 'error',
				'message' => 'Proposition non trouvée'
			], Response::HTTP_NOT_FOUND);
		}

		$annonceTrajet = $proposition->getIdAnnonceTrajet();
		$annonce = $annonceTrajet->getAnnonceParent();

		// 🔍 DEBUG: Logger les informations d'autorisation
		error_log("🔍 [TRAJET RESPOND] === AUTORISATION DEBUG ===");
		error_log("🔍 [TRAJET RESPOND] User ID reçu: " . $userId . " (type: " . gettype($userId) . ")");
		error_log("🔍 [TRAJET RESPOND] Auteur ID: " . $annonce->getAuteur()->getId() . " (type: " . gettype($annonce->getAuteur()->getId()) . ")");
		error_log("🔍 [TRAJET RESPOND] Comparaison stricte: " . ($annonce->getAuteur()->getId() !== $userId ? 'FAUX' : 'VRAI'));
		error_log("🔍 [TRAJET RESPOND] Comparaison non stricte: " . ($annonce->getAuteur()->getId() != $userId ? 'FAUX' : 'VRAI'));

		// Vérifier que c'est bien l'auteur de l'annonce (conversion en entier pour être sûr)
		if ((int)$annonce->getAuteur()->getId() !== (int)$userId) {
			error_log("🔍 [TRAJET RESPOND] ❌ AUTORISATION REFUSÉE");
			return $this->json([
				'status' => 'error',
				'message' => 'Seul l\'auteur de l\'annonce peut répondre aux propositions'
			], Response::HTTP_FORBIDDEN);
		}

		error_log("🔍 [TRAJET RESPOND] ✅ AUTORISATION ACCORDÉE");

		// Vérifier que la proposition est en statut "EN_ATTENTE"
		if ($proposition->getStatut() !== 'EN_ATTENTE') {
			return $this->json([
				'status' => 'error',
				'message' => 'Cette proposition a déjà reçu une réponse'
			], Response::HTTP_CONFLICT);
		}

		// Vérifier que l'annonce n'a pas déjà un trajet accepté
		if ($annonceTrajet->getTrajet()) {
			return $this->json([
				'status' => 'error',
				'message' => 'Cette annonce a déjà un trajet accepté'
			], Response::HTTP_CONFLICT);
		}

		$reponse = $data['reponse'] ?? null; // 'accepter' ou 'refuser'
		$messageRefus = $data['message_refus'] ?? null;

		if (!in_array($reponse, ['accepter', 'refuser'])) {
			return $this->json([
				'status' => 'error',
				'message' => 'La réponse doit être "accepter" ou "refuser"'
			], Response::HTTP_BAD_REQUEST);
		}

		try {
			$nouveauStatut = $reponse === 'accepter' ? 'ACCEPTE' : 'REFUSE';

			// Initialiser les variables
			$propositionsRefuseesAuto = [];
			$trajet = null;
			$evenement = null;

			// Créer une nouvelle ligne dans STATUTANNONCETRAJET avec la réponse
			$reponseProposition = new \App\Entity\STATUTANNONCETRAJET();
			$reponseProposition->setIdAnnonceTrajet($proposition->getIdAnnonceTrajet());
			$reponseProposition->setIdLivreur($proposition->getIdLivreur());
			$reponseProposition->setStatut($nouveauStatut);

			if ($reponse === 'refuser' && $messageRefus) {
				$reponseProposition->setDescription("REFUS: " . $messageRefus);
			} else {
				$reponseProposition->setDescription($proposition->getDescription());
			}

			$reponseProposition->setTimestamp(new \DateTimeImmutable());
			$reponseProposition->setDateHeureProposed($proposition->getDateHeureProposed());
			$reponseProposition->setDateHeureArriveeProposed($proposition->getDateHeureArriveeProposed());

			$this->entityManager->persist($reponseProposition);

			// Si accepté, créer le TRAJETS
			if ($reponse === 'accepter') {
				// Créer le trajet
				$trajet = new \App\Entity\TRAJETS();
				$trajet->setAnnonceTrajet($annonceTrajet);
				$trajet->setTransporteur($proposition->getIdLivreur());
				$trajet->setDateHeureDebut($proposition->getDateHeureProposed() ?: new \DateTime());

				// Calculer la durée si on a une fin
				if ($proposition->getDateHeureArriveeProposed()) {
					$debut = $proposition->getDateHeureProposed() ?: new \DateTime();
					$fin = $proposition->getDateHeureArriveeProposed();
					$duree = $debut->diff($fin);
					$dureeDateTime = new \DateTime('00:00:00');
					$dureeDateTime->add($duree);
					$trajet->setDureePrevu($dureeDateTime);
				} else {
					// Durée par défaut de 1 heure
					$trajet->setDureePrevu(new \DateTime('01:00:00'));
				}

				// Changer le statut de l'annonce à ACCEPTEE
				$annonce->setStatut(\App\Enum\StatutAnnonce::ACCEPTEE);

				// Refuser automatiquement toutes les autres propositions en cours
				$autresPropositions = $this->statutAnnonceTrajetRepository->findBy([
					'id_annonce_trajet' => $annonceTrajet,
					'statut' => 'EN_ATTENTE'
				]);

				foreach ($autresPropositions as $autreProposition) {
					if ($autreProposition->getId() !== $proposition->getId()) {
						$refusAuto = new \App\Entity\STATUTANNONCETRAJET();
						$refusAuto->setIdAnnonceTrajet($autreProposition->getIdAnnonceTrajet());
						$refusAuto->setIdLivreur($autreProposition->getIdLivreur());
						$refusAuto->setStatut('REFUSE');
						$refusAuto->setDescription("REFUS AUTOMATIQUE: Une autre proposition a été acceptée pour cette annonce.");
						$refusAuto->setTimestamp(new \DateTimeImmutable());
						$refusAuto->setDateHeureProposed($autreProposition->getDateHeureProposed());
						$refusAuto->setDateHeureArriveeProposed($autreProposition->getDateHeureArriveeProposed());

						$this->entityManager->persist($refusAuto);
						$propositionsRefuseesAuto[] = $refusAuto;
					}
				}

				// Créer l'événement automatiquement
				$evenement = $this->createEvenementFromTrajet($trajet);

				$this->entityManager->persist($trajet);
				$this->entityManager->persist($annonce);
			}

			$this->entityManager->persist($reponseProposition);
			$this->entityManager->flush();

			// Logger les actions
			if ($reponse === 'accepter') {
				$this->apiLogger->logCreate('TRAJETS', $trajet->getId(), $user, [
					'annonce_id' => $annonce->getId(),
					'annonce_trajet_id' => $annonceTrajet->getId(),
					'proposition_id' => $proposition->getId(),
					'transporteur_id' => $proposition->getIdLivreur()->getId(),
					'statut_annonce' => 'ACCEPTEE',
					'evenement_id' => $evenement->getId(),
					'propositions_refusees_auto' => count($propositionsRefuseesAuto)
				]);
			}

			$responseData = [
				'status' => 'success',
				'message' => $reponse === 'accepter' ? 'Proposition acceptée avec succès' : 'Proposition refusée',
				'data' => [
					'reponse_id' => $reponseProposition->getId(),
					'proposition_originale_id' => $proposition->getId(),
					'statut' => $nouveauStatut,
					'annonce_id' => $annonce->getId(),
					'transporteur_id' => $proposition->getIdLivreur()->getId()
				]
			];

			if ($reponse === 'accepter') {
				$responseData['data']['trajet_id'] = $trajet->getId();
				$responseData['data']['evenement_id'] = $evenement->getId();
				$responseData['data']['propositions_refusees_automatiquement'] = count($propositionsRefuseesAuto);
			}

			return $this->json($responseData, Response::HTTP_CREATED);
		} catch (\Exception $e) {
			return $this->json([
				'status' => 'error',
				'message' => 'Erreur lors de la réponse à la proposition : ' . $e->getMessage(),
				'debug' => [
					'trace' => $e->getTraceAsString()
				]
			], Response::HTTP_INTERNAL_SERVER_ERROR);
		}
	}

	/**
	 * Helper method to create event from trip
	 */
	private function createEvenementFromTrajet(\App\Entity\TRAJETS $trajet): \App\Entity\EVENEMENT
	{
		$evenement = new \App\Entity\EVENEMENT();
		$evenement->setTimestampDebut($trajet->getDateHeureDebut());
		$evenement->setDuree($trajet->getDureePrevu() ?: new \DateTime('01:00:00'));
		$evenement->setCompte($trajet->getTransporteur()->getCompte());
		$evenement->setAnnonce($trajet->getAnnonceTrajet()->getAnnonceParent());
		$evenement->setTypeEvenement(TypeEvenement::TRAJET);

		$this->entityManager->persist($evenement);

		return $evenement;
	}
}
