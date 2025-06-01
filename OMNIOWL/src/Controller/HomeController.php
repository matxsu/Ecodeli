<?php

namespace App\Controller;

use App\Repository\COMPTERepository;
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

	#[Route('/login-process', name: 'login_process', methods: ['POST'])]
	function loginProcess(Request $request, SessionInterface $session, COMPTERepository $compteRepository): Response
	{
		// Si l'utilisateur est déjà connecté, le rediriger
		if ($session->has('user')) {
			return $this->redirectToRoute('home');
		}

		// Récupérer les données du formulaire
		$email = $request->request->get('email');
		$password = $request->request->get('password');

		// Vérification des champs requis
		if (!$email || !$password) {
			// Ajouter un message flash d'erreur
			$this->addFlash('error', 'Email et mot de passe requis');

			return $this->render('home/login.html.twig', [
				'error' => 'Email et mot de passe requis',
			]);
		}

		// Rechercher l'utilisateur
		$compte = $compteRepository->findOneBy(['email' => $email]);

		if (!$compte) {
			// Ajouter un message flash d'erreur
			$this->addFlash('error', 'Email ou mot de passe incorrect');

			return $this->render('home/login.html.twig', [
				'error' => 'Email ou mot de passe incorrect',
			]);
		}

		// Vérifier le mot de passe
		if (!password_verify($password, $compte->getPasswdHash())) {
			// Ajouter un message flash d'erreur
			$this->addFlash('error', 'Email ou mot de passe incorrect');

			return $this->render('home/login.html.twig', [
				'error' => 'Email ou mot de passe incorrect',
			]);
		}

		// Création de la session utilisateur
		$userData = [
			'id' => $compte->getId(),
			'email' => $compte->getEmail(),
			'nom' => $compte->getNom(),
			'prenom' => $compte->getPrenom(),
			'isAdmin' => $compte->getAdmin() !== null,
			'isCommercant' => $compte->getCommercant() !== null,
			'isLivreur' => $compte->getLivreur() !== null,
			'isPrestataire' => $compte->getPrestataire() !== null,
			'isParticulier' => $compte->getParticulier() !== null,
			'roles' => $this->getUserRoles($compte)
		];

		$session->set('user', $userData);

		// Ajouter un message flash de succès
		$this->addFlash('success', 'Connexion réussie! Bienvenue ' . $compte->getPrenom() . ' ' . $compte->getNom());

		// Rediriger vers la page d'accueil
		return $this->redirectToRoute('home');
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

	// Récupérer les rôles d'un utilisateur
	private function getUserRoles($compte): array
	{
		$roles = ['ROLE_USER'];

		if ($compte->getAdmin() !== null) {
			$roles[] = 'ROLE_ADMIN';
		}

		if ($compte->getCommercant() !== null) {
			$roles[] = 'ROLE_COMMERCANT';
		}

		if ($compte->getLivreur() !== null) {
			$roles[] = 'ROLE_LIVREUR';
		}

		if ($compte->getPrestataire() !== null) {
			$roles[] = 'ROLE_PRESTATAIRE';
		}

		if ($compte->getParticulier() !== null) {
			$roles[] = 'ROLE_PARTICULIER';
		}

		return $roles;
	}
}
