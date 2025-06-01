<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Session\SessionInterface;
use Symfony\Component\Routing\Attribute\Route;

class DashboardController extends AbstractController
{
	/**
	 * Vérifier si l'utilisateur a le rôle requis
	 */
	private function checkRole(SessionInterface $session, string $role): bool
	{
		if (!$session->has('user')) {
			return false;
		}

		$user = $session->get('user');
		return in_array($role, $user['roles']);
	}

	#[Route('/dashboard/admin', name: 'admin_dashboard')]
	public function adminDashboard(SessionInterface $session): Response
	{
		if (!$this->checkRole($session, 'ROLE_ADMIN')) {
			return $this->redirectToRoute('home');
		}

		return $this->render('dashboard/admin.html.twig', [
			'user' => $session->get('user'),
		]);
	}

	#[Route('/dashboard/particulier', name: 'particulier_dashboard')]
	public function particulierDashboard(SessionInterface $session): Response
	{
		if (!$this->checkRole($session, 'ROLE_PARTICULIER')) {
			return $this->redirectToRoute('home');
		}

		return $this->render('dashboard/particulier.html.twig', [
			'user' => $session->get('user'),
		]);
	}

	#[Route('/dashboard/commercant', name: 'commercant_dashboard')]
	public function commercantDashboard(SessionInterface $session): Response
	{
		if (!$this->checkRole($session, 'ROLE_COMMERCANT')) {
			return $this->redirectToRoute('home');
		}

		return $this->render('dashboard/commercant.html.twig', [
			'user' => $session->get('user'),
		]);
	}

	#[Route('/dashboard/livreur', name: 'livreur_dashboard')]
	public function livreurDashboard(SessionInterface $session): Response
	{
		if (!$this->checkRole($session, 'ROLE_LIVREUR')) {
			return $this->redirectToRoute('home');
		}

		return $this->render('dashboard/livreur.html.twig', [
			'user' => $session->get('user'),
		]);
	}

	#[Route('/dashboard/prestataire', name: 'prestataire_dashboard')]
	public function prestataireDashboard(SessionInterface $session): Response
	{
		if (!$this->checkRole($session, 'ROLE_PRESTATAIRE')) {
			return $this->redirectToRoute('home');
		}

		return $this->render('dashboard/prestataire.html.twig', [
			'user' => $session->get('user'),
		]);
	}

	#[Route('/profil', name: 'user_profile')]
	public function userProfile(SessionInterface $session): Response
	{
		if (!$session->has('user')) {
			return $this->redirectToRoute('login');
		}

		return $this->render('dashboard/profile.html.twig', [
			'user' => $session->get('user'),
		]);
	}

	#[Route('/demande-role', name: 'request_role')]
	public function requestRoleForm(SessionInterface $session): Response
	{
		if (!$session->has('user')) {
			return $this->redirectToRoute('login');
		}

		$user = $session->get('user');

		// Vérifier si l'utilisateur est un particulier (seul type pouvant demander d'autres rôles)
		if (!in_array('ROLE_PARTICULIER', $user['roles'])) {
			return $this->redirectToRoute('user_profile');
		}

		return $this->render('dashboard/request_role.html.twig', [
			'user' => $user,
			'canBecomePrestataire' => !in_array('ROLE_PRESTATAIRE', $user['roles']),
			'canBecomeLivreur' => !in_array('ROLE_LIVREUR', $user['roles']),
		]);
	}
}
