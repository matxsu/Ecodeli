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

	/**
	 * 🔄 NOUVEAU : Types de prestation publics - pas d'authentification requise
	 * Retourne tous les types de prestation sans limitation
	 */
	#[Route('', name: 'api_types_prestation_list', methods: ['GET'])]
	public function list(Request $request): JsonResponse
	{
		try {
			// Récupérer tous les types de prestation sans limitation
			$types = $this->typesRepository->findBy([], ['nom' => 'ASC']);
			$total = count($types);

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
					'page' => 1,
					'limit' => $total,
					'total' => $total
				]
			]);
		} catch (\Exception $e) {
			return $this->json([
				'status' => 'error',
				'message' => 'Erreur lors de la récupération : ' . $e->getMessage()
			], Response::HTTP_INTERNAL_SERVER_ERROR);
		}
	}

	/**
	 * 🔄 NOUVEAU : Consultation publique d'un type de prestation
	 */
	#[Route('/{id}', name: 'api_types_prestation_show', methods: ['GET'])]
	public function show(int $id, Request $request): JsonResponse
	{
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

	/**
	 * 🔄 NOUVEAU : Seuls les admins peuvent créer des types de prestation
	 */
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

		// ⚠️ NOUVEAU : Vérifier que l'utilisateur est admin
		if (!$user->getAdmin() || $user->getAdmin()->getStatus() !== 'active') {
			return $this->json(['status' => 'error', 'message' => 'Accès refusé - Droits administrateur requis'], Response::HTTP_FORBIDDEN);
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

	/**
	 * 🔄 NOUVEAU : Seuls les admins peuvent modifier des types de prestation
	 */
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

		// ⚠️ NOUVEAU : Vérifier que l'utilisateur est admin
		if (!$user->getAdmin() || $user->getAdmin()->getStatus() !== 'active') {
			return $this->json(['status' => 'error', 'message' => 'Accès refusé - Droits administrateur requis'], Response::HTTP_FORBIDDEN);
		}

		$type = $this->typesRepository->find($id);

		if (!$type) {
			return $this->json([
				'status' => 'error',
				'message' => 'Type de prestation non trouvé'
			], Response::HTTP_NOT_FOUND);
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

	/**
	 * 🔄 NOUVEAU : Seuls les admins peuvent supprimer des types de prestation
	 */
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

		// ⚠️ NOUVEAU : Vérifier que l'utilisateur est admin
		if (!$user->getAdmin() || $user->getAdmin()->getStatus() !== 'active') {
			return $this->json(['status' => 'error', 'message' => 'Accès refusé - Droits administrateur requis'], Response::HTTP_FORBIDDEN);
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

	/**
	 * 🔄 NOUVEAU : Types de prestation publics - retourne tous les types disponibles 
	 * (Cette route est gardée pour compatibilité mais redirige vers la liste publique)
	 */
	#[Route('/user/{userId}', name: 'api_types_prestation_by_user', methods: ['GET'])]
	public function getByUser(int $userId): JsonResponse
	{
		// Retourner tous les types disponibles (publics)
		$types = $this->typesRepository->findBy([], ['nom' => 'ASC']);
		$total = count($types);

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
			'pagination' => [
				'page' => 1,
				'limit' => $total,
				'total' => $total
			]
		]);
	}
}
