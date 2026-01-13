<?php

namespace App\Command;

use App\Repository\MaterielRepository;
use App\Service\EmailService;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:test-email',
    description: 'Test l\'envoi d\'email d\'alerte de stock',
)]
class TestEmailCommand extends Command
{
    private EmailService $emailService;
    private MaterielRepository $materielRepository;

    public function __construct(EmailService $emailService, MaterielRepository $materielRepository)
    {
        parent::__construct();
        $this->emailService = $emailService;
        $this->materielRepository = $materielRepository;
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        // Récupérer le premier matériel
        $materiel = $this->materielRepository->findOneBy([]);

        if (!$materiel) {
            $io->error('Aucun matériel trouvé dans la base de données');
            return Command::FAILURE;
        }

        $io->info('Envoi d\'un email de test pour le matériel : ' . $materiel->getNom());

        try {
            $this->emailService->sendStockAlertEmail($materiel);
            $io->success('Email envoyé avec succès ! Vérifiez Mailpit sur http://localhost:8025');
        } catch (\Exception $e) {
            $io->error('Erreur lors de l\'envoi : ' . $e->getMessage());
            $io->error('Trace : ' . $e->getTraceAsString());
            return Command::FAILURE;
        }

        return Command::SUCCESS;
    }
}