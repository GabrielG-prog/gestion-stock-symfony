<?php

namespace App\Controller;

use Dompdf\Dompdf;
use Dompdf\Options;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;
use App\Entity\Materiel;
use App\Form\MaterielType;
use App\Repository\MaterielRepository;
use App\Repository\TvaRepository;
use App\Service\EmailService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class MaterielController extends AbstractController
{
    #[Route('/materiel', name: 'app_materiel')]
    public function index(): Response
    {
        return $this->render('materiel/index.html.twig');
    }

    #[Route('/materiel/datatable', name: 'app_materiel_datatable', methods: ['POST'])]
    public function datatable(Request $request, MaterielRepository $materielRepository): JsonResponse
    {
        try {
            // Récupération des paramètres DataTables
            $draw = (int) $request->request->get('draw', 1);
            $start = (int) $request->request->get('start', 0);
            $length = (int) $request->request->get('length', 10);
            
            // Récupération du paramètre search
            $searchArray = $request->request->all('search');
            $searchValue = $searchArray['value'] ?? '';
            
            // Récupération de l'ordre
            $orderArray = $request->request->all('order');
            $orderColumn = (int) ($orderArray[0]['column'] ?? 0);
            $orderDir = $orderArray[0]['dir'] ?? 'asc';

            // Mapping des colonnes
            $columns = ['id', 'nom', 'prixHT', 'tva', 'prixTTC', 'quantite', 'dateCreation', 'actions'];
            $orderBy = $columns[$orderColumn] ?? 'id';

            // Ne pas afficher les matériels avec quantité = 0
            $qb = $materielRepository->createQueryBuilder('m')
                ->leftJoin('m.tva', 't')
                ->addSelect('t')
                ->andWhere('m.quantite > 0');

            // Total des enregistrements
            $totalRecords = $materielRepository->createQueryBuilder('m')
                ->select('COUNT(m.id)')
                ->where('m.quantite > 0')
                ->getQuery()
                ->getSingleScalarResult();

            // Recherche
            if (!empty($searchValue)) {
                $qb->andWhere('m.nom LIKE :search OR t.libelle LIKE :search')
                   ->setParameter('search', '%' . $searchValue . '%');
            }

            // Comptage des enregistrements filtrés
            $countQb = clone $qb;
            $recordsFiltered = (int) $countQb->select('COUNT(DISTINCT m.id)')
                ->getQuery()
                ->getSingleScalarResult();

            // Tri
            if ($orderBy !== 'actions') {
                if ($orderBy === 'tva') {
                    $qb->orderBy('t.libelle', $orderDir);
                } else {
                    $qb->orderBy('m.' . $orderBy, $orderDir);
                }
            }

            // Pagination
            $qb->setFirstResult($start)
               ->setMaxResults($length);

            $materiels = $qb->getQuery()->getResult();

            // Formatage des données
            $data = [];
            foreach ($materiels as $materiel) {
                $data[] = [
                    'id' => $materiel->getId(),
                    'nom' => $materiel->getNom(),
                    'prixHT' => number_format($materiel->getPrixHT(), 2, ',', ' ') . ' €',
                    'tva' => $materiel->getTva() ? $materiel->getTva()->getLibelle() : 'N/A',
                    'prixTTC' => number_format($materiel->getPrixTTC(), 2, ',', ' ') . ' €',
                    'quantite' => $materiel->getQuantite(),
                    'dateCreation' => $materiel->getDateCreation()->format('d/m/Y H:i'),
                    'actions' => '
                        <button class="btn btn-primary btn-sm btn-voir" data-id="' . $materiel->getId() . '">
                            <i class="bi bi-eye"></i> Voir
                        </button>
                        <a href="' . $this->generateUrl('app_materiel_edit', ['id' => $materiel->getId()]) . '" class="btn btn-warning btn-sm">
                            <i class="bi bi-pencil"></i> Modifier
                        </a>
                        <button class="btn btn-danger btn-sm btn-decrementer" data-id="' . $materiel->getId() . '">
                            <i class="bi bi-dash-circle"></i> Décrémenter
                        </button>
                    '
                ];
            }

            return new JsonResponse([
                'draw' => $draw,
                'recordsTotal' => $totalRecords,
                'recordsFiltered' => $recordsFiltered,
                'data' => $data
            ]);

        } catch (\Exception $e) {
            return new JsonResponse([
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ], 500);
        }
    }

    #[Route('/materiel/nouveau', name: 'app_materiel_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager): Response
    {
        $materiel = new Materiel();
        $form = $this->createForm(MaterielType::class, $materiel);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $materiel->setDateCreation(new \DateTime());
            $entityManager->persist($materiel);
            $entityManager->flush();

            $this->addFlash('success', 'Le matériel a été créé avec succès.');
            return $this->redirectToRoute('app_materiel');
        }

        return $this->render('materiel/form.html.twig', [
            'form' => $form->createView(),
            'materiel' => $materiel,
            'isEdit' => false
        ]);
    }

    #[Route('/materiel/{id}/modifier', name: 'app_materiel_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, Materiel $materiel, EntityManagerInterface $entityManager): Response
    {
        $form = $this->createForm(MaterielType::class, $materiel);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();

            $this->addFlash('success', 'Le matériel a été modifié avec succès.');
            return $this->redirectToRoute('app_materiel');
        }

        return $this->render('materiel/form.html.twig', [
            'form' => $form->createView(),
            'materiel' => $materiel,
            'isEdit' => true
        ]);
    }

    #[Route('/materiel/{id}/decrementer', name: 'app_materiel_decrement', methods: ['POST'])]
    public function decrement(
        int $id, 
        MaterielRepository $materielRepository, 
        EntityManagerInterface $entityManager,
        EmailService $emailService
    ): JsonResponse
    {
        try {
            $materiel = $materielRepository->find($id);

            if (!$materiel) {
                return new JsonResponse([
                    'success' => false,
                    'message' => 'Matériel non trouvé'
                ], 404);
            }

            $quantiteActuelle = $materiel->getQuantite();

            if ($quantiteActuelle > 0) {
                $materiel->setQuantite($quantiteActuelle - 1);
                $entityManager->flush();

                $nouvelleQuantite = $materiel->getQuantite();

                error_log("Quantité après décrémentation: " . $nouvelleQuantite);

                // Si la quantité atteint 0, envoyer un email d'alerte
                if ($nouvelleQuantite === 0) {
                    error_log("Tentative d'envoi d'email pour le matériel #" . $materiel->getId());
                    try {
                        $emailService->sendStockAlertEmail($materiel);
                        error_log("Email envoyé avec succès");
                    } catch (\Exception $e) {
                        error_log("Erreur lors de l'envoi de l'email: " . $e->getMessage());
                    }
                }

                return new JsonResponse([
                    'success' => true,
                    'quantite' => $nouvelleQuantite,
                    'message' => $nouvelleQuantite === 0 
                        ? 'Le matériel a été retiré de la liste (quantité = 0). Un email d\'alerte a été envoyé à l\'administrateur.' 
                        : 'Quantité décrémentée avec succès',
                    'debug' => [
                        'quantite_actuelle' => $quantiteActuelle,
                        'nouvelle_quantite' => $nouvelleQuantite,
                        'email_envoye' => $nouvelleQuantite === 0
                    ]
                ]);
            }

            return new JsonResponse([
                'success' => false,
                'message' => 'La quantité est déjà à 0'
            ], 400);

        } catch (\Exception $e) {
            error_log("Exception dans decrement: " . $e->getMessage());
            return new JsonResponse([
                'success' => false,
                'message' => 'Erreur lors de la décrémentation : ' . $e->getMessage()
            ], 500);
        }
    }

    #[Route('/materiel/{id}', name: 'app_materiel_show', methods: ['GET'])]
    public function show(int $id, MaterielRepository $materielRepository): JsonResponse
    {
        $materiel = $materielRepository->find($id);

        if (!$materiel) {
            return new JsonResponse(['error' => 'Matériel non trouvé'], 404);
        }

        return new JsonResponse([
            'id' => $materiel->getId(),
            'nom' => $materiel->getNom(),
            'prixHT' => number_format($materiel->getPrixHT(), 2, ',', ' ') . ' €',
            'tva' => $materiel->getTva() ? $materiel->getTva()->getLibelle() : 'N/A',
            'tauxTva' => $materiel->getTva() ? ($materiel->getTva()->getValeur() * 100) . '%' : 'N/A',
            'prixTTC' => number_format($materiel->getPrixTTC(), 2, ',', ' ') . ' €',
            'quantite' => $materiel->getQuantite(),
            'dateCreation' => $materiel->getDateCreation()->format('d/m/Y à H:i:s'),
        ]);
    }

    #[Route('/materiel/tva/{id}', name: 'app_materiel_get_tva', methods: ['GET'])]
    public function getTva(int $id, TvaRepository $tvaRepository): JsonResponse
    {
        $tva = $tvaRepository->find($id);

        if (!$tva) {
            return new JsonResponse(['error' => 'TVA non trouvée'], 404);
        }

        return new JsonResponse([
            'valeur' => $tva->getValeur()
        ]);
    }

    #[Route('/materiel/{id}/pdf', name: 'app_materiel_pdf', methods: ['GET'])]
    public function pdf(int $id, MaterielRepository $materielRepository): Response
    {
        $materiel = $materielRepository->find($id);
        if (!$materiel) {
            throw $this->createNotFoundException('Matériel non trouvé');
        }

        $html = $this->renderView('pdf/materiel_detail.pdf.twig', [
            'materiel' => [
                'id' => $materiel->getId(),
                'nom' => $materiel->getNom(),
                'prixHT' => number_format($materiel->getPrixHT(), 2, ',', ' ') . ' €',
                'tva' => $materiel->getTva() ? $materiel->getTva()->getLibelle() : 'N/A',
                'prixTTC' => number_format($materiel->getPrixTTC(), 2, ',', ' ') . ' €',
                'quantite' => $materiel->getQuantite(),
                'dateCreation' => $materiel->getDateCreation()->format('d/m/Y H:i'),
            ]
        ]);

        // Configuration Dompdf
        $options = new Options();
        $options->set('defaultFont', 'Arial');
        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        $pdfOutput = $dompdf->output();

        $response = new \Symfony\Component\HttpFoundation\Response($pdfOutput);

        $disposition = $response->headers->makeDisposition(
            ResponseHeaderBag::DISPOSITION_ATTACHMENT,
            "materiel_{$materiel->getId()}.pdf"
        );

        $response->headers->set('Content-Type', 'application/pdf');
        $response->headers->set('Content-Disposition', $disposition);

        return $response;
    }
}