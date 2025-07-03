<?php

namespace App\Controller\Api;

use App\Entity\TYPESPRESTATION;
use App\Entity\COMPTE;
use App\Repository\TYPESPRESTATIONRepository;
use App\Service\ApiLoggerService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api/types-prestation')]
class TypesPrestationApiController extends AbstractController
{
	private EntityManagerInterface $entityManager;
	private TYPESPRESTATIONRepository $typesRepository;
	private ApiLoggerService $apiLogger;

	public function __construct(
		EntityManagerInterface $entityManager,
		TYPESPRESTATIONRepository $typesRepository,
		ApiLoggerService $apiLogger
	) {
		$this->entityManager = $entityManager;
		$this->typesRepository = $typesRepository;
		$this->apiLogger = $apiLogger;
	}

	#[Route('', name: 'api_types_prestation_list', methods: ['GET'])]
	public function list(Request $request): JsonResponse
	{
		$session = $request->getSession();
		$isAuthenticated = $session->has('user_id');
		$userId = $isAuthenticated ? $session->get('user_id') : null;

		try {
			$requestUserId = $request->query->get('user_id');
			$page = max(1, (int) $request->query->get('page', 1));
			$limit = min(100, max(1, (int) $request->query->get('limit', 50)));
			$offset = ($page - 1) * $limit;

			// Si un user_id est spécifié dans la requête ET que l'utilisateur est authentifié
			if ($requestUserId && $isAuthenticated) {
				// Récupérer les types de prestation de l'utilisateur avec stats
				$user = $this->entityManager->getRepository(COMPTE::class)->find($requestUserId);
				if (!$user) {
					return $this->json(['status' => 'error', 'message' => 'Utilisateur non trouvé'], Response::HTTP_NOT_FOUND);
				}

				$qb = $this->entityManager->createQueryBuilder();
				$typesWithStats = $qb->select('tp.id, tp.nom, tp.description, COUNT(ap.id) as usage_count')
					->from(TYPESPRESTATION::class, 'tp')
					->leftJoin('App\Entity\ANNONCESPRESTATAIRE', 'ap', 'WITH', 'ap.type_presta = tp.id')
					->where('tp.compte_submit = :user')
					->setParameter('user', $user)
					->groupBy('tp.id')
					->orderBy('usage_count', 'DESC')
					->addOrderBy('tp.nom', 'ASC')
					->setFirstResult($offset)
					->setMaxResults($limit)
					->getQuery()
					->getResult();

				$total = $this->typesRepository->count(['compte_submit' => $user]);

				return $this->json([
					'status' => 'success',
					'data' => $typesWithStats,
					'pagination' => [
						'page' => $page,
						'limit' => $limit,
						'total' => $total
					],
					'user_specific' => true,
					'user_id' => $requestUserId
				]);
			} else {
				// Récupérer tous les types (accès public)
				// Récupérer tous les types
				$types = $this->typesRepository->findBy([], ['nom' => 'ASC'], $limit, $offset);
				$total = $this->typesRepository->count([]);

				$typesData = [];
				foreach ($types as $type) {
					$typesData[] = [
						'id' => $type->getId(),
						'nom' => $type->getNom(),
						'description' => $type->getDescription(),
					];
				}

				return $this->json([
					'status' => 'success',
					'data' => $typesData,
					'pagination' => [
						'page' => $page,
						'limit' => $limit,
						'total' => $total
					],
					'public_access' => true,
					'authenticated' => $isAuthenticated
				]);
			}
		} catch (\Exception $e) {
			return $this->json([
				'status' => 'error',
				'message' => 'Erreur lors de la récupération : ' . $e->getMessage()
			], Response::HTTP_INTERNAL_SERVER_ERROR);
		}
	}

	/**
	 * Route publique pour récupérer tous les types de prestation (sans authentification)
	 * Utilisée pour les tests de connectivité
	 */
	#[Route('/public', name: 'api_types_prestation_public', methods: ['GET'])]
	public function publicList(Request $request): JsonResponse
	{
		try {
			$page = max(1, (int) $request->query->get('page', 1));
			$limit = min(100, max(1, (int) $request->query->get('limit', 50)));
			$offset = ($page - 1) * $limit;

			// Récupérer tous les types (accès public)
			$types = $this->typesRepository->findBy([], ['nom' => 'ASC'], $limit, $offset);
			$total = $this->typesRepository->count([]);

			$typesData = [];
			foreach ($types as $type) {
				$typesData[] = [
					'id' => $type->getId(),
					'nom' => $type->getNom(),
					'description' => $type->getDescription(),
				];
			}

			return $this->json([
				'status' => 'success',
				'message' => 'Liste publique des types de prestation',
				'data' => $typesData,
				'pagination' => [
					'page' => $page,
					'limit' => $limit,
					'total' => $total
				],
				'public_access' => true,
				'no_auth_required' => true
			]);
		} catch (\Exception $e) {
			return $this->json([
				'status' => 'error',
				'message' => 'Erreur lors de la récupération : ' . $e->getMessage()
			], Response::HTTP_INTERNAL_SERVER_ERROR);
		}
	}

	#[Route('/{id}', name: 'api_types_prestation_show', methods: ['GET'])]
	public function show(int $id, Request $request): JsonResponse
	{
		$session = $request->getSession();

		if (!$session->has('user_id')) {
			return $this->json(['status' => 'error', 'message' => 'Non authentifié'], Response::HTTP_UNAUTHORIZED);
		}

		$type = $this->typesRepository->find($id);

		if (!$type) {
			return $this->json([
				'status' => 'error',
				'message' => 'Type de prestation non trouvé'
			], Response::HTTP_NOT_FOUND);
		}

		return $this->json([
			'status' => 'success',
			'data' => [
				'id' => $type->getId(),
				'nom' => $type->getNom(),
				'description' => $type->getDescription(),
			]
		]);
	}

	#[Route('', name: 'api_types_prestation_create', methods: ['POST'])]
	public function create(Request $request): JsonResponse
	{
		$session = $request->getSession();

		if (!$session->has('user_id')) {
			return $this->json(['status' => 'error', 'message' => 'Non authentifié'], Response::HTTP_UNAUTHORIZED);
		}

		$userId = $session->get('user_id');
		$user = $this->entityManager->getRepository(COMPTE::class)->find($userId);

		if (!$user) {
			return $this->json(['status' => 'error', 'message' => 'Utilisateur non trouvé'], Response::HTTP_NOT_FOUND);
		}

		// Récupérer les données depuis JSON ou formulaire
		$data = json_decode($request->getContent(), true);
		if (!$data) {
			// Fallback vers les données de formulaire
			$nom = $request->request->get('nom');
			$description = $request->request->get('description');
		} else {
			$nom = $data['nom'] ?? null;
			$description = $data['description'] ?? null;
		}

		// Validation
		if (empty($nom) || empty($description)) {
			return $this->json([
				'status' => 'error',
				'message' => 'Le nom et la description sont obligatoires'
			], Response::HTTP_BAD_REQUEST);
		}

		// Vérifier si le type existe déjà
		$existingType = $this->typesRepository->findOneBy(['nom' => $nom]);
		if ($existingType) {
			return $this->json([
				'status' => 'error',
				'message' => 'Un type de prestation avec ce nom existe déjà'
			], Response::HTTP_BAD_REQUEST);
		}

		try {
			$type = new TYPESPRESTATION();
			$type->setNom($nom);
			$type->setDescription($description);
			$type->setCompteSubmit($user);

			$this->entityManager->persist($type);
			$this->entityManager->flush();

			// Logger la création
			$this->apiLogger->logCreate('TYPESPRESTATION', $type->getId(), $user, [
				'nom' => $type->getNom(),
				'description' => $type->getDescription()
			]);

			return $this->json([
				'status' => 'success',
				'message' => 'Type de prestation créé avec succès',
				'data' => [
					'id' => $type->getId(),
					'nom' => $type->getNom(),
					'description' => $type->getDescription(),
				]
			], Response::HTTP_CREATED);
		} catch (\Exception $e) {
			return $this->json([
				'status' => 'error',
				'message' => 'Erreur lors de la création : ' . $e->getMessage()
			], Response::HTTP_INTERNAL_SERVER_ERROR);
		}
	}

	#[Route('/{id}', name: 'api_types_prestation_update', methods: ['PUT'])]
	public function update(int $id, Request $request): JsonResponse
	{
		$session = $request->getSession();

		if (!$session->has('user_id')) {
			return $this->json(['status' => 'error', 'message' => 'Non authentifié'], Response::HTTP_UNAUTHORIZED);
		}

		$userId = $session->get('user_id');
		$user = $this->entityManager->getRepository(COMPTE::class)->find($userId);

		if (!$user) {
			return $this->json(['status' => 'error', 'message' => 'Utilisateur non trouvé'], Response::HTTP_NOT_FOUND);
		}

		$type = $this->typesRepository->find($id);

		if (!$type) {
			return $this->json([
				'status' => 'error',
				'message' => 'Type de prestation non trouvé'
			], Response::HTTP_NOT_FOUND);
		}

		// Vérifier que l'utilisateur est propriétaire du type
		if ($type->getCompteSubmit()->getId() !== $userId) {
			return $this->json([
				'status' => 'error',
				'message' => 'Vous n\'êtes pas autorisé à modifier ce type de prestation'
			], Response::HTTP_FORBIDDEN);
		}

		// Récupérer les données depuis JSON ou formulaire
		$data = json_decode($request->getContent(), true);
		if (!$data) {
			// Fallback vers les données de formulaire
			$nom = $request->request->get('nom');
			$description = $request->request->get('description');
		} else {
			$nom = $data['nom'] ?? null;
			$description = $data['description'] ?? null;
		}

		// Validation
		if (empty($nom) || empty($description)) {
			return $this->json([
				'status' => 'error',
				'message' => 'Le nom et la description sont obligatoires'
			], Response::HTTP_BAD_REQUEST);
		}

		// Vérifier si le nom existe déjà (sauf pour ce type)
		$existingType = $this->typesRepository->createQueryBuilder('t')
			->where('t.nom = :nom')
			->andWhere('t.id != :id')
			->setParameter('nom', $nom)
			->setParameter('id', $id)
			->getQuery()
			->getOneOrNullResult();

		if ($existingType) {
			return $this->json([
				'status' => 'error',
				'message' => 'Un autre type de prestation avec ce nom existe déjà'
			], Response::HTTP_BAD_REQUEST);
		}

		try {
			// Sauvegarder les anciennes valeurs pour le logging
			$oldData = [
				'nom' => $type->getNom(),
				'description' => $type->getDescription()
			];

			$type->setNom($nom);
			$type->setDescription($description);

			$this->entityManager->flush();

			// Logger la modification
			$this->apiLogger->logUpdate('TYPESPRESTATION', $type->getId(), $user, $oldData, [
				'nom' => $type->getNom(),
				'description' => $type->getDescription()
			]);

			return $this->json([
				'status' => 'success',
				'message' => 'Type de prestation modifié avec succès',
				'data' => [
					'id' => $type->getId(),
					'nom' => $type->getNom(),
					'description' => $type->getDescription(),
				]
			]);
		} catch (\Exception $e) {
			return $this->json([
				'status' => 'error',
				'message' => 'Erreur lors de la modification : ' . $e->getMessage()
			], Response::HTTP_INTERNAL_SERVER_ERROR);
		}
	}

	#[Route('/{id}', name: 'api_types_prestation_delete', methods: ['DELETE'])]
	public function delete(int $id, Request $request): JsonResponse
	{
		$session = $request->getSession();

		if (!$session->has('user_id')) {
			return $this->json(['status' => 'error', 'message' => 'Non authentifié'], Response::HTTP_UNAUTHORIZED);
		}

		$userId = $session->get('user_id');
		$user = $this->entityManager->getRepository(COMPTE::class)->find($userId);

		if (!$user) {
			return $this->json(['status' => 'error', 'message' => 'Utilisateur non trouvé'], Response::HTTP_NOT_FOUND);
		}

		$type = $this->typesRepository->find($id);

		if (!$type) {
			return $this->json([
				'status' => 'error',
				'message' => 'Type de prestation non trouvé'
			], Response::HTTP_NOT_FOUND);
		}

		try {
			// Vérifier si le type est utilisé dans des annonces de prestation
			$annoncesCount = $this->entityManager->createQuery(
				'SELECT COUNT(ap) FROM App\Entity\ANNONCESPRESTATAIRE ap WHERE ap.type_presta = :type'
			)->setParameter('type', $type)->getSingleScalarResult();

			if ($annoncesCount > 0) {
				return $this->json([
					'status' => 'error',
					'message' => 'Impossible de supprimer ce type car il est utilisé dans des annonces'
				], Response::HTTP_BAD_REQUEST);
			}

			// Logger la suppression
			$this->apiLogger->logDelete('TYPESPRESTATION', $type->getId(), $user, [
				'nom' => $type->getNom(),
				'description' => $type->getDescription()
			]);

			$this->entityManager->remove($type);
			$this->entityManager->flush();

			return $this->json([
				'status' => 'success',
				'message' => 'Type de prestation supprimé avec succès'
			]);
		} catch (\Exception $e) {
			return $this->json([
				'status' => 'error',
				'message' => 'Erreur lors de la suppression : ' . $e->getMessage()
			], Response::HTTP_INTERNAL_SERVER_ERROR);
		}
	}

	#[Route('/user/{userId}', name: 'api_types_prestation_by_user', methods: ['GET'])]
	public function getByUser(int $userId): JsonResponse
	{
		// Pour les types de prestation, nous pourrions avoir différentes approches :
		// 1. Tous les types sont globaux (tous les utilisateurs peuvent les voir)
		// 2. Certains types sont créés par des utilisateurs spécifiques
		// 
		// Pour l'instant, retournons tous les types disponibles car ils sont généralement globaux
		$types = $this->typesRepository->findBy([], ['nom' => 'ASC']);

		$typesData = [];
		foreach ($types as $type) {
			$typesData[] = [
				'id' => $type->getId(),
				'nom' => $type->getNom(),
				'description' => $type->getDescription()
			];
		}

		return $this->json([
			'status' => 'success',
			'data' => $typesData,
			'total' => count($typesData)
		], Response::HTTP_OK);
	}
}
