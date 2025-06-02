<?php

namespace App\EventSubscriber;

use App\Entity\COMPTE;
use Lexik\Bundle\JWTAuthenticationBundle\Event\AuthenticationSuccessEvent;
use Lexik\Bundle\JWTAuthenticationBundle\Event\JWTAuthenticatedEvent;
use Lexik\Bundle\JWTAuthenticationBundle\Events;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\Cookie;

class JwtAuthenticatedSubscriber implements EventSubscriberInterface
{
	public static function getSubscribedEvents(): array
	{
		return [
			Events::AUTHENTICATION_SUCCESS => 'onAuthenticationSuccess',
			Events::JWT_AUTHENTICATED => 'onJWTAuthenticated',
		];
	}

	/**
	 * Ajoute les rôles et informations supplémentaires au payload JWT lors de l'authentification
	 */
	public function onAuthenticationSuccess(AuthenticationSuccessEvent $event): void
	{
		$data = $event->getData();
		$user = $event->getUser();
		$response = $event->getResponse();

		if (!$user || !$user instanceof COMPTE) {
			return;
		}

		// Ajouter des informations au payload
		$data['user'] = [
			'id' => $user->getId(),
			'email' => $user->getEmail(),
			'nom' => $user->getNom(),
			'prenom' => $user->getPrenom(),
			'roles' => $user->getRoles(),
			'isAdmin' => $user->getAdmin() !== null,
			'isCommercant' => $user->getCommercant() !== null,
			'isLivreur' => $user->getLivreur() !== null,
			'isPrestataire' => $user->getPrestataire() !== null,
			'isParticulier' => $user->getParticulier() !== null,
		];

		// Si un refresh token est présent dans la réponse
		if (isset($data['refresh_token'])) {
			$refreshToken = $data['refresh_token'];

			// Créer un cookie HTTP-only pour le refresh token
			$cookie = Cookie::create(
				'refresh_token',
				$refreshToken,
				time() + 2592000, // 30 jours
				'/',
				null,
				true,
				true,
				false,
				Cookie::SAMESITE_LAX
			);

			$response->headers->setCookie($cookie);
		}

		$event->setData($data);
	}

	/**
	 * Ajoute des informations supplémentaires lors de la validation du token
	 */
	public function onJWTAuthenticated(JWTAuthenticatedEvent $event): void
	{
		$token = $event->getToken();
		$payload = $event->getPayload();

		// Ajouter les informations de l'utilisateur aux attributs du token
		if (isset($payload['user'])) {
			$token->setAttribute('user', $payload['user']);
		}
	}
}
