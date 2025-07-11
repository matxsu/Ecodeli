<?php

namespace App\Controller\Api;

use App\Entity\COLIS;
use App\Entity\COMPTE;
use App\Repository\COLISRepository;
use App\Service\ApiLoggerService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api/colis-personal')]
class ColisPersonalApiController extends AbstractController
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

	#[Route('', name: 'api_colis_personal_list', methods: ['GET'])]
	public function list(Request $request): JsonResponse
	{
		// Récupérer user_id depuis les paramètres de requête ou la session
		$userId = $request->query->get('user_id');
		if (!$userId) {
			$session = $request->getSession();
			if (!$session->has('user_id')) {
				return $this->json(['status' => 'error', 'message' => 'Non authentifié'], Response::HTTP_UNAUTHORIZED);
			}
			$userId = $session->get('user_id');
		}

		$user = $this->entityManager->getRepository(COMPTE::class)->find($userId);

		if (!$user) {
			return $this->json(['status' => 'error', 'message' => 'Utilisateur non trouvé'], Response::HTTP_NOT_FOUND);
		}

		try {
			$colis = $this->colisRepository->findBy(['compte_submit' => $user], ['nom' => 'ASC']);

			$colisData = array_map(function ($c) {
				return [
					'id' => $c->getId(),
					'nom' => $c->getNom(),
					'hauteur' => $c->getHauteur(),
					'longueur' => $c->getLongueur(),
					'largeur' => $c->getLargeur(),
					'poids' => $c->getPoids(),
					'infos' => $c->getInfos(),
					'couleur_maj' => $c->getCouleurMaj(),
					'materiau_maj' => $c->getMateriauMaj(),
					'fragile' => $c->isFragile(),
					'compte_submit_id' => $c->getCompteSubmit()->getId(),
					// Calculer les dimensions et volume pour l'affichage
					'dimensions' => $c->getLongueur() . 'x' . $c->getLargeur() . 'x' . $c->getHauteur() . ' cm',
					'volume' => round($c->getLongueur() * $c->getLargeur() * $c->getHauteur() / 1000, 2) . ' L'
				];
			}, $colis);

			return $this->json([
				'status' => 'success',
				'data' => $colisData
			]);
		} catch (\Exception $e) {
			return $this->json([
				'status' => 'error',
				'message' => 'Erreur lors de la récupération : ' . $e->getMessage()
			], Response::HTTP_INTERNAL_SERVER_ERROR);
		}
	}

	#[Route('/stats', name: 'api_colis_personal_with_stats', methods: ['GET'])]
	public function withStats(Request $request): JsonResponse
	{
		// Récupérer user_id depuis les paramètres de requête ou la session
		$userId = $request->query->get('user_id');
		if (!$userId) {
			$session = $request->getSession();
			if (!$session->has('user_id')) {
				return $this->json(['status' => 'error', 'message' => 'Non authentifié'], Response::HTTP_UNAUTHORIZED);
			}
			$userId = $session->get('user_id');
		}

		$user = $this->entityManager->getRepository(COMPTE::class)->find($userId);

		if (!$user) {
			return $this->json(['status' => 'error', 'message' => 'Utilisateur non trouvé'], Response::HTTP_NOT_FOUND);
		}

		try {
			$qb = $this->entityManager->createQueryBuilder();

			// Récupérer les colis avec le nombre d'utilisations dans les annonces
			$colisWithStats = $qb->select('c.id, c.nom, c.hauteur, c.longueur, c.largeur, c.poids, c.infos, c.couleur_maj, c.materiau_maj, c.fragile, cs.id as compte_submit_id, COUNT(al.id) as usage_count')
				->from(COLIS::class, 'c')
				->leftJoin('c.compte_submit', 'cs')
				->leftJoin('App\Entity\ANNONCESLIVRAISONS', 'al', 'WITH', 'al.colis = c.id')
				->where('c.compte_submit = :user')
				->setParameter('user', $user)
				->groupBy('c.id')
				->orderBy('usage_count', 'DESC')
				->addOrderBy('c.nom', 'ASC')
				->getQuery()
				->getResult();

			// Transformer les données pour ajouter les champs calculés
			$colisData = array_map(function ($c) {
				return [
					'id' => $c['id'],
					'nom' => $c['nom'],
					'hauteur' => $c['hauteur'],
					'longueur' => $c['longueur'],
					'largeur' => $c['largeur'],
					'poids' => $c['poids'],
					'infos' => $c['infos'],
					'couleur_maj' => $c['couleur_maj'],
					'materiau_maj' => $c['materiau_maj'],
					'fragile' => $c['fragile'],
					'compte_submit_id' => $c['compte_submit_id'],
					'usage_count' => $c['usage_count'],
					// Calculer les dimensions et volume pour l'affichage
					'dimensions' => $c['longueur'] . 'x' . $c['largeur'] . 'x' . $c['hauteur'] . ' cm',
					'volume' => round($c['longueur'] * $c['largeur'] * $c['hauteur'] / 1000, 2) . ' L'
				];
			}, $colisWithStats);

			return $this->json([
				'status' => 'success',
				'data' => $colisData
			]);
		} catch (\Exception $e) {
			return $this->json([
				'status' => 'error',
				'message' => 'Erreur lors de la récupération : ' . $e->getMessage()
			], Response::HTTP_INTERNAL_SERVER_ERROR);
		}
	}

	#[Route('', name: 'api_colis_personal_create', methods: ['POST'])]
	public function create(Request $request): JsonResponse
	{
		$session = $request->getSession();

		if (!$session->has('user_id')) {
			return $this->json([
				'status' => 'error',
				'message' => 'Utilisateur non authentifié'
			], Response::HTTP_UNAUTHORIZED);
		}

		$userId = $session->get('user_id');
		$user = $this->entityManager->getRepository(COMPTE::class)->find($userId);

		if (!$user) {
			return $this->json([
				'status' => 'error',
				'message' => 'Utilisateur non trouvé'
			], Response::HTTP_NOT_FOUND);
		}

		// 🔧 CORRECTION : Gérer les données JSON et FormData
		$data = json_decode($request->getContent(), true);
		if (!$data) {
			// Fallback vers les données de formulaire
			$data = $request->request->all();
		}

		// 🔧 DEBUG : Afficher les données reçues
		error_log("🔍 [COLIS CREATE] Données reçues : " . json_encode($data));

		// Validation des champs requis
		$required = ['nom', 'hauteur', 'longueur', 'largeur', 'poids'];
		foreach ($required as $field) {
			if (!isset($data[$field]) || empty($data[$field])) {
				return $this->json([
					'status' => 'error',
					'message' => "Le champ '$field' est requis",
					'missing_field' => $field,
					'received_data' => $data
				], Response::HTTP_BAD_REQUEST);
			}
		}

		// Validation du poids
		if (!is_numeric($data['poids']) || $data['poids'] <= 0) {
			return $this->json([
				'status' => 'error',
				'message' => 'Le poids doit être un nombre positif'
			], Response::HTTP_BAD_REQUEST);
		}

		try {
			$colis = new COLIS();
			$colis->setNom($data['nom']);
			$colis->setHauteur((float)$data['hauteur']);
			$colis->setLongueur((float)$data['longueur']);
			$colis->setLargeur((float)$data['largeur']);
			$colis->setPoids((float)$data['poids']);
			$colis->setInfos($data['infos'] ?? null);
			$colis->setCouleurMaj($data['couleur_maj'] ?? null);
			$colis->setMateriauMaj($data['materiau_maj'] ?? null);
			$colis->setFragile(isset($data['fragile']) && ($data['fragile'] === true || $data['fragile'] === 'true' || $data['fragile'] === '1'));
			$colis->setCompteSubmit($user);

			$this->entityManager->persist($colis);
			$this->entityManager->flush();

			// Logger la création
			$this->apiLogger->logCreate('COLIS', $colis->getId(), $user, [
				'nom' => $colis->getNom(),
				'poids' => $colis->getPoids(),
				'dimensions' => $colis->getLongueur() . 'x' . $colis->getLargeur() . 'x' . $colis->getHauteur(),
				'couleur_maj' => $colis->getCouleurMaj(),
				'materiau_maj' => $colis->getMateriauMaj(),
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
					'infos' => $colis->getInfos(),
					'couleur_maj' => $colis->getCouleurMaj(),
					'materiau_maj' => $colis->getMateriauMaj(),
					'fragile' => $colis->isFragile(),
					'compte_submit_id' => $colis->getCompteSubmit()->getId()
				]
			], Response::HTTP_CREATED);
		} catch (\Exception $e) {
			return $this->json([
				'status' => 'error',
				'message' => 'Erreur lors de la création : ' . $e->getMessage()
			], Response::HTTP_INTERNAL_SERVER_ERROR);
		}
	}

	#[Route('/{id}', name: 'api_colis_personal_update', methods: ['PUT'])]
	public function update(int $id, Request $request): JsonResponse
	{
		$colis = $this->colisRepository->find($id);

		if (!$colis) {
			return $this->json([
				'status' => 'error',
				'message' => 'Colis non trouvé'
			], Response::HTTP_NOT_FOUND);
		}

		// Vérifier que l'utilisateur est propriétaire du colis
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
				'message' => 'Vous n\'êtes pas autorisé à modifier ce colis'
			], Response::HTTP_FORBIDDEN);
		}

		// 🔧 CORRECTION : Gérer les données JSON et FormData
		$data = json_decode($request->getContent(), true);
		if (!$data) {
			// Fallback vers les données de formulaire
			$data = $request->request->all();
		}

		// 🔧 DEBUG : Afficher les données reçues
		error_log("🔍 [COLIS UPDATE] Données reçues : " . json_encode($data));

		// Sauvegarder les anciennes données pour le log
		$oldData = [
			'nom' => $colis->getNom(),
			'poids' => $colis->getPoids(),
			'dimensions' => $colis->getLongueur() . 'x' . $colis->getLargeur() . 'x' . $colis->getHauteur(),
			'couleur_maj' => $colis->getCouleurMaj(),
			'materiau_maj' => $colis->getMateriauMaj(),
			'fragile' => $colis->isFragile()
		];

		// Validation des champs requis
		$required = ['nom', 'hauteur', 'longueur', 'largeur', 'poids'];
		foreach ($required as $field) {
			if (!isset($data[$field]) || empty($data[$field])) {
				return $this->json([
					'status' => 'error',
					'message' => "Le champ '$field' est requis",
					'missing_field' => $field,
					'received_data' => $data
				], Response::HTTP_BAD_REQUEST);
			}
		}

		// Validation du poids
		if (!is_numeric($data['poids']) || $data['poids'] <= 0) {
			return $this->json([
				'status' => 'error',
				'message' => 'Le poids doit être un nombre positif'
			], Response::HTTP_BAD_REQUEST);
		}

		try {
			// Mettre à jour le colis
			$colis->setNom($data['nom']);
			$colis->setHauteur((float)$data['hauteur']);
			$colis->setLongueur((float)$data['longueur']);
			$colis->setLargeur((float)$data['largeur']);
			$colis->setPoids((float)$data['poids']);
			$colis->setInfos($data['infos'] ?? null);
			$colis->setCouleurMaj($data['couleur_maj'] ?? null);
			$colis->setMateriauMaj($data['materiau_maj'] ?? null);
			$colis->setFragile(isset($data['fragile']) && ($data['fragile'] === true || $data['fragile'] === 'true' || $data['fragile'] === '1'));

			$this->entityManager->flush();

			// Logger la modification
			$this->apiLogger->logUpdate('COLIS', $colis->getId(), $colis->getCompteSubmit(), $oldData, [
				'nom' => $colis->getNom(),
				'poids' => $colis->getPoids(),
				'dimensions' => $colis->getLongueur() . 'x' . $colis->getLargeur() . 'x' . $colis->getHauteur(),
				'couleur_maj' => $colis->getCouleurMaj(),
				'materiau_maj' => $colis->getMateriauMaj(),
				'fragile' => $colis->isFragile()
			]);

			return $this->json([
				'status' => 'success',
				'message' => 'Colis modifié avec succès',
				'data' => [
					'id' => $colis->getId(),
					'nom' => $colis->getNom(),
					'hauteur' => $colis->getHauteur(),
					'longueur' => $colis->getLongueur(),
					'largeur' => $colis->getLargeur(),
					'poids' => $colis->getPoids(),
					'infos' => $colis->getInfos(),
					'couleur_maj' => $colis->getCouleurMaj(),
					'materiau_maj' => $colis->getMateriauMaj(),
					'fragile' => $colis->isFragile(),
					'compte_submit_id' => $colis->getCompteSubmit()->getId()
				]
			], Response::HTTP_OK);
		} catch (\Exception $e) {
			return $this->json([
				'status' => 'error',
				'message' => 'Erreur lors de la modification : ' . $e->getMessage()
			], Response::HTTP_INTERNAL_SERVER_ERROR);
		}
	}

	#[Route('/{id}', name: 'api_colis_personal_delete', methods: ['DELETE'])]
	public function delete(int $id, Request $request): JsonResponse
	{
		$colis = $this->colisRepository->find($id);

		if (!$colis) {
			return $this->json([
				'status' => 'error',
				'message' => 'Colis non trouvé'
			], Response::HTTP_NOT_FOUND);
		}

		// Vérifier que l'utilisateur est propriétaire du colis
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
			// Vérifier si le colis est utilisé dans des annonces
			$annoncesCount = $this->entityManager->createQuery(
				'SELECT COUNT(al) FROM App\Entity\ANNONCESLIVRAISONS al WHERE al.colis = :colis'
			)->setParameter('colis', $colis)->getSingleScalarResult();

			if ($annoncesCount > 0) {
				return $this->json([
					'status' => 'error',
					'message' => 'Impossible de supprimer ce colis car il est utilisé dans des annonces'
				], Response::HTTP_BAD_REQUEST);
			}

			// Logger la suppression
			$this->apiLogger->logDelete('COLIS', $colis->getId(), $colis->getCompteSubmit(), [
				'nom' => $colis->getNom(),
				'poids' => $colis->getPoids(),
				'dimensions' => $colis->getLongueur() . 'x' . $colis->getLargeur() . 'x' . $colis->getHauteur()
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
}
