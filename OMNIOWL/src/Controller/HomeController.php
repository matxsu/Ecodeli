<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Session\SessionInterface;
use Symfony\Component\Routing\Attribute\Route;

class HomeController extends AbstractController
{
	#[Route('/', name: 'home')]
	function index(SessionInterface $session): Response
	{
		// Rediriger l'utilisateur connecté vers son tableau de bord
		if ($session->has('user')) {
			$user = $session->get('user');

			// Rediriger selon le type de compte
			if ($user['isAdmin']) {
				return $this->redirectToRoute('admin_dashboard');
			} elseif ($user['isCommercant']) {
				return $this->redirectToRoute('commercant_dashboard');
			} elseif ($user['isLivreur']) {
				return $this->redirectToRoute('livreur_dashboard');
			} elseif ($user['isPrestataire']) {
				return $this->redirectToRoute('prestataire_dashboard');
			} elseif ($user['isParticulier']) {
				return $this->redirectToRoute('particulier_dashboard');
			}
		}

		return $this->render('home/index.html.twig', [
			'controller_name' => 'HomeController',
		]);
	}

	#[Route('/login', name: 'login')]
	function login(Request $request, SessionInterface $session): Response
	{
		// Si l'utilisateur est déjà connecté, le rediriger
		if ($session->has('user')) {
			return $this->redirectToRoute('home');
		}

		return $this->render('home/login.html.twig', [
			'controller_name' => 'HomeController',
		]);
	}

	#[Route('/register', name: 'register')]
	function register(SessionInterface $session): Response
	{
		// Si l'utilisateur est déjà connecté, le rediriger
		if ($session->has('user')) {
			return $this->redirectToRoute('home');
		}

		return $this->render('home/register.html.twig', [
			'controller_name' => 'HomeController',
		]);
	}

	#[Route('/logout', name: 'logout')]
	function logout(SessionInterface $session): Response
	{
		// Déconnecter l'utilisateur
		$session->remove('user');

		return $this->redirectToRoute('home');
	}
}
