<?php

namespace App\Controller;

use App\Entity\ANNONCES;
use App\Entity\ANNONCESLIVRAISONS;
use App\Entity\ANNONCESPRESTATAIRE;
use App\Entity\ANNONCESTRAJETS;
use App\Entity\COMPTE;
use App\Entity\LIEUXCONNU;
use App\Entity\COLIS;
use App\Entity\TYPESPRESTATION;
use App\Entity\PRESTATAIRE;
use App\Enum\StatutAnnonce;
use App\Repository\ANNONCESRepository;
use App\Repository\LIEUXCONNURepository;
use App\Repository\COLISRepository;
use App\Repository\TYPESPRESTATIONRepository;
use App\Service\ApiLoggerService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/annonces')]
class AnnoncesController extends AbstractController
{
	private EntityManagerInterface $entityManager;
	private ANNONCESRepository $annoncesRepository;
	private LIEUXCONNURepository $lieuxRepository;
	private COLISRepository $colisRepository;
	private TYPESPRESTATIONRepository $typesRepository;
	private ApiLoggerService $apiLogger;

	public function __construct(
		EntityManagerInterface $entityManager,
		ANNONCESRepository $annoncesRepository,
		LIEUXCONNURepository $lieuxRepository,
		COLISRepository $colisRepository,
		TYPESPRESTATIONRepository $typesRepository,
		ApiLoggerService $apiLogger
	) {
		$this->entityManager = $entityManager;
		$this->annoncesRepository = $annoncesRepository;
		$this->lieuxRepository = $lieuxRepository;
		$this->colisRepository = $colisRepository;
		$this->typesRepository = $typesRepository;
		$this->apiLogger = $apiLogger;
	}

	#[Route('/', name: 'annonces_list')]
	public function list(Request $request): Response
	{
		$session = $request->getSession();

		if (!$session->has('user_id')) {
			return $this->redirectToRoute('login_page');
		}

		$userId = $session->get('user_id');
		$user = $this->entityManager->getRepository(COMPTE::class)->find($userId);

		if (!$user) {
			$session->clear();
			return $this->redirectToRoute('login_page');
		}

		// Récupérer les annonces de l'utilisateur
		$annonces = $this->annoncesRepository->findBy(['auteur' => $user], ['timestamp_upload' => 'DESC']);

		return $this->render('annonces/list.html.twig', [
			'user' => $user,
			'annonces' => $annonces,
		]);
	}

	#[Route('/nouvelle', name: 'annonces_create')]
	public function create(Request $request): Response
	{
		$session = $request->getSession();

		if (!$session->has('user_id')) {
			return $this->redirectToRoute('login_page');
		}

		$userId = $session->get('user_id');
		$user = $this->entityManager->getRepository(COMPTE::class)->find($userId);

		if (!$user) {
			$session->clear();
			return $this->redirectToRoute('login_page');
		}

		// Récupérer les lieux avec priorité pour ceux de l'utilisateur
		$lieuxQueryBuilder = $this->lieuxRepository->createQueryBuilder('l')
			->addOrderBy('CASE WHEN l.compte_submit = :user THEN 0 ELSE 1 END', 'ASC')
			->addOrderBy('l.ville', 'ASC')
			->setParameter('user', $user)
			->setMaxResults(100);

		$lieux = $lieuxQueryBuilder->getQuery()->getResult();

		// Récupérer les colis avec priorité pour ceux de l'utilisateur
		$colisQueryBuilder = $this->colisRepository->createQueryBuilder('c')
			->addOrderBy('CASE WHEN c.compte_submit = :user THEN 0 ELSE 1 END', 'ASC')
			->addOrderBy('c.nom', 'ASC')
			->setParameter('user', $user)
			->setMaxResults(100);

		$colis = $colisQueryBuilder->getQuery()->getResult();

		// Récupérer les types de prestation
		$typesPrestation = $this->typesRepository->findAll();

		return $this->render('annonces/create.html.twig', [
			'user' => $user,
			'lieux' => $lieux,
			'colis' => $colis,
			'types_prestation' => $typesPrestation,
		]);
	}

	#[Route('/nouvelle/livraison', name: 'annonces_create_livraison', methods: ['POST'])]
	public function createLivraison(Request $request): JsonResponse
	{
		$session = $request->getSession();

		if (!$session->has('user_id')) {
			return $this->json(['status' => 'error', 'message' => 'Non authentifié'], Response::HTTP_UNAUTHORIZED);
		}

		$userId = $session->get('user_id');
		$user = $this->entityManager->getRepository(COMPTE::class)->find($userId);

		if (!$user) {
			return $this->json(['status' => 'error', 'message' => 'Utilisateur non trouvé'], Response::HTTP_NOT_FOUND);
		}

		try {
			// Récupérer et valider les données
			$titre = $request->request->get('titre');
			$description = $request->request->get('description');
			$prix = floatval($request->request->get('prix'));
			$dateDebut = $request->request->get('date_debut');
			$dateFin = $request->request->get('date_fin');
			$lieuDepartId = intval($request->request->get('lieu_depart'));
			$lieuArriveeId = intval($request->request->get('lieu_arrivee'));
			$colisId = intval($request->request->get('colis'));

			// Validation basique
			if (empty($titre) || empty($description) || $prix <= 0 || empty($dateDebut)) {
				return $this->json([
					'status' => 'error',
					'message' => 'Tous les champs obligatoires doivent être remplis'
				], Response::HTTP_BAD_REQUEST);
			}

			// Vérifier les entités liées
			$lieuDepart = $this->lieuxRepository->find($lieuDepartId);
			$lieuArrivee = $this->lieuxRepository->find($lieuArriveeId);
			$colis = $this->colisRepository->find($colisId);

			if (!$lieuDepart || !$lieuArrivee || !$colis) {
				return $this->json([
					'status' => 'error',
					'message' => 'Lieu de départ, lieu d\'arrivée ou colis invalide'
				], Response::HTTP_BAD_REQUEST);
			}

			// Créer l'annonce parent
			$annonce = new ANNONCES();
			$annonce->setTitre($titre);
			$annonce->setDescription($description);
			$annonce->setPrix($prix);
			$annonce->setTimestampUpload(new \DateTimeImmutable());
			$annonce->setDateHeureDebutIntervalle(new \DateTime($dateDebut));

			if (!empty($dateFin)) {
				$annonce->setDateHeureFinIntervalle(new \DateTime($dateFin));
			}

			$annonce->setStatut(StatutAnnonce::ACTIVE);
			$annonce->setAuteur($user);
			$annonce->setLieuDepartConnu($lieuDepart);

			// Créer l'annonce de livraison
			$annonceLivraison = new ANNONCESLIVRAISONS();
			$annonceLivraison->setLieuArrivee($lieuArrivee);
			$annonceLivraison->setColis($colis);
			$annonceLivraison->setAnnonceParent($annonce);

			// Persister
			$this->entityManager->persist($annonce);
			$this->entityManager->persist($annonceLivraison);
			$this->entityManager->flush();

			// Logger l'action
			$this->apiLogger->logCreate('ANNONCES_LIVRAISONS', $annonceLivraison->getId(), $user, [
				'titre' => $titre,
				'type' => 'livraison',
				'prix' => $prix,
				'lieu_depart' => $lieuDepart->getVille(),
				'lieu_arrivee' => $lieuArrivee->getVille(),
				'colis' => $colis->getNom()
			]);

			return $this->json([
				'status' => 'success',
				'message' => 'Annonce de livraison créée avec succès',
				'annonce_id' => $annonce->getId()
			]);
		} catch (\Exception $e) {
			return $this->json([
				'status' => 'error',
				'message' => 'Erreur lors de la création : ' . $e->getMessage()
			], Response::HTTP_INTERNAL_SERVER_ERROR);
		}
	}

	#[Route('/nouvelle/prestation', name: 'annonces_create_prestation', methods: ['POST'])]
	public function createPrestation(Request $request): JsonResponse
	{
		$session = $request->getSession();

		if (!$session->has('user_id')) {
			return $this->json(['status' => 'error', 'message' => 'Non authentifié'], Response::HTTP_UNAUTHORIZED);
		}

		$userId = $session->get('user_id');
		$user = $this->entityManager->getRepository(COMPTE::class)->find($userId);

		if (!$user) {
			return $this->json(['status' => 'error', 'message' => 'Utilisateur non trouvé'], Response::HTTP_NOT_FOUND);
		}

		try {
			// Récupérer et valider les données
			$titre = $request->request->get('titre');
			$description = $request->request->get('description');
			$prix = floatval($request->request->get('prix'));
			$dateDebut = $request->request->get('date_debut');
			$dateFin = $request->request->get('date_fin');
			$lieuId = intval($request->request->get('lieu'));
			$typeId = intval($request->request->get('type_prestation'));

			// Validation basique
			if (empty($titre) || empty($description) || $prix <= 0 || empty($dateDebut)) {
				return $this->json([
					'status' => 'error',
					'message' => 'Tous les champs obligatoires doivent être remplis'
				], Response::HTTP_BAD_REQUEST);
			}

			// Vérifier les entités liées
			$lieu = $this->lieuxRepository->find($lieuId);
			$typePrestation = $this->typesRepository->find($typeId);

			if (!$lieu || !$typePrestation) {
				return $this->json([
					'status' => 'error',
					'message' => 'Lieu ou type de prestation invalide'
				], Response::HTTP_BAD_REQUEST);
			}

			// Créer l'annonce parent
			$annonce = new ANNONCES();
			$annonce->setTitre($titre);
			$annonce->setDescription($description);
			$annonce->setPrix($prix);
			$annonce->setTimestampUpload(new \DateTimeImmutable());
			$annonce->setDateHeureDebutIntervalle(new \DateTime($dateDebut));

			if (!empty($dateFin)) {
				$annonce->setDateHeureFinIntervalle(new \DateTime($dateFin));
			}

			$annonce->setStatut(StatutAnnonce::ACTIVE);
			$annonce->setAuteur($user);
			$annonce->setLieuDepartConnu($lieu);

			// Créer l'annonce de prestation
			$annoncePrestation = new ANNONCESPRESTATAIRE();
			$annoncePrestation->setTypePresta($typePrestation);
			$annoncePrestation->setAnnonceParent($annonce);

			// Persister
			$this->entityManager->persist($annonce);
			$this->entityManager->persist($annoncePrestation);
			$this->entityManager->flush();

			// Logger l'action
			$this->apiLogger->logCreate('ANNONCES_PRESTATAIRE', $annoncePrestation->getId(), $user, [
				'titre' => $titre,
				'type' => 'prestation',
				'prix' => $prix,
				'lieu' => $lieu->getVille(),
				'type_prestation' => $typePrestation->getNom()
			]);

			return $this->json([
				'status' => 'success',
				'message' => 'Annonce de prestation créée avec succès',
				'annonce_id' => $annonce->getId()
			]);
		} catch (\Exception $e) {
			return $this->json([
				'status' => 'error',
				'message' => 'Erreur lors de la création : ' . $e->getMessage()
			], Response::HTTP_INTERNAL_SERVER_ERROR);
		}
	}

	#[Route('/nouvelle/trajet', name: 'annonces_create_trajet', methods: ['POST'])]
	public function createTrajet(Request $request): JsonResponse
	{
		$session = $request->getSession();

		if (!$session->has('user_id')) {
			return $this->json(['status' => 'error', 'message' => 'Non authentifié'], Response::HTTP_UNAUTHORIZED);
		}

		$userId = $session->get('user_id');
		$user = $this->entityManager->getRepository(COMPTE::class)->find($userId);

		if (!$user) {
			return $this->json(['status' => 'error', 'message' => 'Utilisateur non trouvé'], Response::HTTP_NOT_FOUND);
		}

		try {
			// Récupérer et valider les données
			$titre = $request->request->get('titre');
			$description = $request->request->get('description');
			$prix = floatval($request->request->get('prix'));
			$dateDebut = $request->request->get('date_debut');
			$dateFin = $request->request->get('date_fin');
			$lieuDepartId = intval($request->request->get('lieu_depart'));
			$lieuDestinationId = intval($request->request->get('lieu_destination'));
			$nombrePassagers = intval($request->request->get('nombre_passagers'));

			// Validation basique
			if (empty($titre) || empty($description) || $prix <= 0 || empty($dateDebut) || $nombrePassagers <= 0) {
				return $this->json([
					'status' => 'error',
					'message' => 'Tous les champs obligatoires doivent être remplis'
				], Response::HTTP_BAD_REQUEST);
			}

			// Vérifier les entités liées
			$lieuDepart = $this->lieuxRepository->find($lieuDepartId);
			$lieuDestination = $this->lieuxRepository->find($lieuDestinationId);

			if (!$lieuDepart || !$lieuDestination) {
				return $this->json([
					'status' => 'error',
					'message' => 'Lieu de départ ou destination invalide'
				], Response::HTTP_BAD_REQUEST);
			}

			// Créer l'annonce parent
			$annonce = new ANNONCES();
			$annonce->setTitre($titre);
			$annonce->setDescription($description);
			$annonce->setPrix($prix);
			$annonce->setTimestampUpload(new \DateTimeImmutable());
			$annonce->setDateHeureDebutIntervalle(new \DateTime($dateDebut));

			if (!empty($dateFin)) {
				$annonce->setDateHeureFinIntervalle(new \DateTime($dateFin));
			}

			$annonce->setStatut(StatutAnnonce::ACTIVE);
			$annonce->setAuteur($user);
			$annonce->setLieuDepartConnu($lieuDepart);

			// Créer l'annonce de trajet
			$annonceTrajet = new ANNONCESTRAJETS();
			$annonceTrajet->setLieuDestination($lieuDestination);
			$annonceTrajet->setNombrePassager($nombrePassagers);
			$annonceTrajet->setAnnonceParent($annonce);

			// Persister
			$this->entityManager->persist($annonce);
			$this->entityManager->persist($annonceTrajet);
			$this->entityManager->flush();

			// Logger l'action
			$this->apiLogger->logCreate('ANNONCES_TRAJETS', $annonceTrajet->getId(), $user, [
				'titre' => $titre,
				'type' => 'trajet',
				'prix' => $prix,
				'lieu_depart' => $lieuDepart->getVille(),
				'lieu_destination' => $lieuDestination->getVille(),
				'nombre_passagers' => $nombrePassagers
			]);

			return $this->json([
				'status' => 'success',
				'message' => 'Annonce de trajet créée avec succès',
				'annonce_id' => $annonce->getId()
			]);
		} catch (\Exception $e) {
			return $this->json([
				'status' => 'error',
				'message' => 'Erreur lors de la création : ' . $e->getMessage()
			], Response::HTTP_INTERNAL_SERVER_ERROR);
		}
	}

	#[Route('/{id}', name: 'annonces_show')]
	public function show(int $id, Request $request): Response
	{
		$session = $request->getSession();

		if (!$session->has('user_id')) {
			return $this->redirectToRoute('login_page');
		}

		$userId = $session->get('user_id');
		$user = $this->entityManager->getRepository(COMPTE::class)->find($userId);
		$annonce = $this->annoncesRepository->find($id);

		if (!$user || !$annonce) {
			throw $this->createNotFoundException('Annonce non trouvée');
		}

		// Vérifier que l'utilisateur est l'auteur de l'annonce
		if ($annonce->getAuteur()->getId() !== $user->getId()) {
			throw $this->createAccessDeniedException('Vous n\'avez pas accès à cette annonce');
		}

		// Récupérer les informations de la prestation acceptée via l'API si c'est une annonce de prestation
		$prestationAcceptee = null;
		if ($annonce->getAnnoncePrestataire()) {
			// Appeler l'API pour récupérer les détails complets avec la prestation
			$apiResponse = $this->forward('App\Controller\Api\AnnoncesApiController::getAnnonceDetails', [
				'id' => $annonce->getAnnoncePrestataire()->getId()
			]);
			$apiData = json_decode($apiResponse->getContent(), true);

			if ($apiData['status'] === 'success' && isset($apiData['data']['prestation'])) {
				$prestationData = $apiData['data']['prestation'];

				// Créer un objet prestataire si les données sont disponibles
				$prestataireObj = null;
				if (isset($prestationData['prestataire']) && $prestationData['prestataire'] && isset($prestationData['prestataire']['id'])) {
					// Récupérer les informations complètes du prestataire via l'entité
					$prestataireId = $prestationData['prestataire']['id'];
					$prestataire = null;

					if ($prestataireId && is_numeric($prestataireId)) {
						$prestataire = $this->entityManager->getRepository(PRESTATAIRE::class)->find((int)$prestataireId);
					}

					$prestataireObj = (object) [
						'id' => $prestataireId,
						'noteMoyenne' => $prestataire ? $prestataire->getNoteMoyenne() : null,
						'compte' => (object) [
							'nom' => $prestationData['prestataire']['nom'] ?? 'N/A',
							'prenom' => $prestationData['prestataire']['prenom'] ?? 'N/A',
							'email' => $prestationData['prestataire']['email'] ?? 'N/A'
						]
					];
				}

				// Créer un objet simple avec les données de la prestation pour le template
				$prestationAcceptee = (object) [
					'id' => $prestationData['id'],
					'dateHeureRdv' => new \DateTime($prestationData['date_heure_rdv']),
					'dureePrevu' => \DateTime::createFromFormat('H:i:s', $prestationData['duree_prevu']),
					'note' => $prestationData['note'],
					'commentaire' => $prestationData['commentaire'],
					'idPrestataire' => $prestataireObj
				];
			}
		}

		return $this->render('annonces/show.html.twig', [
			'user' => $user,
			'annonce' => $annonce,
			'prestation_acceptee' => $prestationAcceptee
		]);
	}

	#[Route('/{id}/edit', name: 'annonces_edit')]
	public function edit(int $id, Request $request): Response
	{
		$session = $request->getSession();

		if (!$session->has('user_id')) {
			return $this->redirectToRoute('login_page');
		}

		$userId = $session->get('user_id');
		$user = $this->entityManager->getRepository(COMPTE::class)->find($userId);

		if (!$user) {
			$session->clear();
			return $this->redirectToRoute('login_page');
		}

		// Récupérer l'annonce
		$annonce = $this->annoncesRepository->find($id);

		if (!$annonce) {
			$this->addFlash('error', 'Annonce non trouvée.');
			return $this->redirectToRoute('annonces_list');
		}

		// Vérifier que l'utilisateur est propriétaire de l'annonce
		if ($annonce->getAuteur()->getId() !== $userId) {
			$this->addFlash('error', 'Vous n\'êtes pas autorisé à modifier cette annonce.');
			return $this->redirectToRoute('annonces_list');
		}

		// Récupérer les lieux avec priorité pour ceux de l'utilisateur
		$lieuxQueryBuilder = $this->lieuxRepository->createQueryBuilder('l')
			->addOrderBy('CASE WHEN l.compte_submit = :user THEN 0 ELSE 1 END', 'ASC')
			->addOrderBy('l.ville', 'ASC')
			->setParameter('user', $user)
			->setMaxResults(100);

		$lieux = $lieuxQueryBuilder->getQuery()->getResult();

		// Récupérer les colis avec priorité pour ceux de l'utilisateur
		$colisQueryBuilder = $this->colisRepository->createQueryBuilder('c')
			->addOrderBy('CASE WHEN c.compte_submit = :user THEN 0 ELSE 1 END', 'ASC')
			->addOrderBy('c.nom', 'ASC')
			->setParameter('user', $user)
			->setMaxResults(100);

		$colis = $colisQueryBuilder->getQuery()->getResult();

		// Récupérer les types de prestation
		$typesPrestation = $this->typesRepository->findAll();

		// Déterminer le type d'annonce
		$annonceType = $this->getAnnonceType($annonce);

		return $this->render('annonces/edit.html.twig', [
			'user' => $user,
			'annonce' => $annonce,
			'annonce_type' => $annonceType,
			'lieux' => $lieux,
			'colis' => $colis,
			'types_prestation' => $typesPrestation,
		]);
	}

	#[Route('/{id}/update/livraison', name: 'annonces_update_livraison', methods: ['POST'])]
	public function updateLivraison(int $id, Request $request): JsonResponse
	{
		$session = $request->getSession();

		if (!$session->has('user_id')) {
			return $this->json(['status' => 'error', 'message' => 'Non authentifié'], Response::HTTP_UNAUTHORIZED);
		}

		$userId = $session->get('user_id');
		$user = $this->entityManager->getRepository(COMPTE::class)->find($userId);

		if (!$user) {
			return $this->json(['status' => 'error', 'message' => 'Utilisateur non trouvé'], Response::HTTP_NOT_FOUND);
		}

		// Récupérer l'annonce
		$annonce = $this->annoncesRepository->find($id);

		if (!$annonce || !$annonce->getAnnonceLivraison()) {
			return $this->json(['status' => 'error', 'message' => 'Annonce de livraison non trouvée'], Response::HTTP_NOT_FOUND);
		}

		// Vérifier que l'utilisateur est propriétaire
		if ($annonce->getAuteur()->getId() !== $userId) {
			return $this->json(['status' => 'error', 'message' => 'Non autorisé'], Response::HTTP_FORBIDDEN);
		}

		try {
			// Récupérer et valider les données
			$titre = $request->request->get('titre');
			$description = $request->request->get('description');
			$prix = floatval($request->request->get('prix'));
			$dateDebut = $request->request->get('date_debut');
			$dateFin = $request->request->get('date_fin');
			$lieuDepartId = intval($request->request->get('lieu_depart'));
			$lieuArriveeId = intval($request->request->get('lieu_arrivee'));
			$colisId = intval($request->request->get('colis'));

			// Validation basique
			if (empty($titre) || empty($description) || $prix <= 0 || empty($dateDebut)) {
				return $this->json([
					'status' => 'error',
					'message' => 'Tous les champs obligatoires doivent être remplis'
				], Response::HTTP_BAD_REQUEST);
			}

			// Vérifier les entités liées
			$lieuDepart = $this->lieuxRepository->find($lieuDepartId);
			$lieuArrivee = $this->lieuxRepository->find($lieuArriveeId);
			$colis = $this->colisRepository->find($colisId);

			if (!$lieuDepart || !$lieuArrivee || !$colis) {
				return $this->json([
					'status' => 'error',
					'message' => 'Lieu de départ, lieu d\'arrivée ou colis invalide'
				], Response::HTTP_BAD_REQUEST);
			}

			// Sauvegarder les anciennes valeurs pour le logging
			$oldData = [
				'titre' => $annonce->getTitre(),
				'description' => $annonce->getDescription(),
				'prix' => $annonce->getPrix(),
				'lieu_depart' => $annonce->getLieuDepartConnu()->getId(),
				'lieu_arrivee' => $annonce->getAnnonceLivraison()->getLieuArrivee()->getId(),
				'colis' => $annonce->getAnnonceLivraison()->getColis()->getId(),
			];

			// Mettre à jour l'annonce parent
			$annonce->setTitre($titre);
			$annonce->setDescription($description);
			$annonce->setPrix($prix);
			$annonce->setDateHeureDebutIntervalle(new \DateTime($dateDebut));

			if (!empty($dateFin)) {
				$annonce->setDateHeureFinIntervalle(new \DateTime($dateFin));
			}

			$annonce->setLieuDepartConnu($lieuDepart);

			// Mettre à jour l'annonce de livraison
			$annonceLivraison = $annonce->getAnnonceLivraison();
			$annonceLivraison->setLieuArrivee($lieuArrivee);
			$annonceLivraison->setColis($colis);

			// Persister
			$this->entityManager->flush();

			// Logger l'action
			$newData = [
				'titre' => $titre,
				'description' => $description,
				'prix' => $prix,
				'lieu_depart' => $lieuDepartId,
				'lieu_arrivee' => $lieuArriveeId,
				'colis' => $colisId,
			];

			$this->apiLogger->logUpdate('ANNONCES_LIVRAISONS', $annonceLivraison->getId(), $user, $oldData, $newData);

			return $this->json([
				'status' => 'success',
				'message' => 'Annonce de livraison modifiée avec succès',
				'data' => [
					'id' => $annonce->getId(),
					'titre' => $annonce->getTitre()
				]
			], Response::HTTP_OK);
		} catch (\Exception $e) {
			return $this->json([
				'status' => 'error',
				'message' => 'Erreur lors de la modification : ' . $e->getMessage()
			], Response::HTTP_INTERNAL_SERVER_ERROR);
		}
	}

	#[Route('/{id}/update/prestation', name: 'annonces_update_prestation', methods: ['POST'])]
	public function updatePrestation(int $id, Request $request): JsonResponse
	{
		$session = $request->getSession();

		if (!$session->has('user_id')) {
			return $this->json(['status' => 'error', 'message' => 'Non authentifié'], Response::HTTP_UNAUTHORIZED);
		}

		$userId = $session->get('user_id');
		$user = $this->entityManager->getRepository(COMPTE::class)->find($userId);

		if (!$user) {
			return $this->json(['status' => 'error', 'message' => 'Utilisateur non trouvé'], Response::HTTP_NOT_FOUND);
		}

		// Récupérer l'annonce
		$annonce = $this->annoncesRepository->find($id);

		if (!$annonce || !$annonce->getAnnoncePrestataire()) {
			return $this->json(['status' => 'error', 'message' => 'Annonce de prestation non trouvée'], Response::HTTP_NOT_FOUND);
		}

		// Vérifier que l'utilisateur est propriétaire
		if ($annonce->getAuteur()->getId() !== $userId) {
			return $this->json(['status' => 'error', 'message' => 'Non autorisé'], Response::HTTP_FORBIDDEN);
		}

		try {
			// Récupérer et valider les données
			$titre = $request->request->get('titre');
			$description = $request->request->get('description');
			$prix = floatval($request->request->get('prix'));
			$dateDebut = $request->request->get('date_debut');
			$dateFin = $request->request->get('date_fin');
			$lieuDepartId = intval($request->request->get('lieu_depart'));
			$typePrestationId = intval($request->request->get('type_prestation'));

			// Validation basique
			if (empty($titre) || empty($description) || $prix <= 0 || empty($dateDebut)) {
				return $this->json([
					'status' => 'error',
					'message' => 'Tous les champs obligatoires doivent être remplis'
				], Response::HTTP_BAD_REQUEST);
			}

			// Vérifier les entités liées
			$lieuDepart = $this->lieuxRepository->find($lieuDepartId);
			$typePrestation = $this->typesRepository->find($typePrestationId);

			if (!$lieuDepart || !$typePrestation) {
				return $this->json([
					'status' => 'error',
					'message' => 'Lieu de départ ou type de prestation invalide'
				], Response::HTTP_BAD_REQUEST);
			}

			// Sauvegarder les anciennes valeurs pour le logging
			$oldData = [
				'titre' => $annonce->getTitre(),
				'description' => $annonce->getDescription(),
				'prix' => $annonce->getPrix(),
				'lieu_depart' => $annonce->getLieuDepartConnu()->getId(),
				'type_prestation' => $annonce->getAnnoncePrestataire()->getTypePresta()->getId(),
			];

			// Mettre à jour l'annonce parent
			$annonce->setTitre($titre);
			$annonce->setDescription($description);
			$annonce->setPrix($prix);
			$annonce->setDateHeureDebutIntervalle(new \DateTime($dateDebut));

			if (!empty($dateFin)) {
				$annonce->setDateHeureFinIntervalle(new \DateTime($dateFin));
			}

			$annonce->setLieuDepartConnu($lieuDepart);

			// Mettre à jour l'annonce de prestation
			$annoncePrestataire = $annonce->getAnnoncePrestataire();
			$annoncePrestataire->setTypePresta($typePrestation);

			// Persister
			$this->entityManager->flush();

			// Logger l'action
			$newData = [
				'titre' => $titre,
				'description' => $description,
				'prix' => $prix,
				'lieu_depart' => $lieuDepartId,
				'type_prestation' => $typePrestationId,
			];

			$this->apiLogger->logUpdate('ANNONCES_PRESTATAIRE', $annoncePrestataire->getId(), $user, $oldData, $newData);

			return $this->json([
				'status' => 'success',
				'message' => 'Annonce de prestation modifiée avec succès',
				'data' => [
					'id' => $annonce->getId(),
					'titre' => $annonce->getTitre()
				]
			], Response::HTTP_OK);
		} catch (\Exception $e) {
			return $this->json([
				'status' => 'error',
				'message' => 'Erreur lors de la modification : ' . $e->getMessage()
			], Response::HTTP_INTERNAL_SERVER_ERROR);
		}
	}

	#[Route('/{id}/update/trajet', name: 'annonces_update_trajet', methods: ['POST'])]
	public function updateTrajet(int $id, Request $request): JsonResponse
	{
		$session = $request->getSession();

		if (!$session->has('user_id')) {
			return $this->json(['status' => 'error', 'message' => 'Non authentifié'], Response::HTTP_UNAUTHORIZED);
		}

		$userId = $session->get('user_id');
		$user = $this->entityManager->getRepository(COMPTE::class)->find($userId);

		if (!$user) {
			return $this->json(['status' => 'error', 'message' => 'Utilisateur non trouvé'], Response::HTTP_NOT_FOUND);
		}

		// Récupérer l'annonce
		$annonce = $this->annoncesRepository->find($id);

		if (!$annonce || !$annonce->getAnnonceTrajet()) {
			return $this->json(['status' => 'error', 'message' => 'Annonce de trajet non trouvée'], Response::HTTP_NOT_FOUND);
		}

		// Vérifier que l'utilisateur est propriétaire
		if ($annonce->getAuteur()->getId() !== $userId) {
			return $this->json(['status' => 'error', 'message' => 'Non autorisé'], Response::HTTP_FORBIDDEN);
		}

		try {
			// Récupérer et valider les données
			$titre = $request->request->get('titre');
			$description = $request->request->get('description');
			$prix = floatval($request->request->get('prix'));
			$dateDebut = $request->request->get('date_debut');
			$dateFin = $request->request->get('date_fin');
			$lieuDepartId = intval($request->request->get('lieu_depart'));
			$lieuDestinationId = intval($request->request->get('lieu_destination'));
			$nombrePassager = intval($request->request->get('nombre_passager'));

			// Validation basique
			if (empty($titre) || empty($description) || $prix <= 0 || empty($dateDebut) || $nombrePassager <= 0) {
				return $this->json([
					'status' => 'error',
					'message' => 'Tous les champs obligatoires doivent être remplis'
				], Response::HTTP_BAD_REQUEST);
			}

			// Vérifier les entités liées
			$lieuDepart = $this->lieuxRepository->find($lieuDepartId);
			$lieuDestination = $this->lieuxRepository->find($lieuDestinationId);

			if (!$lieuDepart || !$lieuDestination) {
				return $this->json([
					'status' => 'error',
					'message' => 'Lieu de départ ou lieu de destination invalide'
				], Response::HTTP_BAD_REQUEST);
			}

			// Sauvegarder les anciennes valeurs pour le logging
			$oldData = [
				'titre' => $annonce->getTitre(),
				'description' => $annonce->getDescription(),
				'prix' => $annonce->getPrix(),
				'lieu_depart' => $annonce->getLieuDepartConnu()->getId(),
				'lieu_destination' => $annonce->getAnnonceTrajet()->getLieuDestination()->getId(),
				'nombre_passager' => $annonce->getAnnonceTrajet()->getNombrePassager(),
			];

			// Mettre à jour l'annonce parent
			$annonce->setTitre($titre);
			$annonce->setDescription($description);
			$annonce->setPrix($prix);
			$annonce->setDateHeureDebutIntervalle(new \DateTime($dateDebut));

			if (!empty($dateFin)) {
				$annonce->setDateHeureFinIntervalle(new \DateTime($dateFin));
			}

			$annonce->setLieuDepartConnu($lieuDepart);

			// Mettre à jour l'annonce de trajet
			$annonceTrajet = $annonce->getAnnonceTrajet();
			$annonceTrajet->setLieuDestination($lieuDestination);
			$annonceTrajet->setNombrePassager($nombrePassager);

			// Persister
			$this->entityManager->flush();

			// Logger l'action
			$newData = [
				'titre' => $titre,
				'description' => $description,
				'prix' => $prix,
				'lieu_depart' => $lieuDepartId,
				'lieu_destination' => $lieuDestinationId,
				'nombre_passager' => $nombrePassager,
			];

			$this->apiLogger->logUpdate('ANNONCES_TRAJETS', $annonceTrajet->getId(), $user, $oldData, $newData);

			return $this->json([
				'status' => 'success',
				'message' => 'Annonce de trajet modifiée avec succès',
				'data' => [
					'id' => $annonce->getId(),
					'titre' => $annonce->getTitre()
				]
			], Response::HTTP_OK);
		} catch (\Exception $e) {
			return $this->json([
				'status' => 'error',
				'message' => 'Erreur lors de la modification : ' . $e->getMessage()
			], Response::HTTP_INTERNAL_SERVER_ERROR);
		}
	}

	#[Route('/{id}/delete', name: 'annonces_delete', methods: ['DELETE'])]
	public function delete(int $id, Request $request): JsonResponse
	{
		$session = $request->getSession();

		if (!$session->has('user_id')) {
			return $this->json(['status' => 'error', 'message' => 'Non authentifié'], Response::HTTP_UNAUTHORIZED);
		}

		$userId = $session->get('user_id');
		$user = $this->entityManager->getRepository(COMPTE::class)->find($userId);
		$annonce = $this->annoncesRepository->find($id);

		if (!$user || !$annonce) {
			return $this->json(['status' => 'error', 'message' => 'Annonce non trouvée'], Response::HTTP_NOT_FOUND);
		}

		// Vérifier que l'utilisateur est l'auteur de l'annonce
		if ($annonce->getAuteur()->getId() !== $user->getId()) {
			return $this->json(['status' => 'error', 'message' => 'Accès non autorisé'], Response::HTTP_FORBIDDEN);
		}

		try {
			// Logger la suppression avant de supprimer
			$this->apiLogger->logDelete('ANNONCES', $annonce->getId(), $user, [
				'titre' => $annonce->getTitre(),
				'type' => $this->getAnnonceType($annonce),
				'statut' => $annonce->getStatut()->value
			]);

			$this->entityManager->remove($annonce);
			$this->entityManager->flush();

			return $this->json([
				'status' => 'success',
				'message' => 'Annonce supprimée avec succès'
			]);
		} catch (\Exception $e) {
			return $this->json([
				'status' => 'error',
				'message' => 'Erreur lors de la suppression : ' . $e->getMessage()
			], Response::HTTP_INTERNAL_SERVER_ERROR);
		}
	}

	#[Route('/{id}/debug-accept', name: 'annonces_debug_accept', methods: ['POST'])]
	public function debugAccept(int $id, Request $request): JsonResponse
	{
		$session = $request->getSession();

		if (!$session->has('user_id')) {
			return $this->json(['status' => 'error', 'message' => 'Non authentifié'], Response::HTTP_UNAUTHORIZED);
		}

		$userId = $session->get('user_id');
		$user = $this->entityManager->getRepository(COMPTE::class)->find($userId);
		$annonce = $this->annoncesRepository->find($id);

		if (!$user || !$annonce) {
			return $this->json(['status' => 'error', 'message' => 'Annonce non trouvée'], Response::HTTP_NOT_FOUND);
		}

		// Vérifier que l'utilisateur est l'auteur de l'annonce
		if ($annonce->getAuteur()->getId() !== $user->getId()) {
			return $this->json(['status' => 'error', 'message' => 'Accès non autorisé'], Response::HTTP_FORBIDDEN);
		}

		try {
			// Changer le statut à ACCEPTEE pour test
			$annonce->setStatut(StatutAnnonce::ACCEPTEE);
			$this->entityManager->flush();

			return $this->json([
				'status' => 'success',
				'message' => 'Statut changé à ACCEPTEE pour test',
				'nouveau_statut' => $annonce->getStatut()->value
			]);
		} catch (\Exception $e) {
			return $this->json([
				'status' => 'error',
				'message' => 'Erreur : ' . $e->getMessage()
			], Response::HTTP_INTERNAL_SERVER_ERROR);
		}
	}

	private function getAnnonceType(ANNONCES $annonce): string
	{
		if ($annonce->getAnnonceLivraison()) {
			return 'livraison';
		} elseif ($annonce->getAnnoncePrestataire()) {
			return 'prestation';
		} elseif ($annonce->getAnnonceTrajet()) {
			return 'trajet';
		}
		return 'unknown';
	}
}
