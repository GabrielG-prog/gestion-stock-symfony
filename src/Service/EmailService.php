<?php

namespace App\Service;

use App\Entity\Materiel;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;
use Psr\Log\LoggerInterface;

class EmailService
{
    private MailerInterface $mailer;
    private string $adminEmail;
    private LoggerInterface $logger;

    public function __construct(
        MailerInterface $mailer,
        string $adminEmail,
        LoggerInterface $logger
    ) {
        $this->mailer = $mailer;
        $this->adminEmail = $adminEmail;
        $this->logger = $logger;
        
        error_log("EmailService initialisé avec admin email: " . $adminEmail);
    }

    public function sendStockAlertEmail(Materiel $materiel): void
    {
        error_log("Début de sendStockAlertEmail pour matériel #" . $materiel->getId());
        
        try {
            $email = (new Email())
                ->from('noreply@beware.com')
                ->to($this->adminEmail)
                ->subject('⚠️ Alerte Stock - Rupture de stock')
                ->html($this->getEmailTemplate($materiel));

            error_log("Email créé, tentative d'envoi...");
            
            $this->mailer->send($email);
            
            error_log("Email envoyé avec succès !");
            
            $this->logger->info('Email d\'alerte de stock envoyé', [
                'materiel_id' => $materiel->getId(),
                'materiel_nom' => $materiel->getNom(),
                'admin_email' => $this->adminEmail
            ]);
        } catch (\Exception $e) {
            error_log("ERREUR lors de l'envoi de l'email: " . $e->getMessage());
            error_log("Stack trace: " . $e->getTraceAsString());
            
            $this->logger->error('Erreur lors de l\'envoi de l\'email d\'alerte', [
                'error' => $e->getMessage(),
                'materiel_id' => $materiel->getId()
            ]);
            
            throw $e;
        }
    }

    private function getEmailTemplate(Materiel $materiel): string
    {
        return sprintf('
            <!DOCTYPE html>
            <html>
            <head>
                <meta charset="UTF-8">
                <style>
                    body {
                        font-family: Arial, sans-serif;
                        line-height: 1.6;
                        color: #333;
                        max-width: 600px;
                        margin: 0 auto;
                        padding: 20px;
                    }
                    .header {
                        background-color: #dc3545;
                        color: white;
                        padding: 20px;
                        border-radius: 5px 5px 0 0;
                        text-align: center;
                    }
                    .content {
                        background-color: #f8f9fa;
                        padding: 30px;
                        border: 1px solid #dee2e6;
                        border-radius: 0 0 5px 5px;
                    }
                    .alert-box {
                        background-color: #fff3cd;
                        border-left: 4px solid #ffc107;
                        padding: 15px;
                        margin: 20px 0;
                    }
                    .materiel-info {
                        background-color: white;
                        padding: 20px;
                        border-radius: 5px;
                        margin-top: 20px;
                    }
                    .materiel-info table {
                        width: 100%%;
                        border-collapse: collapse;
                    }
                    .materiel-info td {
                        padding: 10px;
                        border-bottom: 1px solid #dee2e6;
                    }
                    .materiel-info td:first-child {
                        font-weight: bold;
                        width: 40%%;
                    }
                    .footer {
                        text-align: center;
                        margin-top: 30px;
                        color: #6c757d;
                        font-size: 12px;
                    }
                </style>
            </head>
            <body>
                <div class="header">
                    <h1>⚠️ ALERTE STOCK</h1>
                </div>
                <div class="content">
                    <div class="alert-box">
                        <strong>Attention !</strong> Un article a atteint une quantité de 0 en stock.
                    </div>
                    
                    <p>Bonjour,</p>
                    <p>Le matériel suivant est maintenant en <strong>rupture de stock</strong> :</p>
                    
                    <div class="materiel-info">
                        <h3>📦 Détails du matériel</h3>
                        <table>
                            <tr>
                                <td>ID</td>
                                <td>#%d</td>
                            </tr>
                            <tr>
                                <td>Nom</td>
                                <td><strong>%s</strong></td>
                            </tr>
                            <tr>
                                <td>Prix HT</td>
                                <td>%s €</td>
                            </tr>
                            <tr>
                                <td>TVA</td>
                                <td>%s</td>
                            </tr>
                            <tr>
                                <td>Prix TTC</td>
                                <td><strong>%s €</strong></td>
                            </tr>
                            <tr>
                                <td>Quantité actuelle</td>
                                <td><span style="color: #dc3545; font-weight: bold;">0</span></td>
                            </tr>
                            <tr>
                                <td>Date</td>
                                <td>%s</td>
                            </tr>
                        </table>
                    </div>
                    
                    <p style="margin-top: 20px;">
                        <strong>Action recommandée :</strong> Vérifiez si vous devez commander ce matériel.
                    </p>
                </div>
                <div class="footer">
                    <p>Cet email a été envoyé automatiquement par le système de gestion de stock Beware.</p>
                    <p>Merci de ne pas répondre à cet email.</p>
                </div>
            </body>
            </html>
        ',
            $materiel->getId(),
            htmlspecialchars($materiel->getNom()),
            number_format($materiel->getPrixHT(), 2, ',', ' '),
            $materiel->getTva() ? htmlspecialchars($materiel->getTva()->getLibelle()) : 'N/A',
            number_format($materiel->getPrixTTC(), 2, ',', ' '),
            (new \DateTime())->format('d/m/Y à H:i:s')
        );
    }
}