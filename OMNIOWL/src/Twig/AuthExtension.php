<?php

namespace App\Twig;

use App\Service\AuthService;
use Twig\Extension\AbstractExtension;
use Twig\Extension\GlobalsInterface;

class AuthExtension extends AbstractExtension implements GlobalsInterface
{
	private AuthService $authService;

	public function __construct(AuthService $authService)
	{
		$this->authService = $authService;
	}

	public function getGlobals(): array
	{
		return [
			'auth' => [
				'is_logged_in' => $this->authService->isLoggedIn(),
				'user' => $this->authService->getUserData(),
			]
		];
	}
}
