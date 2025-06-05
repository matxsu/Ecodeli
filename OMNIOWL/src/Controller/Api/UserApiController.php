<?php

namespace App\Controller\Api;

use App\Entity\COMPTE;
use App\Repository\COMPTERepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Serializer\SerializerInterface;
use Doctrine\ORM\EntityManagerInterface;

#[Route('/api/users')]
class UserApiController extends AbstractController
{
	private $serializer;
	private $entityManager;
	private $compteRepository;

	public function __construct(
		SerializerInterface $serializer,
		EntityManagerInterface $entityManager,
		COMPTERepository $compteRepository
	) {
		$this->serializer = $serializer;
		$this->entityManager = $entityManager;
		$this->compteRepository = $compteRepository;
	}

	#[Route('', name: 'api_users_index', methods: ['GET'])]
	public function index(): JsonResponse
	{
		$users = $this->compteRepository->findAll();

		return $this->json([
			'status' => 'success',
			'data' => $users,
		], Response::HTTP_OK, [], ['groups' => 'user:read']);
	}

	#[Route('/{id}', name: 'api_users_show', methods: ['GET'])]
	public function show(int $id): JsonResponse
	{
		$user = $this->compteRepository->find($id);

		if (!$user) {
			return $this->json([
				'status' => 'error',
				'message' => 'User not found',
			], Response::HTTP_NOT_FOUND);
		}

		// Determine available dashboard types based on database entities
		$availableDashboards = [
			'particulier' => $user->getParticulier() !== null,
			'livreur' => $user->getLivreur() !== null,
			'prestataire' => $user->getPrestataire() !== null,
			'commercant' => $user->getCommercant() !== null,
			'admin' => $user->getAdmin() !== null
		];

		// If no specific types found, default to particulier
		if (!array_filter($availableDashboards)) {
			$availableDashboards['particulier'] = true;
		}

		// Create enhanced user data
		$userData = [
			'id' => $user->getId(),
			'email' => $user->getEmail(),
			'nom' => $user->getNom(),
			'prenom' => $user->getPrenom(),
			'date_naissance' => $user->getDateNaissance()?->format('Y-m-d'),
			'date_creation_compte' => $user->getDateCreationCompte()?->format('Y-m-d H:i:s'),
			'available_dashboards' => $availableDashboards,
			'available_types' => array_keys(array_filter($availableDashboards))
		];

		return $this->json([
			'status' => 'success',
			'data' => $userData,
		], Response::HTTP_OK);
	}

	#[Route('', name: 'api_users_create', methods: ['POST'])]
	public function create(Request $request): JsonResponse
	{
		$data = json_decode($request->getContent(), true);

		// Validate required fields
		if (
			!isset($data['email']) || !isset($data['nom']) || !isset($data['prenom']) ||
			!isset($data['date_naissance']) || !isset($data['passwd'])
		) {
			return $this->json([
				'status' => 'error',
				'message' => 'Missing required fields',
			], Response::HTTP_BAD_REQUEST);
		}

		try {
			$user = new COMPTE();
			$user->setEmail($data['email']);
			$user->setNom($data['nom']);
			$user->setPrenom($data['prenom']);
			$user->setDateNaissance(new \DateTime($data['date_naissance']));
			$user->setPasswdHash(password_hash($data['passwd'], PASSWORD_DEFAULT));
			$user->setDateCreationCompte(new \DateTimeImmutable());

			$this->entityManager->persist($user);
			$this->entityManager->flush();

			return $this->json([
				'status' => 'success',
				'message' => 'User created successfully',
				'data' => $user,
			], Response::HTTP_CREATED, [], ['groups' => 'user:read']);
		} catch (\Exception $e) {
			return $this->json([
				'status' => 'error',
				'message' => 'Error creating user: ' . $e->getMessage(),
			], Response::HTTP_INTERNAL_SERVER_ERROR);
		}
	}

	#[Route('/{id}', name: 'api_users_update', methods: ['PUT'])]
	public function update(int $id, Request $request): JsonResponse
	{
		$user = $this->compteRepository->find($id);

		if (!$user) {
			return $this->json([
				'status' => 'error',
				'message' => 'User not found',
			], Response::HTTP_NOT_FOUND);
		}

		$data = json_decode($request->getContent(), true);

		try {
			// Update only provided fields
			if (isset($data['email'])) {
				$user->setEmail($data['email']);
			}

			if (isset($data['nom'])) {
				$user->setNom($data['nom']);
			}

			if (isset($data['prenom'])) {
				$user->setPrenom($data['prenom']);
			}

			if (isset($data['date_naissance'])) {
				$user->setDateNaissance(new \DateTime($data['date_naissance']));
			}

			if (isset($data['passwd'])) {
				$user->setPasswdHash(password_hash($data['passwd'], PASSWORD_DEFAULT));
			}

			$this->entityManager->flush();

			return $this->json([
				'status' => 'success',
				'message' => 'User updated successfully',
				'data' => $user,
			], Response::HTTP_OK, [], ['groups' => 'user:read']);
		} catch (\Exception $e) {
			return $this->json([
				'status' => 'error',
				'message' => 'Error updating user: ' . $e->getMessage(),
			], Response::HTTP_INTERNAL_SERVER_ERROR);
		}
	}

	#[Route('/{id}', name: 'api_users_delete', methods: ['DELETE'])]
	public function delete(int $id): JsonResponse
	{
		$user = $this->compteRepository->find($id);

		if (!$user) {
			return $this->json([
				'status' => 'error',
				'message' => 'User not found',
			], Response::HTTP_NOT_FOUND);
		}

		$this->entityManager->remove($user);
		$this->entityManager->flush();

		return $this->json([
			'status' => 'success',
			'message' => 'User deleted successfully',
		], Response::HTTP_OK);
	}
}
