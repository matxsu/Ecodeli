<?php

namespace App\Controller;

use App\Entity\COMPTE;
use App\Entity\LIEUXCONNU;
use App\Entity\TYPESPRESTATION;
use App\Entity\COLIS;
use App\Repository\LIEUXCONNURepository;
use App\Repository\TYPESPRESTATIONRepository;
use App\Repository\COLISRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/dashboard/mes-donnees')]
class PersonalDataController extends AbstractController
{
	private EntityManagerInterface $entityManager;
	private LIEUXCONNURepository $lieuxRepository;
	private TYPESPRESTATIONRepository $typesRepository;
	private COLISRepository $colisRepository;

	public function __construct(
		EntityManagerInterface $entityManager,
		LIEUXCONNURepository $lieuxRepository,
		TYPESPRESTATIONRepository $typesRepository,
		COLISRepository $colisRepository
	) {
		$this->entityManager = $entityManager;
		$this->lieuxRepository = $lieuxRepository;
		$this->typesRepository = $typesRepository;
		$this->colisRepository = $colisRepository;
	}

	#[Route('', name: 'personal_data_dashboard')]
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

		// Récupérer les données personnelles de l'utilisateur
		$mesLieux = $this->lieuxRepository->findBy(['compte_submit' => $user], ['ville' => 'ASC']);
		$mesTypesPrestation = $this->typesRepository->findBy(['compte_submit' => $user], ['nom' => 'ASC']);
		$mesColis = $this->colisRepository->findBy(['compte_submit' => $user], ['nom' => 'ASC']);

		// Statistiques d'utilisation
		$stats = $this->getUsageStats($user);

		return $this->render('dashboard/personal_data.html.twig', [
			'user' => $user,
			'mes_lieux' => $mesLieux,
			'mes_types_prestation' => $mesTypesPrestation,
			'mes_colis' => $mesColis,
			'stats' => $stats,
		]);
	}

	#[Route('/lieux', name: 'personal_data_lieux')]
	public function lieux(Request $request): Response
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

		// Récupérer les lieux de l'utilisateur avec statistiques d'utilisation
		$lieuxWithStats = $this->getLieuxWithStats($user);

		return $this->render('dashboard/personal_data_lieux.html.twig', [
			'user' => $user,
			'lieux_with_stats' => $lieuxWithStats,
		]);
	}

	#[Route('/types-prestation', name: 'personal_data_types')]
	public function typesPrestation(Request $request): Response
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

		// Récupérer les types de prestations de l'utilisateur avec statistiques
		$typesWithStats = $this->getTypesWithStats($user);

		return $this->render('dashboard/personal_data_types.html.twig', [
			'user' => $user,
			'types_with_stats' => $typesWithStats,
		]);
	}

	#[Route('/colis', name: 'personal_data_colis')]
	public function colis(Request $request): Response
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

		// Récupérer les colis de l'utilisateur avec statistiques
		$colisWithStats = $this->getColisWithStats($user);

		return $this->render('dashboard/personal_data_colis.html.twig', [
			'user' => $user,
			'colis_with_stats' => $colisWithStats,
		]);
	}

	private function getUsageStats(COMPTE $user): array
	{
		$qb = $this->entityManager->createQueryBuilder();

		// Compter les lieux créés par l'utilisateur
		$totalLieux = $qb->select('COUNT(l.id)')
			->from(LIEUXCONNU::class, 'l')
			->where('l.compte_submit = :user')
			->setParameter('user', $user)
			->getQuery()
			->getSingleScalarResult();

		// Compter les types de prestations créés par l'utilisateur
		$totalTypes = $qb->select('COUNT(tp.id)')
			->from(TYPESPRESTATION::class, 'tp')
			->where('tp.compte_submit = :user')
			->setParameter('user', $user)
			->getQuery()
			->getSingleScalarResult();

		// Compter les colis créés par l'utilisateur
		$totalColis = $qb->select('COUNT(c.id)')
			->from(COLIS::class, 'c')
			->where('c.compte_submit = :user')
			->setParameter('user', $user)
			->getQuery()
			->getSingleScalarResult();

		return [
			'total_lieux' => $totalLieux,
			'total_types' => $totalTypes,
			'total_colis' => $totalColis,
		];
	}

	private function getLieuxWithStats(COMPTE $user): array
	{
		$qb = $this->entityManager->createQueryBuilder();

		// Récupérer les lieux avec le nombre d'utilisations dans les annonces
		$lieuxWithStats = $qb->select('l.id, l.num_rue, l.nom_rue, l.code_postal, l.ville, l.pays, 
			COUNT(DISTINCT al.id) + COUNT(DISTINCT at.id) as usage_count')
			->from(LIEUXCONNU::class, 'l')
			->leftJoin('App\Entity\ANNONCESLIVRAISONS', 'al', 'WITH', 'al.lieu_arrivee = l.id OR al.lieu_depart = l.id')
			->leftJoin('App\Entity\ANNONCESTRAJETS', 'at', 'WITH', 'at.lieu_destination = l.id OR at.lieu_depart = l.id')
			->where('l.compte_submit = :user')
			->setParameter('user', $user)
			->groupBy('l.id')
			->orderBy('usage_count', 'DESC')
			->addOrderBy('l.ville', 'ASC')
			->getQuery()
			->getResult();

		return $lieuxWithStats;
	}

	private function getTypesWithStats(COMPTE $user): array
	{
		$qb = $this->entityManager->createQueryBuilder();

		// Récupérer les types avec le nombre d'annonces associées
		$typesWithStats = $qb->select('tp.id, tp.nom, tp.description, COUNT(ap.id) as usage_count')
			->from(TYPESPRESTATION::class, 'tp')
			->leftJoin('App\Entity\ANNONCESPRESTATAIRE', 'ap', 'WITH', 'ap.type_presta = tp.id')
			->where('tp.compte_submit = :user')
			->setParameter('user', $user)
			->groupBy('tp.id')
			->orderBy('usage_count', 'DESC')
			->addOrderBy('tp.nom', 'ASC')
			->getQuery()
			->getResult();

		return $typesWithStats;
	}

	private function getColisWithStats(COMPTE $user): array
	{
		$qb = $this->entityManager->createQueryBuilder();

		// Récupérer les colis avec le nombre d'utilisations dans les annonces
		$colisWithStats = $qb->select('c.id, c.nom, c.description, c.poids, c.dimensions, COUNT(al.id) as usage_count')
			->from(COLIS::class, 'c')
			->leftJoin('App\Entity\ANNONCESLIVRAISONS', 'al', 'WITH', 'al.colis = c.id')
			->where('c.compte_submit = :user')
			->setParameter('user', $user)
			->groupBy('c.id')
			->orderBy('usage_count', 'DESC')
			->addOrderBy('c.nom', 'ASC')
			->getQuery()
			->getResult();

		return $colisWithStats;
	}
}
