<?php

namespace App\Service;

use Symfony\Component\HttpFoundation\RequestStack;

class AuthService
{
	private RequestStack $requestStack;

	public function __construct(RequestStack $requestStack)
	{
		$this->requestStack = $requestStack;
	}

	/**
	 * Vérifie si un utilisateur est connecté
	 */
	public function isLoggedIn(): bool
	{
		$session = $this->requestStack->getSession();
		return $session->has('user_id');
	}

	/**
	 * Récupère l'ID de l'utilisateur connecté
	 */
	public function getUserId(): ?int
	{
		$session = $this->requestStack->getSession();
		return $session->get('user_id');
	}

	/**
	 * Récupère l'email de l'utilisateur connecté
	 */
	public function getUserEmail(): ?string
	{
		$session = $this->requestStack->getSession();
		return $session->get('user_email');
	}

	/**
	 * Récupère le nom complet de l'utilisateur connecté
	 */
	public function getUserName(): ?string
	{
		$session = $this->requestStack->getSession();
		return $session->get('user_name');
	}

	/**
	 * Récupère les types de dashboard disponibles pour l'utilisateur
	 */
	public function getUserAvailableTypes(): array
	{
		$session = $this->requestStack->getSession();
		return $session->get('user_available_types', []);
	}

	/**
	 * Récupère toutes les informations utilisateur
	 */
	public function getUserData(): array
	{
		if (!$this->isLoggedIn()) {
			return [];
		}

		return [
			'id' => $this->getUserId(),
			'email' => $this->getUserEmail(),
			'name' => $this->getUserName(),
			'available_types' => $this->getUserAvailableTypes()
		];
	}

	/**
	 * Déconnecte l'utilisateur
	 */
	public function logout(): void
	{
		$session = $this->requestStack->getSession();
		$session->clear();
	}

	/**
	 * Vérifie si l'utilisateur a accès à un type de dashboard spécifique
	 */
	public function hasAccess(string $type): bool
	{
		$availableTypes = $this->getUserAvailableTypes();
		return in_array($type, $availableTypes);
	}
}
