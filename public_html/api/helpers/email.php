<?php
declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/response.php';

use PHPMailer\PHPMailer\Exception;
use PHPMailer\PHPMailer\PHPMailer;

function notificarVencimentoConveniados(): array
{
    $db = Database::getInstance();
    $stmt = $db->query(
        "SELECT razao_social, prazo_fim
         FROM conveniados
         WHERE ativo = 1
           AND prazo_fim IS NOT NULL
           AND prazo_fim BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 60 DAY)
         ORDER BY prazo_fim"
    );
    $vencendo = $stmt->fetchAll();

    if (!$vencendo) {
        return ['enviados' => 0, 'mensagem' => 'Nenhum convÃªnio vencendo em 60 dias'];
    }

    if (EMAIL_APP_PASS === '') {
        return [
            'enviados' => 0,
            'mensagem' => 'EMAIL_APP_PASS nÃ£o configurado. E-mail nÃ£o enviado.',
            'itens' => count($vencendo),
        ];
    }

    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host = 'smtp.gmail.com';
        $mail->SMTPAuth = true;
        $mail->Username = EMAIL_NOTIF;
        $mail->Password = EMAIL_APP_PASS;
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = 587;
        $mail->CharSet = 'UTF-8';
        $mail->setFrom(EMAIL_NOTIF, 'Zoo S.D.C. Sistema');
        $mail->addAddress('minizoosc@gmail.com');
        $mail->Subject = 'Aviso: ConvÃªnios/Padrinhos vencendo em atÃ© 60 dias';

        $body = '<h2>ConvÃªnios/Padrinhos com vencimento prÃ³ximo</h2><ul>';
        foreach ($vencendo as $item) {
            $body .= sprintf(
                '<li><strong>%s</strong> - %s</li>',
                htmlspecialchars((string) $item['razao_social'], ENT_QUOTES, 'UTF-8'),
                htmlspecialchars((string) $item['prazo_fim'], ENT_QUOTES, 'UTF-8')
            );
        }
        $body .= '</ul>';

        $mail->isHTML(true);
        $mail->Body = $body;
        $mail->send();

        return ['enviados' => count($vencendo), 'mensagem' => 'E-mail enviado com sucesso'];
    } catch (Exception $e) {
        return [
            'enviados' => 0,
            'mensagem' => 'Falha ao enviar e-mail',
            'erro' => $e->getMessage(),
        ];
    }
}

