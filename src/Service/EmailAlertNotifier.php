<?php

namespace App\Service;

use App\Repository\EmailContactRepository;
use App\Repository\UserRepository;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;

class EmailAlertNotifier implements AlertNotifierInterface
{
    private string $baseUrl;

    public function __construct(
        private MailerInterface $mailer,
        private EmailContactRepository $contactRepository,
        private UserRepository $userRepository,
        private string $from,
        private string $recipients
    ) {
        $this->baseUrl = $_ENV['APP_URL'] ?? 'https://intranet.securitydashboard.fr';
    }

    public function notify(string $message): void
    {
        $emails = $this->contactRepository->findActiveEmailsByType('deconnexion_inactivite');

        if (empty($emails)) {
            $emails = array_filter(array_map('trim', explode(',', $this->recipients)));
        }

        if (empty($emails)) {
            return;
        }

        $now = new \DateTimeImmutable();
        $body = $this->buildHtmlEmail($message, $now);

        foreach ($emails as $recipient) {
            $email = (new Email())
                ->from($this->from)
                ->to($recipient)
                ->subject('ALERTE INACTIVITE - TWV Intranet')
                ->html($body);

            $this->mailer->send($email);
        }
    }

    private function buildHtmlEmail(string $message, \DateTimeImmutable $now): string
    {
        // Récupérer les utilisateurs récemment actifs (dernières 24h)
        $recentUsers = $this->userRepository->createQueryBuilder('u')
            ->where('u.lastActivityAt IS NOT NULL')
            ->orderBy('u.lastActivityAt', 'DESC')
            ->setMaxResults(20)
            ->getQuery()
            ->getResult();

        // Construire les lignes utilisateurs
        $userRows = '';
        foreach ($recentUsers as $user) {
            $lastActivity = $user->getLastActivityAt();
            if (!$lastActivity) {
                continue;
            }

            $diff = $now->getTimestamp() - $lastActivity->getTimestamp();
            $minutesAgo = intdiv($diff, 60);

            if ($minutesAgo < 5) {
                $statusColor = '#28a745';
                $statusLabel = 'En ligne';
                $statusBg = 'rgba(40, 167, 69, 0.1)';
            } elseif ($minutesAgo < 30) {
                $statusColor = '#ffc107';
                $statusLabel = 'Inactif';
                $statusBg = 'rgba(255, 193, 7, 0.1)';
            } else {
                $statusColor = '#dc3545';
                $statusLabel = 'Déconnecté';
                $statusBg = 'rgba(220, 53, 69, 0.1)';
            }

            if ($minutesAgo < 60) {
                $timeAgo = $minutesAgo . ' min';
            } elseif ($minutesAgo < 1440) {
                $timeAgo = intdiv($minutesAgo, 60) . 'h' . str_pad($minutesAgo % 60, 2, '0', STR_PAD_LEFT);
            } else {
                $timeAgo = intdiv($minutesAgo, 1440) . 'j';
            }

            $fullName = trim(($user->getPrenom() ?? '') . ' ' . ($user->getNom() ?? ''));
            if (empty($fullName)) {
                $fullName = $user->getEmail();
            }
            $email = $user->getEmail();
            $roles = implode(', ', array_filter($user->getRoles(), fn($r) => $r !== 'ROLE_USER'));
            if (empty($roles)) {
                $roles = 'ROLE_USER';
            }

            $userRows .= <<<HTML
            <tr>
                <td style="padding: 10px 12px; border-bottom: 1px solid #e9ecef; font-size: 13px; color: #212529; font-weight: 600;">
                    {$fullName}
                    <div style="font-size: 11px; color: #6c757d; font-weight: 400;">{$email}</div>
                </td>
                <td style="padding: 10px 12px; border-bottom: 1px solid #e9ecef; font-size: 12px; color: #6c757d; text-align: center;">
                    {$roles}
                </td>
                <td style="padding: 10px 12px; border-bottom: 1px solid #e9ecef; text-align: center;">
                    <span style="display: inline-block; padding: 3px 10px; border-radius: 12px; font-size: 11px; font-weight: 700; color: {$statusColor}; background: {$statusBg};">
                        {$statusLabel}
                    </span>
                </td>
                <td style="padding: 10px 12px; border-bottom: 1px solid #e9ecef; font-size: 12px; color: #495057; text-align: right; white-space: nowrap;">
                    {$lastActivity->format('d/m/Y H:i')}
                    <div style="font-size: 11px; color: #999;">il y a {$timeAgo}</div>
                </td>
            </tr>
HTML;
        }

        if (empty($userRows)) {
            $userRows = <<<HTML
            <tr>
                <td colspan="4" style="padding: 20px; text-align: center; color: #6c757d; font-size: 13px;">
                    Aucun utilisateur avec activité récente.
                </td>
            </tr>
HTML;
        }

        // Stats rapides
        $totalUsers = count($recentUsers);
        $onlineCount = 0;
        $inactiveCount = 0;
        $offlineCount = 0;
        foreach ($recentUsers as $user) {
            $la = $user->getLastActivityAt();
            if (!$la) { continue; }
            $d = $now->getTimestamp() - $la->getTimestamp();
            $m = intdiv($d, 60);
            if ($m < 5) { $onlineCount++; }
            elseif ($m < 30) { $inactiveCount++; }
            else { $offlineCount++; }
        }

        $checkTime = $now->format('d/m/Y à H:i:s');

        return <<<HTML
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Alerte Inactivité</title>
</head>
<body style="margin: 0; padding: 0; background-color: #1a1a2e; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color: #1a1a2e;">
        <tr>
            <td align="center" style="padding: 30px 15px;">
                <table role="presentation" width="650" cellspacing="0" cellpadding="0" style="background-color: #ffffff; border-radius: 12px; box-shadow: 0 4px 24px rgba(0,0,0,0.3); overflow: hidden;">

                    <!-- Header -->
                    <tr>
                        <td style="background: linear-gradient(135deg, #dc3545 0%, #8b0000 100%); padding: 28px 30px;">
                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0">
                                <tr>
                                    <td>
                                        <h1 style="margin: 0; color: #ffffff; font-size: 22px; font-weight: 700; letter-spacing: -0.5px;">
                                            TWV Intranet
                                        </h1>
                                        <p style="margin: 4px 0 0; color: rgba(255,255,255,0.85); font-size: 14px;">
                                            Alerte Inactivité du Site
                                        </p>
                                    </td>
                                    <td style="text-align: right;">
                                        <div style="display: inline-block; background: rgba(255,255,255,0.15); border-radius: 8px; padding: 8px 14px;">
                                            <span style="color: #fff; font-size: 20px; font-weight: 700;">ALERTE</span>
                                        </div>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    <!-- Alert message -->
                    <tr>
                        <td style="padding: 24px 30px 16px;">
                            <div style="background: #fff5f5; border: 1px solid #f5c6cb; border-left: 4px solid #dc3545; border-radius: 8px; padding: 16px 18px;">
                                <p style="margin: 0; color: #721c24; font-size: 15px; font-weight: 600;">
                                    {$message}
                                </p>
                                <p style="margin: 8px 0 0; color: #856404; font-size: 12px;">
                                    Vérification effectuée le {$checkTime}
                                </p>
                            </div>
                        </td>
                    </tr>

                    <!-- Stats cards -->
                    <tr>
                        <td style="padding: 0 30px 20px;">
                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0">
                                <tr>
                                    <td width="33%" style="padding: 0 4px 0 0;">
                                        <div style="background: #f0fff4; border: 1px solid #c3e6cb; border-radius: 8px; padding: 14px; text-align: center;">
                                            <div style="font-size: 24px; font-weight: 700; color: #28a745;">{$onlineCount}</div>
                                            <div style="font-size: 11px; color: #155724; text-transform: uppercase; font-weight: 600; letter-spacing: 0.5px;">En ligne</div>
                                        </div>
                                    </td>
                                    <td width="33%" style="padding: 0 4px;">
                                        <div style="background: #fffbf0; border: 1px solid #ffeeba; border-radius: 8px; padding: 14px; text-align: center;">
                                            <div style="font-size: 24px; font-weight: 700; color: #ffc107;">{$inactiveCount}</div>
                                            <div style="font-size: 11px; color: #856404; text-transform: uppercase; font-weight: 600; letter-spacing: 0.5px;">Inactifs</div>
                                        </div>
                                    </td>
                                    <td width="33%" style="padding: 0 0 0 4px;">
                                        <div style="background: #fff5f5; border: 1px solid #f5c6cb; border-radius: 8px; padding: 14px; text-align: center;">
                                            <div style="font-size: 24px; font-weight: 700; color: #dc3545;">{$offlineCount}</div>
                                            <div style="font-size: 11px; color: #721c24; text-transform: uppercase; font-weight: 600; letter-spacing: 0.5px;">Déconnectés</div>
                                        </div>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    <!-- Users table -->
                    <tr>
                        <td style="padding: 0 30px 24px;">
                            <h3 style="margin: 0 0 12px; color: #212529; font-size: 15px; font-weight: 700;">
                                Activité des utilisateurs
                            </h3>
                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="border: 1px solid #e9ecef; border-radius: 8px; overflow: hidden;">
                                <tr style="background: #f8f9fa;">
                                    <td style="padding: 10px 12px; font-size: 11px; font-weight: 700; color: #495057; text-transform: uppercase; letter-spacing: 0.5px; border-bottom: 2px solid #dee2e6;">
                                        Utilisateur
                                    </td>
                                    <td style="padding: 10px 12px; font-size: 11px; font-weight: 700; color: #495057; text-transform: uppercase; letter-spacing: 0.5px; border-bottom: 2px solid #dee2e6; text-align: center;">
                                        Rôle
                                    </td>
                                    <td style="padding: 10px 12px; font-size: 11px; font-weight: 700; color: #495057; text-transform: uppercase; letter-spacing: 0.5px; border-bottom: 2px solid #dee2e6; text-align: center;">
                                        Statut
                                    </td>
                                    <td style="padding: 10px 12px; font-size: 11px; font-weight: 700; color: #495057; text-transform: uppercase; letter-spacing: 0.5px; border-bottom: 2px solid #dee2e6; text-align: right;">
                                        Dernière activité
                                    </td>
                                </tr>
                                {$userRows}
                            </table>
                        </td>
                    </tr>

                    <!-- Action button -->
                    <tr>
                        <td style="padding: 0 30px 28px; text-align: center;">
                            <a href="{$this->baseUrl}/admin" style="display: inline-block; padding: 14px 32px; background: linear-gradient(135deg, #dc3545, #8b0000); color: #ffffff; text-decoration: none; border-radius: 8px; font-weight: 700; font-size: 14px; letter-spacing: 0.3px;">
                                Accéder au tableau de bord
                            </a>
                        </td>
                    </tr>

                    <!-- Footer -->
                    <tr>
                        <td style="padding: 20px 30px; background-color: #f8f9fa; border-top: 1px solid #e9ecef;">
                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0">
                                <tr>
                                    <td style="text-align: center;">
                                        <p style="margin: 0; color: #6c757d; font-size: 11px;">
                                            Email automatique envoyé par <strong>TWV Intranet</strong> — Ne pas répondre
                                        </p>
                                        <p style="margin: 4px 0 0; color: #adb5bd; font-size: 11px;">
                                            <a href="{$this->baseUrl}" style="color: #6c757d; text-decoration: none;">{$this->baseUrl}</a>
                                        </p>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                </table>
            </td>
        </tr>
    </table>
</body>
</html>
HTML;
    }
}
