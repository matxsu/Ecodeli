<?php

namespace App\Command;

use App\Entity\COMPTE;
use App\Entity\TYPESPRESTATION;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
	name: 'app:update-types-prestation',
	description: 'Met à jour les types de prestations existants pour leur assigner un compte par défaut',
)]
class UpdateTypesPrestatationCommand extends Command
{
	private EntityManagerInterface $entityManager;

	public function __construct(EntityManagerInterface $entityManager)
	{
		$this->entityManager = $entityManager;
		parent::__construct();
	}

	protected function configure(): void
	{
		$this
			->addOption('compte-id', null, InputOption::VALUE_REQUIRED, 'ID du compte à assigner aux types existants')
			->setHelp('Cette commande assigne un compte par défaut aux types de prestations qui n\'en ont pas.');
	}

	protected function execute(InputInterface $input, OutputInterface $output): int
	{
		$io = new SymfonyStyle($input, $output);

		// Récupérer l'ID du compte depuis l'option ou demander à l'utilisateur
		$compteId = $input->getOption('compte-id');

		if (!$compteId) {
			// Afficher les comptes disponibles
			$comptes = $this->entityManager->getRepository(COMPTE::class)->findAll();

			if (empty($comptes)) {
				$io->error('Aucun compte trouvé dans la base de données.');
				return Command::FAILURE;
			}

			$io->section('Comptes disponibles :');
			foreach ($comptes as $compte) {
				$io->writeln(sprintf(
					'ID: %d - Email: %s - Nom: %s %s',
					$compte->getId(),
					$compte->getEmail(),
					$compte->getPrenom(),
					$compte->getNom()
				));
			}

			$compteId = $io->ask('Entrez l\'ID du compte à utiliser par défaut');
		}

		// Vérifier que le compte existe
		$compte = $this->entityManager->getRepository(COMPTE::class)->find($compteId);
		if (!$compte) {
			$io->error(sprintf('Aucun compte trouvé avec l\'ID %s', $compteId));
			return Command::FAILURE;
		}

		// Récupérer les types de prestations sans compte_submit
		$typesRepository = $this->entityManager->getRepository(TYPESPRESTATION::class);
		$typesSansCompte = $typesRepository->createQueryBuilder('t')
			->where('t.compte_submit IS NULL')
			->getQuery()
			->getResult();

		if (empty($typesSansCompte)) {
			$io->success('Tous les types de prestations ont déjà un compte assigné.');
			return Command::SUCCESS;
		}

		$io->section(sprintf('Mise à jour de %d types de prestations...', count($typesSansCompte)));

		$updated = 0;
		foreach ($typesSansCompte as $type) {
			$type->setCompteSubmit($compte);
			$this->entityManager->persist($type);
			$updated++;

			$io->writeln(sprintf(
				'✓ Type "%s" assigné au compte %s',
				$type->getNom(),
				$compte->getEmail()
			));
		}

		// Sauvegarder les modifications
		$this->entityManager->flush();

		$io->success(sprintf('%d types de prestations ont été mis à jour avec succès.', $updated));

		return Command::SUCCESS;
	}
}
