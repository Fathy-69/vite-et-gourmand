<?php
declare(strict_types=1);

use PHPMailer\PHPMailer\Exception;
use PHPMailer\PHPMailer\PHPMailer;

/**
 * Envoie l'e-mail de bienvenue en texte brut via Mailpit (SMTP).
 * Ne contient jamais le mot de passe.
 */
function envoyerEmailBienvenue(string $email, string $prenom): bool
{
    $autoload = __DIR__ . '/../vendor/autoload.php';
    if (!is_file($autoload)) {
        error_log('Autoload Composer introuvable pour PHPMailer.');
        return false;
    }
    require_once $autoload;

    $host = getenv('SMTP_HOST') ?: 'mailpit';
    $port = (int) (getenv('SMTP_PORT') ?: 1025);

    $mail = new PHPMailer(true);

    try {
        $mail->isSMTP();
        $mail->Host = $host;
        $mail->Port = $port;
        $mail->SMTPAuth = false;
        $mail->Timeout = 5;
        $mail->CharSet = 'UTF-8';

        $mail->setFrom('no-reply@viteetgourmand.fr', 'Vite & Gourmand');
        $mail->addAddress($email, $prenom);

        $mail->isHTML(false);
        $mail->Subject = 'Bienvenue chez Vite & Gourmand';
        $mail->Body = "Bonjour {$prenom},\n\n"
            . "Votre compte Vite & Gourmand a bien été créé.\n"
            . "Vous pouvez dès maintenant vous connecter pour découvrir nos menus et passer commande.\n\n"
            . "À très bientôt,\n"
            . "L'équipe Vite & Gourmand";

        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log('Échec envoi e-mail de bienvenue : ' . $mail->ErrorInfo . ' (' . $e->getMessage() . ')');
        return false;
    }
}
