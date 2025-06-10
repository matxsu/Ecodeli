<?php

namespace App\EventListener;

use App\Service\AuthService;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Routing\RouterInterface;

#[AsEventListener(event: KernelEvents::REQUEST, priority: 9)]
class AuthenticationListener
{
	private AuthService $authService;
	private RouterInterface $router;

	// Routes qui ne nécessitent pas d'authentification
	private array $publicRoutes = [
		'home',
		'login_page',
		'login_process',
		'_wdt',
		'_profiler',
		'_profiler_home',
		'_profiler_search',
		'_profiler_search_bar',
		'_profiler_search_results',
		'_profiler_router',
		'_profiler_exception',
		'_profiler_exception_css'
	];

	// Routes qui nécessitent d'être déconnecté
	private array $guestOnlyRoutes = [
		'login_page',
		'home' // sera redirigé vers dashboard_selection si connecté
	];

	public function __construct(AuthService $authService, RouterInterface $router)
	{
		$this->authService = $authService;
		$this->router = $router;
	}

	public function onKernelRequest(RequestEvent $event): void
	{
		if (!$event->isMainRequest()) {
			return;
		}

		$request = $event->getRequest();
		$routeName = $request->attributes->get('_route');

		// Ignorer les routes statiques et de développement
		if (!$routeName || str_starts_with($routeName, '_') || str_starts_with($request->getPathInfo(), '/assets/')) {
			return;
		}

		$isLoggedIn = $this->authService->isLoggedIn();

		// Si l'utilisateur est connecté et essaie d'accéder à une page réservée aux invités
		if ($isLoggedIn && in_array($routeName, $this->guestOnlyRoutes)) {
			if ($routeName === 'home') {
				// Rediriger vers dashboard/selection si connecté et sur la page d'accueil
				$response = new RedirectResponse($this->router->generate('dashboard_selection'));
				$event->setResponse($response);
				return;
			}
		}

		// Si l'utilisateur n'est pas connecté et essaie d'accéder à une page protégée
		if (!$isLoggedIn && !in_array($routeName, $this->publicRoutes)) {
			// Rediriger vers la page de connexion
			$response = new RedirectResponse($this->router->generate('login_page'));
			$event->setResponse($response);
			return;
		}
	}
}
