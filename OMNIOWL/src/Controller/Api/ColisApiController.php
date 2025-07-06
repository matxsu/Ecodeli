<?php

namespace App\Controller\Api;

use App\Entity\COLIS;
use App\Entity\COMPTE;
use App\Repository\COLISRepository;
use App\Service\ApiLoggerService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Doctrine\ORM\EntityManagerInterface;

#[Route('/api/colis')]
class ColisApiController extends AbstractController
{
	private EntityManagerInterface $entityManager;
	private COLISRepository $colisRepository;
	private ApiLoggerService $apiLogger;

	public function __construct(
		EntityManagerInterface $entityManager,
		COLISRepository $colisRepository,
		ApiLoggerService $apiLogger
	) {
		$this->entityManager = $entityManager;
		$this->colisRepository = $colisRepository;
		$this->apiLogger = $apiLogger;
	}

	#[Route('', name: 'api_colis_index', methods: ['GET'])]
	public function index(Request $request): JsonResponse
	{
		$page = max(1, $request->query->getInt('page', 1));
		$limit = min(100, max(1, $request->query->getInt('limit', 50)));
		$userId = $request->query->get('user_id');

		$queryBuilder = $this->colisRepository->createQueryBuilder('c')
			->orderBy('c.id', 'DESC')
			->setMaxResults($limit)
			->setFirstResult(($page - 1) * $limit);

		// Priorité aux colis de l'utilisateur si spécifié
		if ($userId) {
			$user = $this->entityManager->getRepository(COMPTE::class)->find($userId);
			if ($user) {
				$queryBuilder->addOrderBy('CASE WHEN c.compte_submit = :user THEN 0 ELSE 1 END', 'ASC')
					->setParameter('user', $user);
			}
		}

		$colis = $queryBuilder->getQuery()->getResult();

		$data = array_map(function ($colis) use ($userId) {
			return [
				'id' => $colis->getId(),
				'nom' => $colis->getNom(),
				'hauteur' => $colis->getHauteur(),
				'longueur' => $colis->getLongueur(),
				'largeur' => $colis->getLargeur(),
				'poids' => $colis->getPoids(),
				'couleur_maj' => $colis->getCouleurMaj(),
				'materiau_maj' => $colis->getMateriauMaj(),
				'fragile' => $colis->isFragile(),
				'infos' => $colis->getInfos(),
				'compte_submit_id' => $colis->getCompteSubmit()->getId(),
				'description_complete' => $colis->getNom() . ' (' . $colis->getPoids() . 'kg, ' .
					($colis->isFragile() ? 'fragile' : 'normal') . ')',
				'is_user_colis' => $userId && $colis->getCompteSubmit()->getId() == $userId
			];
		}, $colis);

		return $this->json([
			'status' => 'success',
			'data' => $data,
			'pagination' => [
				'page' => $page,
				'limit' => $limit,
				'total' => count($colis)
			]
		]);
	}

	#[Route('/{id}', name: 'api_colis_show', methods: ['GET'])]
	public function show(int $id): JsonResponse
	{
		$colis = $this->colisRepository->find($id);

		if (!$colis) {
			return $this->json([
				'status' => 'error',
				'message' => 'Colis non trouvé'
			], Response::HTTP_NOT_FOUND);
		}

		return $this->json([
			'status' => 'success',
			'data' => [
				'id' => $colis->getId(),
				'nom' => $colis->getNom(),
				'hauteur' => $colis->getHauteur(),
				'longueur' => $colis->getLongueur(),
				'largeur' => $colis->getLargeur(),
				'poids' => $colis->getPoids(),
				'couleur_maj' => $colis->getCouleurMaj(),
				'materiau_maj' => $colis->getMateriauMaj(),
				'fragile' => $colis->isFragile(),
				'infos' => $colis->getInfos(),
				'compte_submit_id' => $colis->getCompteSubmit()->getId(),
				'description_complete' => $colis->getNom() . ' (' . $colis->getPoids() . 'kg, ' .
					($colis->isFragile() ? 'fragile' : 'normal') . ')'
			]
		]);
	}

	#[Route('', name: 'api_colis_create', methods: ['POST'])]
	public function create(Request $request): JsonResponse
	{
		$session = $request->getSession();
		if (!$session->has('user_id')) {
			return $this->json(['status' => 'error', 'message' => 'Non authentifié'], Response::HTTP_UNAUTHORIZED);
		}

		$data = json_decode($request->getContent(), true);

		// Validation des champs requis (simplifiée pour l'interface)
		$required = ['nom'];
		foreach ($required as $field) {
			if (!isset($data[$field]) || $data[$field] === null || $data[$field] === '') {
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

		// Validation des dimensions et poids (optionnels, valeurs par défaut)
		$hauteur = isset($data['hauteur']) ? (float)$data['hauteur'] : 10.0;
		$longueur = isset($data['longueur']) ? (float)$data['longueur'] : 10.0;
		$largeur = isset($data['largeur']) ? (float)$data['largeur'] : 10.0;
		$poids = isset($data['poids']) ? (float)$data['poids'] : 1.0;
		$fragile = isset($data['fragile']) ? (bool)$data['fragile'] : false;

		if ($hauteur <= 0 || $longueur <= 0 || $largeur <= 0) {
			return $this->json([
				'status' => 'error',
				'message' => 'Les dimensions doivent être positives'
			], Response::HTTP_BAD_REQUEST);
		}

		if ($poids <= 0) {
			return $this->json([
				'status' => 'error',
				'message' => 'Le poids doit être positif'
			], Response::HTTP_BAD_REQUEST);
		}

		try {
			$colis = new COLIS();
			$colis->setNom($data['nom']);
			$colis->setHauteur($hauteur);
			$colis->setLongueur($longueur);
			$colis->setLargeur($largeur);
			$colis->setPoids($poids);
			$colis->setCouleurMaj($data['couleur_maj'] ?? null);
			$colis->setMateriauMaj($data['materiau_maj'] ?? null);
			$colis->setFragile($fragile);
			$colis->setInfos($data['description'] ?? null); // Utiliser 'description' du modal
			$colis->setCompteSubmit($user);

			$this->entityManager->persist($colis);
			$this->entityManager->flush();

			// Logger la création
			$this->apiLogger->logCreate('COLIS', $colis->getId(), $user, [
				'nom' => $colis->getNom(),
				'dimensions' => $colis->getLongueur() . 'x' . $colis->getLargeur() . 'x' . $colis->getHauteur(),
				'poids' => $colis->getPoids(),
				'fragile' => $colis->isFragile()
			]);

			return $this->json([
				'status' => 'success',
				'message' => 'Colis créé avec succès',
				'data' => [
					'id' => $colis->getId(),
					'nom' => $colis->getNom(),
					'hauteur' => $colis->getHauteur(),
					'longueur' => $colis->getLongueur(),
					'largeur' => $colis->getLargeur(),
					'poids' => $colis->getPoids(),
					'couleur_maj' => $colis->getCouleurMaj(),
					'materiau_maj' => $colis->getMateriauMaj(),
					'fragile' => $colis->isFragile(),
					'infos' => $colis->getInfos(),
					'compte_submit_id' => $colis->getCompteSubmit()->getId(),
					'description_complete' => $colis->getNom() . ' (' . $colis->getPoids() . 'kg, ' .
						($colis->isFragile() ? 'fragile' : 'normal') . ')'
				]
			], Response::HTTP_CREATED);
		} catch (\Exception $e) {
			return $this->json([
				'status' => 'error',
				'message' => 'Erreur lors de la création : ' . $e->getMessage()
			], Response::HTTP_INTERNAL_SERVER_ERROR);
		}
	}

	#[Route('/{id}', name: 'api_colis_update', methods: ['PUT'])]
	public function update(int $id, Request $request): JsonResponse
	{
		$colis = $this->colisRepository->find($id);

		if (!$colis) {
			return $this->json([
				'status' => 'error',
				'message' => 'Colis non trouvé'
			], Response::HTTP_NOT_FOUND);
		}

		$data = json_decode($request->getContent(), true);

		// Sauvegarder les anciennes données pour le log
		$oldData = [
			'nom' => $colis->getNom(),
			'dimensions' => $colis->getLongueur() . 'x' . $colis->getLargeur() . 'x' . $colis->getHauteur(),
			'poids' => $colis->getPoids(),
			'fragile' => $colis->isFragile()
		];

		try {
			// Mettre à jour les champs si fournis
			if (isset($data['nom'])) $colis->setNom($data['nom']);

			if (isset($data['hauteur'])) {
				if ($data['hauteur'] <= 0) {
					return $this->json([
						'status' => 'error',
						'message' => 'La hauteur doit être positive'
					], Response::HTTP_BAD_REQUEST);
				}
				$colis->setHauteur((float)$data['hauteur']);
			}

			if (isset($data['longueur'])) {
				if ($data['longueur'] <= 0) {
					return $this->json([
						'status' => 'error',
						'message' => 'La longueur doit être positive'
					], Response::HTTP_BAD_REQUEST);
				}
				$colis->setLongueur((float)$data['longueur']);
			}

			if (isset($data['largeur'])) {
				if ($data['largeur'] <= 0) {
					return $this->json([
						'status' => 'error',
						'message' => 'La largeur doit être positive'
					], Response::HTTP_BAD_REQUEST);
				}
				$colis->setLargeur((float)$data['largeur']);
			}

			if (isset($data['poids'])) {
				if ($data['poids'] <= 0) {
					return $this->json([
						'status' => 'error',
						'message' => 'Le poids doit être positif'
					], Response::HTTP_BAD_REQUEST);
				}
				$colis->setPoids((float)$data['poids']);
			}

			if (isset($data['couleur_maj'])) $colis->setCouleurMaj($data['couleur_maj']);
			if (isset($data['materiau_maj'])) $colis->setMateriauMaj($data['materiau_maj']);

			if (isset($data['fragile'])) {
				if (!is_bool($data['fragile'])) {
					return $this->json([
						'status' => 'error',
						'message' => 'Le champ fragile doit être un booléen'
					], Response::HTTP_BAD_REQUEST);
				}
				$colis->setFragile($data['fragile']);
			}

			if (isset($data['infos'])) $colis->setInfos($data['infos']);

			$this->entityManager->flush();

			// Logger la modification
			$newData = [
				'nom' => $colis->getNom(),
				'dimensions' => $colis->getLongueur() . 'x' . $colis->getLargeur() . 'x' . $colis->getHauteur(),
				'poids' => $colis->getPoids(),
				'fragile' => $colis->isFragile()
			];

			$this->apiLogger->logUpdate('COLIS', $colis->getId(), $colis->getCompteSubmit(), $oldData, $newData);

			return $this->json([
				'status' => 'success',
				'message' => 'Colis mis à jour avec succès',
				'data' => [
					'id' => $colis->getId(),
					'nom' => $colis->getNom(),
					'hauteur' => $colis->getHauteur(),
					'longueur' => $colis->getLongueur(),
					'largeur' => $colis->getLargeur(),
					'poids' => $colis->getPoids(),
					'couleur_maj' => $colis->getCouleurMaj(),
					'materiau_maj' => $colis->getMateriauMaj(),
					'fragile' => $colis->isFragile(),
					'infos' => $colis->getInfos(),
					'compte_submit_id' => $colis->getCompteSubmit()->getId(),
					'description_complete' => $colis->getNom() . ' (' . $colis->getPoids() . 'kg, ' .
						($colis->isFragile() ? 'fragile' : 'normal') . ')'
				]
			]);
		} catch (\Exception $e) {
			return $this->json([
				'status' => 'error',
				'message' => 'Erreur lors de la mise à jour : ' . $e->getMessage()
			], Response::HTTP_INTERNAL_SERVER_ERROR);
		}
	}

	#[Route('/{id}', name: 'api_colis_delete', methods: ['DELETE'])]
	public function delete(int $id, Request $request): JsonResponse
	{
		$colis = $this->colisRepository->find($id);

		if (!$colis) {
			return $this->json([
				'status' => 'error',
				'message' => 'Colis non trouvé'
			], Response::HTTP_NOT_FOUND);
		}

		// Vérifier que l'utilisateur est connecté et propriétaire du colis
		$session = $request->getSession();
		if (!$session->has('user_id')) {
			return $this->json([
				'status' => 'error',
				'message' => 'Utilisateur non authentifié'
			], Response::HTTP_UNAUTHORIZED);
		}

		$userId = $session->get('user_id');
		if ($colis->getCompteSubmit()->getId() !== $userId) {
			return $this->json([
				'status' => 'error',
				'message' => 'Vous n\'êtes pas autorisé à supprimer ce colis'
			], Response::HTTP_FORBIDDEN);
		}

		try {
			// Vérifier si le colis est utilisé dans des annonces de livraison
			$annoncesLivraisonsCount = $this->entityManager->createQuery(
				'SELECT COUNT(al) FROM App\Entity\ANNONCESLIVRAISONS al WHERE al.colis = :colis'
			)->setParameter('colis', $colis)->getSingleScalarResult();

			if ($annoncesLivraisonsCount > 0) {
				return $this->json([
					'status' => 'error',
					'message' => 'Impossible de supprimer ce colis car il est utilisé dans des annonces actives'
				], Response::HTTP_BAD_REQUEST);
			}

			// Logger la suppression
			$this->apiLogger->logDelete('COLIS', $colis->getId(), $colis->getCompteSubmit(), [
				'nom' => $colis->getNom(),
				'dimensions' => $colis->getLongueur() . 'x' . $colis->getLargeur() . 'x' . $colis->getHauteur(),
				'poids' => $colis->getPoids(),
				'fragile' => $colis->isFragile()
			]);

			$this->entityManager->remove($colis);
			$this->entityManager->flush();

			return $this->json([
				'status' => 'success',
				'message' => 'Colis supprimé avec succès'
			]);
		} catch (\Exception $e) {
			return $this->json([
				'status' => 'error',
				'message' => 'Erreur lors de la suppression : ' . $e->getMessage()
			], Response::HTTP_INTERNAL_SERVER_ERROR);
		}
	}

	#[Route('/user/{userId}', name: 'api_colis_by_user', methods: ['GET'])]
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

		// Récupérer tous les colis créés par cet utilisateur
		$colis = $this->colisRepository->findBy(['compte_submit' => $user], ['nom' => 'ASC']);

		$colisData = [];
		foreach ($colis as $c) {
			$colisData[] = [
				'id' => $c->getId(),
				'nom' => $c->getNom(),
				'hauteur' => $c->getHauteur(),
				'longueur' => $c->getLongueur(),
				'largeur' => $c->getLargeur(),
				'poids' => $c->getPoids(),
				'couleur_maj' => $c->getCouleurMaj(),
				'materiau_maj' => $c->getMateriauMaj(),
				'fragile' => $c->isFragile(),
				'infos' => $c->getInfos(),
				'dimensions' => $c->getLongueur() . ' × ' . $c->getLargeur() . ' × ' . $c->getHauteur() . ' cm',
				'volume' => round($c->getLongueur() * $c->getLargeur() * $c->getHauteur() / 1000000, 2) . ' m³'
			];
		}

		return $this->json([
			'status' => 'success',
			'data' => $colisData,
			'total' => count($colisData)
		], Response::HTTP_OK);
	}

	#[Route('/search', name: 'api_colis_search', methods: ['GET'])]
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

		$queryBuilder = $this->colisRepository->createQueryBuilder('c')
			->where('c.nom LIKE :query OR c.couleur_maj LIKE :query OR c.materiau_maj LIKE :query')
			->setParameter('query', '%' . $query . '%')
			->setMaxResults($limit);

		// Priorité aux colis de l'utilisateur
		if ($userId) {
			$user = $this->entityManager->getRepository(COMPTE::class)->find($userId);
			if ($user) {
				$queryBuilder->addOrderBy('CASE WHEN c.compte_submit = :user THEN 0 ELSE 1 END', 'ASC')
					->setParameter('user', $user);
			}
		}

		$queryBuilder->addOrderBy('c.nom', 'ASC');

		$colis = $queryBuilder->getQuery()->getResult();

		$data = array_map(function ($colis) use ($userId) {
			return [
				'id' => $colis->getId(),
				'nom' => $colis->getNom(),
				'poids' => $colis->getPoids(),
				'fragile' => $colis->isFragile(),
				'description_complete' => $colis->getNom() . ' (' . $colis->getPoids() . 'kg, ' .
					($colis->isFragile() ? 'fragile' : 'normal') . ')',
				'is_user_colis' => $userId && $colis->getCompteSubmit()->getId() == $userId
			];
		}, $colis);

		return $this->json([
			'status' => 'success',
			'data' => $data
		]);
	}
}
