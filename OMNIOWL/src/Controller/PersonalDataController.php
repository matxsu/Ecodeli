<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/dashboard/mes-donnees')]
class PersonalDataController extends AbstractController
{
	#[Route('', name: 'personal_data_dashboard')]
	public function index(Request $request): Response
	{
		$session = $request->getSession();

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

		// Récupérer les statistiques via API
		$statsResponse = $this->forward('App\Controller\Api\UserApiController::getStats', ['id' => $userId]);
		$statsData = json_decode($statsResponse->getContent(), true);
		$stats = $statsData['status'] === 'success' ? $statsData['data'] : [
			'total_lieux' => 0,
			'total_types' => 0,
			'total_colis' => 0,
			'total_annonces' => 0
		];

		// Récupérer mes lieux via API
		$lieuxResponse = $this->forward('App\Controller\Api\LieuxApiController::index', [], ['user_id' => $userId]);
		$lieuxData = json_decode($lieuxResponse->getContent(), true);
		$mesLieux = $lieuxData['status'] === 'success' ? $lieuxData['data'] : [];

		// Récupérer mes types de prestation via API
		$typesResponse = $this->forward('App\Controller\Api\TypesPrestationApiController::list', [], ['user_id' => $userId]);
		$typesData = json_decode($typesResponse->getContent(), true);
		$mesTypesPrestation = $typesData['status'] === 'success' ? $typesData['data'] : [];

		// Récupérer mes colis via API
		$colisResponse = $this->forward('App\Controller\Api\ColisPersonalApiController::list');
		$colisData = json_decode($colisResponse->getContent(), true);
		$mesColis = $colisData['status'] === 'success' ? $colisData['data'] : [];

		return $this->render('dashboard/personal_data.html.twig', [
			'user' => $user,
			'mes_lieux' => $mesLieux,
			'mes_types_prestation' => $mesTypesPrestation,
			'mes_colis' => $mesColis,
			'stats' => $stats,
		]);
	}

	#[Route('/lieux', name: 'personal_data_lieux')]
	public function lieux(Request $request): Response
	{
		$session = $request->getSession();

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

		// Récupérer les lieux de l'utilisateur avec statistiques via API
		$lieuxStatsResponse = $this->forward('App\Controller\Api\LieuxApiController::withStats');
		$lieuxStatsData = json_decode($lieuxStatsResponse->getContent(), true);
		$lieuxWithStats = $lieuxStatsData['status'] === 'success' ? $lieuxStatsData['data'] : [];

		return $this->render('dashboard/personal_data_lieux.html.twig', [
			'user' => $user,
			'lieux_with_stats' => $lieuxWithStats,
		]);
	}

	#[Route('/types-prestation', name: 'personal_data_types')]
	public function typesPrestation(Request $request): Response
	{
		$session = $request->getSession();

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

		// Récupérer les types de prestations de l'utilisateur avec statistiques via API
		$typesResponse = $this->forward('App\Controller\Api\TypesPrestationApiController::list', [], ['user_id' => $userId]);
		$typesData = json_decode($typesResponse->getContent(), true);
		$typesWithStats = $typesData['status'] === 'success' ? $typesData['data'] : [];

		return $this->render('dashboard/personal_data_types.html.twig', [
			'user' => $user,
			'types_with_stats' => $typesWithStats,
		]);
	}

	#[Route('/colis', name: 'personal_data_colis')]
	public function colis(Request $request): Response
	{
		$session = $request->getSession();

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

		// Récupérer les colis de l'utilisateur avec statistiques via API
		$colisStatsResponse = $this->forward('App\Controller\Api\ColisPersonalApiController::withStats');
		$colisStatsData = json_decode($colisStatsResponse->getContent(), true);
		$colisWithStats = $colisStatsData['status'] === 'success' ? $colisStatsData['data'] : [];

		return $this->render('dashboard/personal_data_colis.html.twig', [
			'user' => $user,
			'colis_with_stats' => $colisWithStats,
		]);
	}
}
