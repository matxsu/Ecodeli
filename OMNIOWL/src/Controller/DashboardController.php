<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Doctrine\ORM\EntityManagerInterface;

#[Route('/dashboard')]
class DashboardController extends AbstractController
{
	#[Route('/selection', name: 'dashboard_selection')]
	public function selection(Request $request): Response
	{
		$session = $request->getSession();

		// Vérifier que l'utilisateur est connecté
		if (!$session->has('user_id')) {
			return $this->redirectToRoute('login_page');
		}

		$userId = $session->get('user_id');

		// Récupérer l'utilisateur via API
		$userResponse = $this->forward('App\Controller\Api\UserApiController::show', ['id' => $userId]);
		$userData = json_decode($userResponse->getContent(), true);

		if ($userData['status'] !== 'success') {
			$session->clear();
			return $this->redirectToRoute('login_page');
		}

		$user = $userData['data'];

		// Déterminer les dashboards disponibles
		$availableDashboards = [
			'particulier' => isset($user['particulier']) && $user['particulier'] !== null,
			'livreur' => isset($user['livreur']) && $user['livreur'] !== null,
			'prestataire' => isset($user['prestataire']) && $user['prestataire'] !== null,
			'commercant' => isset($user['commercant']) && $user['commercant'] !== null,
			'admin' => isset($user['admin']) && $user['admin'] !== null
		];

		// Si aucun type spécifique, par défaut particulier
		if (!array_filter($availableDashboards)) {
			$availableDashboards['particulier'] = true;
		}

		$availableTypes = array_keys(array_filter($availableDashboards));

		return $this->render('dashboard/selection.html.twig', [
			'user' => $user,
			'available_dashboards' => $availableDashboards,
			'available_types' => $availableTypes,
		]);
	}

	#[Route('/particulier', name: 'dashboard_particulier')]
	public function particulier(Request $request): Response
	{
		$session = $request->getSession();

		// Vérifier que l'utilisateur est connecté
		if (!$session->has('user_id')) {
			return $this->redirectToRoute('login_page');
		}

		$userId = $session->get('user_id');

		// Récupérer l'utilisateur via API
		$userResponse = $this->forward('App\Controller\Api\UserApiController::show', ['id' => $userId]);
		$userData = json_decode($userResponse->getContent(), true);

		if ($userData['status'] !== 'success') {
			$session->clear();
			return $this->redirectToRoute('login_page');
		}

		$user = $userData['data'];

		// S'assurer que l'utilisateur a une entité PARTICULIER via API si nécessaire
		if (!isset($user['particulier']) || $user['particulier'] === null) {
			// Utiliser l'API pour créer/mettre à jour l'utilisateur avec l'entité particulier
			$updateResponse = $this->forward(
				'App\Controller\Api\UserApiController::update',
				['id' => $userId],
				['particulier' => ['ville_habituelle' => '', 'code_postal' => '']]
			);

			// Recharger les données utilisateur
			$userResponse = $this->forward('App\Controller\Api\UserApiController::show', ['id' => $userId]);
			$userData = json_decode($userResponse->getContent(), true);
			$user = $userData['data'];
		}

		// Calculer le nombre de jours depuis la création du compte
		$memberSince = 0;
		if (isset($user['date_creation_compte'])) {
			$dateCreation = new \DateTime($user['date_creation_compte']);
			$memberSince = $dateCreation->diff(new \DateTime())->days;
		}

		// Récupérer les annonces de l'utilisateur avec les informations d'acceptation
		$annoncesResponse = $this->forward('App\Controller\Api\AnnoncesApiController::getUserAnnonces', ['userId' => $userId]);
		$annoncesData = json_decode($annoncesResponse->getContent(), true);

		$annonces = [];
		$stats = [
			'total_annonces' => 0,
			'annonces_acceptees' => 0,
			'annonces_en_attente' => 0,
			'prestations_acceptees' => 0,
			'livraisons_total' => 0,
			'trajets_total' => 0
		];

		if ($annoncesData['status'] === 'success') {
			$annonces = $annoncesData['data'];
			$stats['total_annonces'] = count($annonces);

			foreach ($annonces as $annonce) {
				if ($annonce['type'] === 'prestation') {
					if ($annonce['acceptation']['est_acceptee']) {
						$stats['annonces_acceptees']++;
						$stats['prestations_acceptees']++;
					} else {
						$stats['annonces_en_attente']++;
					}
				} elseif ($annonce['type'] === 'livraison') {
					$stats['livraisons_total']++;
				} elseif ($annonce['type'] === 'trajet') {
					$stats['trajets_total']++;
				}
			}
		}

		return $this->render('dashboard/particulier.html.twig', [
			'user' => $user,
			'particulier' => $user['particulier'] ?? null,
			'member_since' => $memberSince,
			'annonces' => $annonces,
			'stats' => $stats,
		]);
	}

	#[Route('/particulier/profile/update', name: 'dashboard_particulier_update_profile', methods: ['POST'])]
	public function updateParticulierProfile(Request $request): JsonResponse
	{
		$session = $request->getSession();

		// Vérifier que l'utilisateur est connecté
		if (!$session->has('user_id')) {
			return $this->json([
				'status' => 'error',
				'message' => 'Non authentifié'
			], Response::HTTP_UNAUTHORIZED);
		}

		$userId = $session->get('user_id');

		// Récupérer les données du formulaire
		$email = $request->request->get('email');
		$nom = $request->request->get('nom');
		$prenom = $request->request->get('prenom');
		$dateNaissance = $request->request->get('date_naissance');
		$villeHabituelle = $request->request->get('ville_habituelle');
		$codePostal = $request->request->get('code_postal');

		// Valider les données requises
		if (empty($email) || empty($nom) || empty($prenom) || empty($dateNaissance)) {
			return $this->json([
				'status' => 'error',
				'message' => 'Tous les champs obligatoires doivent être remplis'
			], Response::HTTP_BAD_REQUEST);
		}

		try {
			// Préparer les données pour l'API
			$updateData = [
				'email' => $email,
				'nom' => $nom,
				'prenom' => $prenom,
				'date_naissance' => $dateNaissance,
				'particulier' => [
					'ville_habituelle' => $villeHabituelle ?? '',
					'code_postal' => $codePostal ?? ''
				]
			];

			// Créer une nouvelle request avec le JSON
			$jsonRequest = new Request([], [], [], [], [], [], json_encode($updateData));
			$jsonRequest->headers->set('Content-Type', 'application/json');

			// Mettre à jour via API
			$updateResponse = $this->forward(
				'App\Controller\Api\UserApiController::update',
				['id' => $userId],
				[],
				$jsonRequest
			);

			$updateResult = json_decode($updateResponse->getContent(), true);

			if ($updateResult['status'] === 'success') {
				return $this->json([
					'status' => 'success',
					'message' => 'Profil mis à jour avec succès',
					'data' => $updateResult['data']
				]);
			} else {
				return $this->json([
					'status' => 'error',
					'message' => $updateResult['message'] ?? 'Erreur lors de la mise à jour'
				], Response::HTTP_BAD_REQUEST);
			}
		} catch (\Exception $e) {
			return $this->json([
				'status' => 'error',
				'message' => 'Erreur lors de la mise à jour : ' . $e->getMessage()
			], Response::HTTP_INTERNAL_SERVER_ERROR);
		}
	}

	#[Route('/livreur', name: 'dashboard_livreur')]
	public function livreur(Request $request): Response
	{
		$session = $request->getSession();

		// Vérifier que l'utilisateur est connecté
		if (!$session->has('user_id')) {
			return $this->redirectToRoute('login_page');
		}

		$userId = $session->get('user_id');

		// Récupérer l'utilisateur via API
		$userResponse = $this->forward('App\Controller\Api\UserApiController::show', ['id' => $userId]);
		$userData = json_decode($userResponse->getContent(), true);

		if ($userData['status'] !== 'success') {
			$session->clear();
			return $this->redirectToRoute('login_page');
		}

		$user = $userData['data'];

		return $this->render('dashboard/livreur.html.twig', [
			'user' => $user,
			'livreur' => $user['livreur'] ?? null,
		]);
	}

	#[Route('/prestataire', name: 'dashboard_prestataire')]
	public function prestataire(Request $request): Response
	{
		$session = $request->getSession();

		// Vérifier que l'utilisateur est connecté
		if (!$session->has('user_id')) {
			return $this->redirectToRoute('login_page');
		}

		$userId = $session->get('user_id');

		// Récupérer l'utilisateur via API avec création auto de l'entité prestataire si nécessaire
		$userResponse = $this->forward(
			'App\Controller\Api\UserApiController::show',
			['id' => $userId],
			['create_prestataire' => 'true']
		);
		$userData = json_decode($userResponse->getContent(), true);

		if ($userData['status'] !== 'success') {
			$session->clear();
			return $this->redirectToRoute('login_page');
		}

		$user = $userData['data'];

		// Récupérer les annonces disponibles via API
		$annoncesResponse = $this->forward('App\Controller\Api\AnnoncesApiController::getAvailableForPrestataires', [], [], $request);
		$annoncesData = json_decode($annoncesResponse->getContent(), true);

		$annonces = [];
		if ($annoncesData['status'] === 'success') {
			$annonces = $annoncesData['data'];
		}

		return $this->render('dashboard/prestataire.html.twig', [
			'user' => $user,
			'prestataire' => $user['prestataire'] ?? null,
			'annonces' => $annonces,
			'total_annonces' => count($annonces)
		]);
	}

	#[Route('/commercant', name: 'dashboard_commercant')]
	public function commercant(Request $request): Response
	{
		$session = $request->getSession();

		// Vérifier que l'utilisateur est connecté
		if (!$session->has('user_id')) {
			return $this->redirectToRoute('login_page');
		}

		$userId = $session->get('user_id');

		// Récupérer l'utilisateur via API
		$userResponse = $this->forward('App\Controller\Api\UserApiController::show', ['id' => $userId]);
		$userData = json_decode($userResponse->getContent(), true);

		if ($userData['status'] !== 'success') {
			$session->clear();
			return $this->redirectToRoute('login_page');
		}

		$user = $userData['data'];

		return $this->render('dashboard/commercant.html.twig', [
			'user' => $user,
			'commercant' => $user['commercant'] ?? null,
		]);
	}

	#[Route('/admin', name: 'dashboard_admin')]
	public function admin(Request $request): Response
	{
		$session = $request->getSession();

		// Vérifier que l'utilisateur est connecté
		if (!$session->has('user_id')) {
			return $this->redirectToRoute('login_page');
		}

		$userId = $session->get('user_id');

		// Récupérer l'utilisateur via API
		$userResponse = $this->forward('App\Controller\Api\UserApiController::show', ['id' => $userId]);
		$userData = json_decode($userResponse->getContent(), true);

		if ($userData['status'] !== 'success') {
			$session->clear();
			return $this->redirectToRoute('login_page');
		}

		$user = $userData['data'];

		return $this->render('dashboard/admin.html.twig', [
			'user' => $user,
			'admin' => $user['admin'] ?? null,
		]);
	}

	#[Route('/update-password', name: 'update_password', methods: ['POST'])]
	public function updatePassword(Request $request): Response
	{
		$session = $request->getSession();

		// Vérifier que l'utilisateur est connecté
		if (!$session->has('user_id')) {
			return $this->json([
				'status' => 'error',
				'message' => 'Non authentifié'
			], Response::HTTP_UNAUTHORIZED);
		}

		$userId = $session->get('user_id');
		$currentPassword = $request->request->get('current_password');
		$newPassword = $request->request->get('new_password');
		$confirmPassword = $request->request->get('confirm_password');

		// Validation
		if (empty($currentPassword) || empty($newPassword) || empty($confirmPassword)) {
			return $this->json([
				'status' => 'error',
				'message' => 'Tous les champs sont obligatoires'
			], Response::HTTP_BAD_REQUEST);
		}

		if ($newPassword !== $confirmPassword) {
			return $this->json([
				'status' => 'error',
				'message' => 'Les mots de passe ne correspondent pas'
			], Response::HTTP_BAD_REQUEST);
		}

		if (strlen($newPassword) < 6) {
			return $this->json([
				'status' => 'error',
				'message' => 'Le mot de passe doit contenir au moins 6 caractères'
			], Response::HTTP_BAD_REQUEST);
		}

		try {
			// Récupérer l'utilisateur pour vérifier le mot de passe actuel
			$userResponse = $this->forward('App\Controller\Api\UserApiController::show', ['id' => $userId]);
			$userData = json_decode($userResponse->getContent(), true);

			if ($userData['status'] !== 'success') {
				return $this->json([
					'status' => 'error',
					'message' => 'Utilisateur non trouvé'
				], Response::HTTP_NOT_FOUND);
			}

			// Note: Pour la vérification du mot de passe actuel, nous aurions besoin d'une API spécifique
			// Pour l'instant, nous utilisons directement l'API de mise à jour
			$updateData = ['passwd' => $newPassword];

			// Créer une nouvelle request avec le JSON
			$jsonRequest = new Request([], [], [], [], [], [], json_encode($updateData));
			$jsonRequest->headers->set('Content-Type', 'application/json');

			$updateResponse = $this->forward(
				'App\Controller\Api\UserApiController::update',
				['id' => $userId],
				[],
				$jsonRequest
			);

			$updateResult = json_decode($updateResponse->getContent(), true);

			if ($updateResult['status'] === 'success') {
				return $this->json([
					'status' => 'success',
					'message' => 'Mot de passe mis à jour avec succès'
				]);
			} else {
				return $this->json([
					'status' => 'error',
					'message' => $updateResult['message'] ?? 'Erreur lors de la mise à jour'
				], Response::HTTP_BAD_REQUEST);
			}
		} catch (\Exception $e) {
			return $this->json([
				'status' => 'error',
				'message' => 'Erreur lors de la mise à jour : ' . $e->getMessage()
			], Response::HTTP_INTERNAL_SERVER_ERROR);
		}
	}

	#[Route('/prestataire/annonce/{id}', name: 'dashboard_prestataire_annonce_details')]
	public function prestataireAnnonceDetails(int $id, Request $request): Response
	{
		$session = $request->getSession();

		// Vérifier que l'utilisateur est connecté
		if (!$session->has('user_id')) {
			return $this->redirectToRoute('login_page');
		}

		$userId = $session->get('user_id');

		// Récupérer l'utilisateur via API
		$userResponse = $this->forward('App\Controller\Api\UserApiController::show', ['id' => $userId]);
		$userData = json_decode($userResponse->getContent(), true);

		if ($userData['status'] !== 'success') {
			$session->clear();
			return $this->redirectToRoute('login_page');
		}

		$user = $userData['data'];

		// Récupérer les détails de l'annonce via API
		$annonceResponse = $this->forward('App\Controller\Api\AnnoncesApiController::getAnnonceDetails', ['id' => $id]);
		$annonceData = json_decode($annonceResponse->getContent(), true);

		if ($annonceData['status'] !== 'success') {
			return $this->redirectToRoute('dashboard_prestataire');
		}

		$annonce = $annonceData['data'];

		return $this->render('dashboard/prestataire_annonce_details.html.twig', [
			'user' => $user,
			'prestataire' => $user['prestataire'] ?? null,
			'annonce' => $annonce
		]);
	}

	#[Route('/prestataire/annonce/{id}/accept', name: 'dashboard_prestataire_accept_annonce', methods: ['POST'])]
	public function prestataireAcceptAnnonce(int $id, Request $request, EntityManagerInterface $entityManager): JsonResponse
	{
		$session = $request->getSession();

		// Vérifier que l'utilisateur est connecté
		if (!$session->has('user_id')) {
			return $this->json(['status' => 'error', 'message' => 'Non authentifié'], Response::HTTP_UNAUTHORIZED);
		}

		$userId = $session->get('user_id');

		// Récupérer les données du formulaire
		$dateHeureRdv = $request->request->get('date_heure_rdv');
		$dureePrevu = $request->request->get('duree_prevu');

		if (!$dateHeureRdv || !$dureePrevu) {
			return $this->json([
				'status' => 'error',
				'message' => 'La date/heure de RDV et la durée prévue sont obligatoires'
			], Response::HTTP_BAD_REQUEST);
		}

		// Reproduire la logique de l'API directement ici pour éviter les problèmes de forward
		try {
			// EntityManager injecté en paramètre

			// Vérifier l'utilisateur et qu'il est prestataire
			$user = $entityManager->getRepository(\App\Entity\COMPTE::class)->find($userId);
			if (!$user || !$user->getPrestataire()) {
				return $this->json([
					'status' => 'error',
					'message' => 'Accès autorisé aux prestataires uniquement'
				], Response::HTTP_FORBIDDEN);
			}

			// Récupérer l'annonce prestataire
			$annoncePrestataire = $entityManager->getRepository(\App\Entity\ANNONCESPRESTATAIRE::class)->find($id);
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

			// Créer la prestation
			$prestation = new \App\Entity\PRESTATIONS();
			$prestation->setDateHeureRdv(new \DateTime($dateHeureRdv));

			// Pour la durée, créer un DateTime avec juste la partie time
			$dureeDateTime = \DateTime::createFromFormat('H:i', $dureePrevu);
			if (!$dureeDateTime) {
				$dureeDateTime = \DateTime::createFromFormat('H:i:s', $dureePrevu);
			}
			if (!$dureeDateTime) {
				$dureeDateTime = new \DateTime($dureePrevu);
			}

			$prestation->setDureePrevu($dureeDateTime);
			$prestation->setAnnoncePrestationParent($annoncePrestataire);

			$entityManager->persist($prestation);
			$entityManager->flush();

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

	#[Route('/particulier/gestion', name: 'dashboard_particulier_gestion')]
	public function gestionParticulier(Request $request): Response
	{
		$session = $request->getSession();

		// Vérifier que l'utilisateur est connecté
		if (!$session->has('user_id')) {
			return $this->redirectToRoute('login_page');
		}

		$userId = $session->get('user_id');

		// Récupérer l'utilisateur via API
		$userResponse = $this->forward('App\Controller\Api\UserApiController::show', ['id' => $userId]);
		$userData = json_decode($userResponse->getContent(), true);

		if ($userData['status'] !== 'success') {
			$session->clear();
			return $this->redirectToRoute('login_page');
		}

		$user = $userData['data'];

		// Récupérer les créations de l'utilisateur via APIs
		$lieuxResponse = $this->forward('App\Controller\Api\LieuxApiController::getByUser', ['userId' => $userId]);
		$lieuxData = json_decode($lieuxResponse->getContent(), true);
		$lieux = $lieuxData['status'] === 'success' ? $lieuxData['data'] : [];

		$colisResponse = $this->forward('App\Controller\Api\ColisApiController::getByUser', ['userId' => $userId]);
		$colisData = json_decode($colisResponse->getContent(), true);
		$colis = $colisData['status'] === 'success' ? $colisData['data'] : [];

		$typesResponse = $this->forward('App\Controller\Api\TypesPrestationApiController::getByUser', ['userId' => $userId]);
		$typesData = json_decode($typesResponse->getContent(), true);
		$typesPrestation = $typesData['status'] === 'success' ? $typesData['data'] : [];

		return $this->render('dashboard/particulier_gestion.html.twig', [
			'user' => $user,
			'particulier' => $user['particulier'] ?? null,
			'lieux' => $lieux,
			'colis' => $colis,
			'types_prestation' => $typesPrestation
		]);
	}
}
