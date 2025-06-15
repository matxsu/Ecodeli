<?php

namespace App\Controller;

use App\Entity\COMPTE;
use App\Entity\TYPESPRESTATION;
use App\Entity\ANNONCESPRESTATAIRE;
use App\Repository\TYPESPRESTATIONRepository;
use App\Repository\ANNONCESPRESTATAIRERepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/dashboard/prestations')]
class PrestationsDashboardController extends AbstractController
{
	private EntityManagerInterface $entityManager;
	private TYPESPRESTATIONRepository $typesRepository;
	private ANNONCESPRESTATAIRERepository $annoncesRepository;

	public function __construct(
		EntityManagerInterface $entityManager,
		TYPESPRESTATIONRepository $typesRepository,
		ANNONCESPRESTATAIRERepository $annoncesRepository
	) {
		$this->entityManager = $entityManager;
		$this->typesRepository = $typesRepository;
		$this->annoncesRepository = $annoncesRepository;
	}

	#[Route('', name: 'prestations_dashboard')]
	public function index(Request $request): Response
	{
		$session = $request->getSession();

		if (!$session->has('user_id')) {
			return $this->redirectToRoute('login_page');
		}

		$userId = $session->get('user_id');
		$user = $this->entityManager->getRepository(COMPTE::class)->find($userId);

		if (!$user) {
			$session->clear();
			return $this->redirectToRoute('login_page');
		}

		// Récupérer les statistiques des prestations
		$stats = $this->getPrestationsStats($user);

		// Récupérer les types de prestations
		$typesPrestation = $this->typesRepository->findBy([], ['nom' => 'ASC']);

		// Récupérer les annonces de prestations de l'utilisateur
		$annoncesPrestation = $this->annoncesRepository->createQueryBuilder('ap')
			->join('ap.annonce_parent', 'a')
			->where('a.auteur = :user')
			->setParameter('user', $user)
			->orderBy('a.timestamp_upload', 'DESC')
			->setMaxResults(10)
			->getQuery()
			->getResult();

		return $this->render('dashboard/prestations.html.twig', [
			'user' => $user,
			'stats' => $stats,
			'types_prestation' => $typesPrestation,
			'annonces_prestation' => $annoncesPrestation,
		]);
	}

	#[Route('/types', name: 'prestations_types_management')]
	public function typesManagement(Request $request): Response
	{
		$session = $request->getSession();

		if (!$session->has('user_id')) {
			return $this->redirectToRoute('login_page');
		}

		$userId = $session->get('user_id');
		$user = $this->entityManager->getRepository(COMPTE::class)->find($userId);

		if (!$user) {
			$session->clear();
			return $this->redirectToRoute('login_page');
		}

		// Récupérer tous les types de prestations avec statistiques d'utilisation
		$typesWithStats = $this->getTypesWithStats();

		return $this->render('dashboard/prestations_types.html.twig', [
			'user' => $user,
			'types_with_stats' => $typesWithStats,
		]);
	}

	private function getPrestationsStats(COMPTE $user): array
	{
		$qb = $this->entityManager->createQueryBuilder();

		// Total des annonces de prestations de l'utilisateur
		$totalAnnonces = $qb->select('COUNT(ap.id)')
			->from(ANNONCESPRESTATAIRE::class, 'ap')
			->join('ap.annonce_parent', 'a')
			->where('a.auteur = :user')
			->setParameter('user', $user)
			->getQuery()
			->getSingleScalarResult();

		// Annonces actives
		$annoncesActives = $qb->select('COUNT(ap.id)')
			->from(ANNONCESPRESTATAIRE::class, 'ap')
			->join('ap.annonce_parent', 'a')
			->where('a.auteur = :user')
			->andWhere('a.statut = :statut')
			->setParameter('user', $user)
			->setParameter('statut', 'active')
			->getQuery()
			->getSingleScalarResult();

		// Types de prestations les plus utilisés par l'utilisateur
		$topTypes = $qb->select('tp.nom, COUNT(ap.id) as count')
			->from(ANNONCESPRESTATAIRE::class, 'ap')
			->join('ap.annonce_parent', 'a')
			->join('ap.type_presta', 'tp')
			->where('a.auteur = :user')
			->setParameter('user', $user)
			->groupBy('tp.id')
			->orderBy('count', 'DESC')
			->setMaxResults(5)
			->getQuery()
			->getResult();

		// Prix moyen des prestations de l'utilisateur
		$prixMoyen = $qb->select('AVG(a.prix)')
			->from(ANNONCESPRESTATAIRE::class, 'ap')
			->join('ap.annonce_parent', 'a')
			->where('a.auteur = :user')
			->setParameter('user', $user)
			->getQuery()
			->getSingleScalarResult();

		return [
			'total_annonces' => $totalAnnonces,
			'annonces_actives' => $annoncesActives,
			'top_types' => $topTypes,
			'prix_moyen' => round($prixMoyen ?? 0, 2),
		];
	}

	private function getTypesWithStats(): array
	{
		$qb = $this->entityManager->createQueryBuilder();

		// Récupérer tous les types avec le nombre d'annonces associées
		$typesWithStats = $qb->select('tp.id, tp.nom, tp.description, COUNT(ap.id) as usage_count')
			->from(TYPESPRESTATION::class, 'tp')
			->leftJoin(ANNONCESPRESTATAIRE::class, 'ap', 'WITH', 'ap.type_presta = tp.id')
			->groupBy('tp.id')
			->orderBy('usage_count', 'DESC')
			->addOrderBy('tp.nom', 'ASC')
			->getQuery()
			->getResult();

		return $typesWithStats;
	}
}
