<?php

namespace App\Controller\Api;

use App\Entity\LIEUXCONNU;
use App\Entity\COMPTE;
use App\Repository\LIEUXCONNURepository;
use App\Service\ApiLoggerService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Doctrine\ORM\EntityManagerInterface;

#[Route('/api/lieux')]
class LieuxApiController extends AbstractController
{
	private EntityManagerInterface $entityManager;
	private LIEUXCONNURepository $lieuxRepository;
	private ApiLoggerService $apiLogger;

	public function __construct(
		EntityManagerInterface $entityManager,
		LIEUXCONNURepository $lieuxRepository,
		ApiLoggerService $apiLogger
	) {
		$this->entityManager = $entityManager;
		$this->lieuxRepository = $lieuxRepository;
		$this->apiLogger = $apiLogger;
	}

	#[Route('', name: 'api_lieux_index', methods: ['GET'])]
	public function index(Request $request): JsonResponse
	{
		$page = max(1, $request->query->getInt('page', 1));
		$limit = min(100, max(1, $request->query->getInt('limit', 50)));
		$userId = $request->query->get('user_id');

		$queryBuilder = $this->lieuxRepository->createQueryBuilder('l')
			->orderBy('l.id', 'DESC')
			->setMaxResults($limit)
			->setFirstResult(($page - 1) * $limit);

		// Priorité aux lieux de l'utilisateur si spécifié
		if ($userId) {
			$user = $this->entityManager->getRepository(COMPTE::class)->find($userId);
			if ($user) {
				$queryBuilder->addOrderBy('CASE WHEN l.compte_submit = :user THEN 0 ELSE 1 END', 'ASC')
					->setParameter('user', $user);
			}
		}

		$lieux = $queryBuilder->getQuery()->getResult();

		$data = array_map(function ($lieu) {
			return [
				'id' => $lieu->getId(),
				'pays' => $lieu->getPays(),
				'region' => $lieu->getRegion(),
				'ville' => $lieu->getVille(),
				'nom_rue' => $lieu->getNomRue(),
				'num_rue' => $lieu->getNumRue(),
				'code_postal' => $lieu->getCodePostal(),
				'description' => $lieu->getDescription(),
				'compte_submit_id' => $lieu->getCompteSubmit()->getId(),
				'adresse_complete' => $lieu->getNumRue() . ' ' . $lieu->getNomRue() . ', ' . $lieu->getVille() . ' ' . $lieu->getCodePostal()
			];
		}, $lieux);

		return $this->json([
			'status' => 'success',
			'data' => $data,
			'pagination' => [
				'page' => $page,
				'limit' => $limit,
				'total' => count($lieux)
			]
		]);
	}

	#[Route('/{id}', name: 'api_lieux_show', methods: ['GET'])]
	public function show(int $id): JsonResponse
	{
		$lieu = $this->lieuxRepository->find($id);

		if (!$lieu) {
			return $this->json([
				'status' => 'error',
				'message' => 'Lieu non trouvé'
			], Response::HTTP_NOT_FOUND);
		}

		return $this->json([
			'status' => 'success',
			'data' => [
				'id' => $lieu->getId(),
				'pays' => $lieu->getPays(),
				'region' => $lieu->getRegion(),
				'ville' => $lieu->getVille(),
				'nom_rue' => $lieu->getNomRue(),
				'num_rue' => $lieu->getNumRue(),
				'code_postal' => $lieu->getCodePostal(),
				'description' => $lieu->getDescription(),
				'compte_submit_id' => $lieu->getCompteSubmit()->getId(),
				'adresse_complete' => $lieu->getNumRue() . ' ' . $lieu->getNomRue() . ', ' . $lieu->getVille() . ' ' . $lieu->getCodePostal()
			]
		]);
	}

	#[Route('', name: 'api_lieux_create', methods: ['POST'])]
	public function create(Request $request): JsonResponse
	{
		$session = $request->getSession();
		if (!$session->has('user_id')) {
			return $this->json(['status' => 'error', 'message' => 'Non authentifié'], Response::HTTP_UNAUTHORIZED);
		}

		$data = json_decode($request->getContent(), true);

		// Validation des champs requis (simplifiée pour l'interface)
		$required = ['ville', 'code_postal'];
		foreach ($required as $field) {
			if (!isset($data[$field]) || empty($data[$field])) {
				return $this->json([
					'status' => 'error',
					'message' => "Le champ '$field' est requis"
				], Response::HTTP_BAD_REQUEST);
			}
		}

		// Utiliser l'utilisateur depuis la session
		$user = $this->entityManager->getRepository(COMPTE::class)->find($session->get('user_id'));
		if (!$user) {
			return $this->json([
				'status' => 'error',
				'message' => 'Utilisateur non trouvé'
			], Response::HTTP_BAD_REQUEST);
		}

		// Validation du code postal (5 chiffres)
		if (!preg_match('/^\d{5}$/', $data['code_postal'])) {
			return $this->json([
				'status' => 'error',
				'message' => 'Le code postal doit contenir 5 chiffres'
			], Response::HTTP_BAD_REQUEST);
		}

		// Validation du numéro de rue (optionnel)
		if (isset($data['num_rue']) && (!is_numeric($data['num_rue']) || $data['num_rue'] < 1)) {
			return $this->json([
				'status' => 'error',
				'message' => 'Le numéro de rue doit être un nombre positif'
			], Response::HTTP_BAD_REQUEST);
		}

		try {
			$lieu = new LIEUXCONNU();
			$lieu->setPays($data['pays'] ?? 'France'); // Valeur par défaut
			$lieu->setRegion($data['region'] ?? 'Île-de-France'); // Valeur par défaut
			$lieu->setVille($data['ville']);
			$lieu->setNomRue($data['nom_rue'] ?? '');
			$lieu->setNumRue((int)($data['num_rue'] ?? 0));
			$lieu->setCodePostal($data['code_postal']);
			$lieu->setDescription($data['description'] ?? null);
			$lieu->setCompteSubmit($user);

			$this->entityManager->persist($lieu);
			$this->entityManager->flush();

			// Logger la création
			$this->apiLogger->logCreate('LIEUXCONNU', $lieu->getId(), $user, [
				'pays' => $lieu->getPays(),
				'ville' => $lieu->getVille(),
				'adresse' => $lieu->getNumRue() . ' ' . $lieu->getNomRue(),
				'code_postal' => $lieu->getCodePostal()
			]);

			return $this->json([
				'status' => 'success',
				'message' => 'Lieu créé avec succès',
				'data' => [
					'id' => $lieu->getId(),
					'pays' => $lieu->getPays(),
					'region' => $lieu->getRegion(),
					'ville' => $lieu->getVille(),
					'nom_rue' => $lieu->getNomRue(),
					'num_rue' => $lieu->getNumRue(),
					'code_postal' => $lieu->getCodePostal(),
					'description' => $lieu->getDescription(),
					'compte_submit_id' => $lieu->getCompteSubmit()->getId(),
					'adresse_complete' => $lieu->getNumRue() . ' ' . $lieu->getNomRue() . ', ' . $lieu->getVille() . ' ' . $lieu->getCodePostal()
				]
			], Response::HTTP_CREATED);
		} catch (\Exception $e) {
			return $this->json([
				'status' => 'error',
				'message' => 'Erreur lors de la création : ' . $e->getMessage()
			], Response::HTTP_INTERNAL_SERVER_ERROR);
		}
	}

	#[Route('/{id}', name: 'api_lieux_update', methods: ['PUT'])]
	public function update(int $id, Request $request): JsonResponse
	{
		$lieu = $this->lieuxRepository->find($id);

		if (!$lieu) {
			return $this->json([
				'status' => 'error',
				'message' => 'Lieu non trouvé'
			], Response::HTTP_NOT_FOUND);
		}

		// Vérifier que l'utilisateur est propriétaire du lieu
		$session = $request->getSession();
		if (!$session->has('user_id')) {
			return $this->json([
				'status' => 'error',
				'message' => 'Utilisateur non authentifié'
			], Response::HTTP_UNAUTHORIZED);
		}

		$userId = $session->get('user_id');
		if ($lieu->getCompteSubmit()->getId() !== $userId) {
			return $this->json([
				'status' => 'error',
				'message' => 'Vous n\'êtes pas autorisé à modifier ce lieu'
			], Response::HTTP_FORBIDDEN);
		}

		$data = json_decode($request->getContent(), true);

		// Sauvegarder les anciennes données pour le log
		$oldData = [
			'pays' => $lieu->getPays(),
			'ville' => $lieu->getVille(),
			'adresse' => $lieu->getNumRue() . ' ' . $lieu->getNomRue(),
			'code_postal' => $lieu->getCodePostal()
		];

		try {
			// Mettre à jour les champs si fournis
			if (isset($data['pays'])) $lieu->setPays($data['pays']);
			if (isset($data['region'])) $lieu->setRegion($data['region']);
			if (isset($data['ville'])) $lieu->setVille($data['ville']);
			if (isset($data['nom_rue'])) $lieu->setNomRue($data['nom_rue']);

			if (isset($data['num_rue'])) {
				if (!is_numeric($data['num_rue']) || $data['num_rue'] < 1) {
					return $this->json([
						'status' => 'error',
						'message' => 'Le numéro de rue doit être un nombre positif'
					], Response::HTTP_BAD_REQUEST);
				}
				$lieu->setNumRue((int)$data['num_rue']);
			}

			if (isset($data['code_postal'])) {
				if (!preg_match('/^\d{5}$/', $data['code_postal'])) {
					return $this->json([
						'status' => 'error',
						'message' => 'Le code postal doit contenir 5 chiffres'
					], Response::HTTP_BAD_REQUEST);
				}
				$lieu->setCodePostal($data['code_postal']);
			}

			if (isset($data['description'])) $lieu->setDescription($data['description']);

			$this->entityManager->flush();

			// Logger la modification
			$newData = [
				'pays' => $lieu->getPays(),
				'ville' => $lieu->getVille(),
				'adresse' => $lieu->getNumRue() . ' ' . $lieu->getNomRue(),
				'code_postal' => $lieu->getCodePostal()
			];

			$this->apiLogger->logUpdate('LIEUXCONNU', $lieu->getId(), $lieu->getCompteSubmit(), $oldData, $newData);

			return $this->json([
				'status' => 'success',
				'message' => 'Lieu mis à jour avec succès',
				'data' => [
					'id' => $lieu->getId(),
					'pays' => $lieu->getPays(),
					'region' => $lieu->getRegion(),
					'ville' => $lieu->getVille(),
					'nom_rue' => $lieu->getNomRue(),
					'num_rue' => $lieu->getNumRue(),
					'code_postal' => $lieu->getCodePostal(),
					'description' => $lieu->getDescription(),
					'compte_submit_id' => $lieu->getCompteSubmit()->getId(),
					'adresse_complete' => $lieu->getNumRue() . ' ' . $lieu->getNomRue() . ', ' . $lieu->getVille() . ' ' . $lieu->getCodePostal()
				]
			]);
		} catch (\Exception $e) {
			return $this->json([
				'status' => 'error',
				'message' => 'Erreur lors de la mise à jour : ' . $e->getMessage()
			], Response::HTTP_INTERNAL_SERVER_ERROR);
		}
	}

	#[Route('/{id}', name: 'api_lieux_delete', methods: ['DELETE'])]
	public function delete(int $id, Request $request): JsonResponse
	{
		$lieu = $this->lieuxRepository->find($id);

		if (!$lieu) {
			return $this->json([
				'status' => 'error',
				'message' => 'Lieu non trouvé'
			], Response::HTTP_NOT_FOUND);
		}

		// Vérifier que l'utilisateur est connecté et propriétaire du lieu
		$session = $request->getSession();
		if (!$session->has('user_id')) {
			return $this->json([
				'status' => 'error',
				'message' => 'Utilisateur non authentifié'
			], Response::HTTP_UNAUTHORIZED);
		}

		$userId = $session->get('user_id');
		if ($lieu->getCompteSubmit()->getId() !== $userId) {
			return $this->json([
				'status' => 'error',
				'message' => 'Vous n\'êtes pas autorisé à supprimer ce lieu'
			], Response::HTTP_FORBIDDEN);
		}

		try {
			// Vérifier si le lieu est utilisé dans des annonces
			$annoncesCount = $this->entityManager->createQuery(
				'SELECT COUNT(a) FROM App\Entity\ANNONCES a WHERE a.lieu_depart_connu = :lieu'
			)->setParameter('lieu', $lieu)->getSingleScalarResult();

			$annoncesLivraisonsCount = $this->entityManager->createQuery(
				'SELECT COUNT(al) FROM App\Entity\ANNONCESLIVRAISONS al WHERE al.lieu_arrivee = :lieu'
			)->setParameter('lieu', $lieu)->getSingleScalarResult();

			$annoncesTrajetsCount = $this->entityManager->createQuery(
				'SELECT COUNT(at) FROM App\Entity\ANNONCESTRAJETS at WHERE at.lieu_destination = :lieu'
			)->setParameter('lieu', $lieu)->getSingleScalarResult();

			if ($annoncesCount > 0 || $annoncesLivraisonsCount > 0 || $annoncesTrajetsCount > 0) {
				return $this->json([
					'status' => 'error',
					'message' => 'Impossible de supprimer ce lieu car il est utilisé dans des annonces actives'
				], Response::HTTP_BAD_REQUEST);
			}

			// Logger la suppression
			$this->apiLogger->logDelete('LIEUXCONNU', $lieu->getId(), $lieu->getCompteSubmit(), [
				'pays' => $lieu->getPays(),
				'ville' => $lieu->getVille(),
				'adresse' => $lieu->getNumRue() . ' ' . $lieu->getNomRue(),
				'code_postal' => $lieu->getCodePostal()
			]);

			$this->entityManager->remove($lieu);
			$this->entityManager->flush();

			return $this->json([
				'status' => 'success',
				'message' => 'Lieu supprimé avec succès'
			]);
		} catch (\Exception $e) {
			return $this->json([
				'status' => 'error',
				'message' => 'Erreur lors de la suppression : ' . $e->getMessage()
			], Response::HTTP_INTERNAL_SERVER_ERROR);
		}
	}

	#[Route('/user/{userId}', name: 'api_lieux_by_user', methods: ['GET'])]
	public function getByUser(int $userId): JsonResponse
	{
		// Récupérer l'utilisateur
		$user = $this->entityManager->getRepository(COMPTE::class)->find($userId);

		if (!$user) {
			return $this->json([
				'status' => 'error',
				'message' => 'Utilisateur non trouvé'
			], Response::HTTP_NOT_FOUND);
		}

		// Récupérer tous les lieux créés par cet utilisateur
		$lieux = $this->lieuxRepository->findBy(['compte_submit' => $user], ['ville' => 'ASC']);

		$lieuxData = [];
		foreach ($lieux as $lieu) {
			$lieuxData[] = [
				'id' => $lieu->getId(),
				'pays' => $lieu->getPays(),
				'region' => $lieu->getRegion(),
				'ville' => $lieu->getVille(),
				'nom_rue' => $lieu->getNomRue(),
				'num_rue' => $lieu->getNumRue(),
				'code_postal' => $lieu->getCodePostal(),
				'description' => $lieu->getDescription(),
				'adresse_complete' => $lieu->getNumRue() . ' ' . $lieu->getNomRue() . ', ' . $lieu->getVille() . ' ' . $lieu->getCodePostal()
			];
		}

		return $this->json([
			'status' => 'success',
			'data' => $lieuxData,
			'total' => count($lieuxData)
		], Response::HTTP_OK);
	}

	#[Route('/search', name: 'api_lieux_search', methods: ['GET'])]
	public function search(Request $request): JsonResponse
	{
		$query = $request->query->get('q', '');
		$userId = $request->query->get('user_id');
		$limit = min(20, max(1, $request->query->getInt('limit', 10)));

		if (strlen($query) < 2) {
			return $this->json([
				'status' => 'error',
				'message' => 'La recherche doit contenir au moins 2 caractères'
			], Response::HTTP_BAD_REQUEST);
		}

		$queryBuilder = $this->lieuxRepository->createQueryBuilder('l')
			->where('l.ville LIKE :query OR l.nom_rue LIKE :query OR l.code_postal LIKE :query')
			->setParameter('query', '%' . $query . '%')
			->setMaxResults($limit);

		// Priorité aux lieux de l'utilisateur
		if ($userId) {
			$user = $this->entityManager->getRepository(COMPTE::class)->find($userId);
			if ($user) {
				$queryBuilder->addOrderBy('CASE WHEN l.compte_submit = :user THEN 0 ELSE 1 END', 'ASC')
					->setParameter('user', $user);
			}
		}

		$queryBuilder->addOrderBy('l.ville', 'ASC');

		$lieux = $queryBuilder->getQuery()->getResult();

		$data = array_map(function ($lieu) use ($userId) {
			return [
				'id' => $lieu->getId(),
				'ville' => $lieu->getVille(),
				'nom_rue' => $lieu->getNomRue(),
				'num_rue' => $lieu->getNumRue(),
				'code_postal' => $lieu->getCodePostal(),
				'adresse_complete' => $lieu->getNumRue() . ' ' . $lieu->getNomRue() . ', ' . $lieu->getVille() . ' ' . $lieu->getCodePostal(),
				'is_user_lieu' => $userId && $lieu->getCompteSubmit()->getId() == $userId
			];
		}, $lieux);

		return $this->json([
			'status' => 'success',
			'data' => $data
		]);
	}

	#[Route('/stats', name: 'api_lieux_with_stats', methods: ['GET'])]
	public function withStats(Request $request): JsonResponse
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

		try {
			$qb = $this->entityManager->createQueryBuilder();

			// Récupérer les lieux avec le nombre d'utilisations dans les annonces
			$lieuxWithStats = $qb->select('l.id, l.num_rue, l.nom_rue, l.code_postal, l.ville, l.pays, l.region, l.description,
				COUNT(DISTINCT al.id) + COUNT(DISTINCT at.id) + COUNT(DISTINCT a.id) as usage_count')
				->from(LIEUXCONNU::class, 'l')
				->leftJoin('App\Entity\ANNONCESLIVRAISONS', 'al', 'WITH', 'al.lieu_arrivee = l.id')
				->leftJoin('App\Entity\ANNONCESTRAJETS', 'at', 'WITH', 'at.lieu_destination = l.id')
				->leftJoin('App\Entity\ANNONCES', 'a', 'WITH', 'a.lieu_depart_connu = l.id')
				->where('l.compte_submit = :user')
				->setParameter('user', $user)
				->groupBy('l.id')
				->orderBy('usage_count', 'DESC')
				->addOrderBy('l.ville', 'ASC')
				->getQuery()
				->getResult();

			return $this->json([
				'status' => 'success',
				'data' => $lieuxWithStats
			]);
		} catch (\Exception $e) {
			return $this->json([
				'status' => 'error',
				'message' => 'Erreur lors de la récupération : ' . $e->getMessage()
			], Response::HTTP_INTERNAL_SERVER_ERROR);
		}
	}
}
