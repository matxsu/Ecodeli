<?php

namespace App\Controller\Api;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

#[Route('/api')]
class ApiDocController extends AbstractController
{
	private $urlGenerator;

	public function __construct(UrlGeneratorInterface $urlGenerator)
	{
		$this->urlGenerator = $urlGenerator;
	}

	#[Route('', name: 'api_index', methods: ['GET'])]
	public function index(): JsonResponse
	{
		$apiEndpoints = [
			'users' => [
				'get_all' => $this->urlGenerator->generate('api_users_index', [], UrlGeneratorInterface::ABSOLUTE_URL),
				'get_one' => $this->urlGenerator->generate('api_users_show', ['id' => '{id}'], UrlGeneratorInterface::ABSOLUTE_URL),
				'create' => $this->urlGenerator->generate('api_users_create', [], UrlGeneratorInterface::ABSOLUTE_URL),
				'update' => $this->urlGenerator->generate('api_users_update', ['id' => '{id}'], UrlGeneratorInterface::ABSOLUTE_URL),
				'delete' => $this->urlGenerator->generate('api_users_delete', ['id' => '{id}'], UrlGeneratorInterface::ABSOLUTE_URL),
			],
			'annonces' => [
				'get_all' => $this->urlGenerator->generate('api_annonces_index', [], UrlGeneratorInterface::ABSOLUTE_URL),
				'get_one' => $this->urlGenerator->generate('api_annonces_show', ['id' => '{id}'], UrlGeneratorInterface::ABSOLUTE_URL),
				'get_all_livraisons' => $this->urlGenerator->generate('api_annonces_livraisons_index', [], UrlGeneratorInterface::ABSOLUTE_URL),
				'get_all_prestataires' => $this->urlGenerator->generate('api_annonces_prestataires_index', [], UrlGeneratorInterface::ABSOLUTE_URL),
				'get_all_trajets' => $this->urlGenerator->generate('api_annonces_trajets_index', [], UrlGeneratorInterface::ABSOLUTE_URL),
				'create_livraison' => $this->urlGenerator->generate('api_annonces_livraisons_create', [], UrlGeneratorInterface::ABSOLUTE_URL),
				'create_prestataire' => $this->urlGenerator->generate('api_annonces_prestataires_create', [], UrlGeneratorInterface::ABSOLUTE_URL),
				'create_trajet' => $this->urlGenerator->generate('api_annonces_trajets_create', [], UrlGeneratorInterface::ABSOLUTE_URL),
				'delete' => $this->urlGenerator->generate('api_annonces_delete', ['id' => '{id}'], UrlGeneratorInterface::ABSOLUTE_URL),
			],
			'livraisons' => [
				'get_all' => $this->urlGenerator->generate('api_livraisons_index', [], UrlGeneratorInterface::ABSOLUTE_URL),
				'get_one' => $this->urlGenerator->generate('api_livraisons_show', ['id' => '{id}'], UrlGeneratorInterface::ABSOLUTE_URL),
				'create' => $this->urlGenerator->generate('api_livraisons_create', [], UrlGeneratorInterface::ABSOLUTE_URL),
				'update_status' => $this->urlGenerator->generate('api_livraisons_update_status', ['id' => '{id}'], UrlGeneratorInterface::ABSOLUTE_URL),
				'delete' => $this->urlGenerator->generate('api_livraisons_delete', ['id' => '{id}'], UrlGeneratorInterface::ABSOLUTE_URL),
				'get_by_livreur' => $this->urlGenerator->generate('api_livraisons_by_livreur', ['livreur_id' => '{livreur_id}'], UrlGeneratorInterface::ABSOLUTE_URL),
			],
			'documentation' => '/docs/api_documentation.md',
		];

		return $this->json([
			'status' => 'success',
			'message' => 'Welcome to the OMNIOWL API',
			'version' => '1.0.0',
			'endpoints' => $apiEndpoints,
		], Response::HTTP_OK);
	}

	#[Route('/health', name: 'api_health', methods: ['GET'])]
	public function health(): JsonResponse
	{
		return $this->json([
			'status' => 'success',
			'message' => 'API is healthy and running',
			'timestamp' => date('Y-m-d H:i:s'),
			'version' => '1.0.0',
			'server' => $_SERVER['SERVER_NAME'] ?? 'localhost',
		], Response::HTTP_OK);
	}
}
