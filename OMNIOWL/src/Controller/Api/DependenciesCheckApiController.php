<?php

namespace App\Controller\Api;

use App\Entity\LIEUXCONNU;
use App\Entity\COLIS;
use App\Entity\TYPESPRESTATION;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api/dependencies')]
class DependenciesCheckApiController extends AbstractController
{
	private EntityManagerInterface $entityManager;

	public function __construct(EntityManagerInterface $entityManager)
	{
		$this->entityManager = $entityManager;
	}

	#[Route('/lieu/{id}', name: 'api_dependencies_lieu', methods: ['GET'])]
	public function checkLieuDependencies(int $id): JsonResponse
	{
		$lieu = $this->entityManager->getRepository(LIEUXCONNU::class)->find($id);

		if (!$lieu) {
			return $this->json([
				'status' => 'error',
				'message' => 'Lieu non trouvé'
			], Response::HTTP_NOT_FOUND);
		}

		try {
			// Vérifier dans les annonces (lieu de départ)
			$annoncesDepart = $this->entityManager->createQuery(
				'SELECT a.id, a.titre, a.statut FROM App\Entity\ANNONCES a WHERE a.lieu_depart_connu = :lieu'
			)->setParameter('lieu', $lieu)->getResult();

			// Vérifier dans les annonces de livraison (lieu d'arrivée)
			$annoncesArrivee = $this->entityManager->createQuery(
				'SELECT a.id, a.titre, a.statut FROM App\Entity\ANNONCES a 
                 JOIN App\Entity\ANNONCESLIVRAISONS al WITH al.annonce_parent = a.id 
                 WHERE al.lieu_arrivee = :lieu'
			)->setParameter('lieu', $lieu)->getResult();

			// Vérifier dans les annonces de trajet (lieu de destination)
			$annoncesDestination = $this->entityManager->createQuery(
				'SELECT a.id, a.titre, a.statut FROM App\Entity\ANNONCES a 
                 JOIN App\Entity\ANNONCESTRAJET at WITH at.annonce_parent = a.id 
                 WHERE at.lieu_destination = :lieu'
			)->setParameter('lieu', $lieu)->getResult();

			$totalAnnonces = count($annoncesDepart) + count($annoncesArrivee) + count($annoncesDestination);

			return $this->json([
				'status' => 'success',
				'data' => [
					'has_dependencies' => $totalAnnonces > 0,
					'total_dependencies' => $totalAnnonces,
					'annonces_depart' => $annoncesDepart,
					'annonces_arrivee' => $annoncesArrivee,
					'annonces_destination' => $annoncesDestination,
					'warning_message' => $totalAnnonces > 0 ?
						"Ce lieu est utilisé dans $totalAnnonces annonce(s). La modification peut affecter ces annonces." : null
				]
			]);
		} catch (\Exception $e) {
			return $this->json([
				'status' => 'error',
				'message' => 'Erreur lors de la vérification : ' . $e->getMessage()
			], Response::HTTP_INTERNAL_SERVER_ERROR);
		}
	}

	#[Route('/colis/{id}', name: 'api_dependencies_colis', methods: ['GET'])]
	public function checkColisDependencies(int $id): JsonResponse
	{
		$colis = $this->entityManager->getRepository(COLIS::class)->find($id);

		if (!$colis) {
			return $this->json([
				'status' => 'error',
				'message' => 'Colis non trouvé'
			], Response::HTTP_NOT_FOUND);
		}

		try {
			// Vérifier dans les annonces de livraison
			$annoncesLivraison = $this->entityManager->createQuery(
				'SELECT a.id, a.titre, a.statut FROM App\Entity\ANNONCES a 
                 JOIN App\Entity\ANNONCESLIVRAISONS al WITH al.annonce_parent = a.id 
                 WHERE al.colis = :colis'
			)->setParameter('colis', $colis)->getResult();

			$totalAnnonces = count($annoncesLivraison);

			return $this->json([
				'status' => 'success',
				'data' => [
					'has_dependencies' => $totalAnnonces > 0,
					'total_dependencies' => $totalAnnonces,
					'annonces_livraison' => $annoncesLivraison,
					'warning_message' => $totalAnnonces > 0 ?
						"Ce colis est utilisé dans $totalAnnonces annonce(s) de livraison. La modification peut affecter ces annonces." : null
				]
			]);
		} catch (\Exception $e) {
			return $this->json([
				'status' => 'error',
				'message' => 'Erreur lors de la vérification : ' . $e->getMessage()
			], Response::HTTP_INTERNAL_SERVER_ERROR);
		}
	}

	#[Route('/type-prestation/{id}', name: 'api_dependencies_type_prestation', methods: ['GET'])]
	public function checkTypePrestationDependencies(int $id): JsonResponse
	{
		$typePrestation = $this->entityManager->getRepository(TYPESPRESTATION::class)->find($id);

		if (!$typePrestation) {
			return $this->json([
				'status' => 'error',
				'message' => 'Type de prestation non trouvé'
			], Response::HTTP_NOT_FOUND);
		}

		try {
			// Vérifier dans les annonces de prestation
			$annoncesPrestation = $this->entityManager->createQuery(
				'SELECT a.id, a.titre, a.statut FROM App\Entity\ANNONCES a 
                 JOIN App\Entity\ANNONCESPRESTATAIRE ap WITH ap.annonce_parent = a.id 
                 WHERE ap.type_presta = :type'
			)->setParameter('type', $typePrestation)->getResult();

			$totalAnnonces = count($annoncesPrestation);

			return $this->json([
				'status' => 'success',
				'data' => [
					'has_dependencies' => $totalAnnonces > 0,
					'total_dependencies' => $totalAnnonces,
					'annonces_prestation' => $annoncesPrestation,
					'warning_message' => $totalAnnonces > 0 ?
						"Ce type de prestation est utilisé dans $totalAnnonces annonce(s) de prestation. La modification peut affecter ces annonces." : null
				]
			]);
		} catch (\Exception $e) {
			return $this->json([
				'status' => 'error',
				'message' => 'Erreur lors de la vérification : ' . $e->getMessage()
			], Response::HTTP_INTERNAL_SERVER_ERROR);
		}
	}

	#[Route('/bulk-check', name: 'api_dependencies_bulk_check', methods: ['POST'])]
	public function bulkCheck(Request $request): JsonResponse
	{
		$data = json_decode($request->getContent(), true);

		if (!$data || !isset($data['checks'])) {
			return $this->json([
				'status' => 'error',
				'message' => 'Format de données invalide'
			], Response::HTTP_BAD_REQUEST);
		}

		$results = [];

		try {
			foreach ($data['checks'] as $check) {
				$type = $check['type'] ?? null;
				$id = $check['id'] ?? null;

				if (!$type || !$id) {
					continue;
				}

				switch ($type) {
					case 'lieu':
						$response = $this->checkLieuDependencies($id);
						break;
					case 'colis':
						$response = $this->checkColisDependencies($id);
						break;
					case 'type-prestation':
						$response = $this->checkTypePrestationDependencies($id);
						break;
					default:
						continue 2;
				}

				$responseData = json_decode($response->getContent(), true);
				$results[] = [
					'type' => $type,
					'id' => $id,
					'result' => $responseData
				];
			}

			return $this->json([
				'status' => 'success',
				'data' => $results
			]);
		} catch (\Exception $e) {
			return $this->json([
				'status' => 'error',
				'message' => 'Erreur lors de la vérification groupée : ' . $e->getMessage()
			], Response::HTTP_INTERNAL_SERVER_ERROR);
		}
	}
}
