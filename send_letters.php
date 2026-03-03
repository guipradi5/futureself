<?php
// ============================================================
// send_letters.php — Script para el Cron Job
//
// Ejecutar con: php /ruta/completa/futureself/send_letters.php
//
// Cron Job diario a las 08:00:
//   0 8 * * * php /var/www/html/futureself/send_letters.php >> /var/log/futureself.log 2>&1
// ============================================================

require_once __DIR__ . '/config.php';

// ---- Conexión PDO ----
try {
    $dsn = sprintf('mysql:host=%s;dbname=%s;charset=%s', DB_HOST, DB_NAME, DB_CHARSET);
    $pdo = new PDO($dsn, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
} catch (PDOException $e) {
    log_msg('ERROR DB: ' . $e->getMessage());
    exit(1);
}

// ---- Obtener cartas pendientes cuya send_date <= hoy ----
$today = date('Y-m-d');
$stmt  = $pdo->prepare(
    "SELECT * FROM letters
      WHERE sent = 0
        AND send_date <= :today
      ORDER BY send_date ASC"
);
$stmt->execute([':today' => $today]);
$pending = $stmt->fetchAll();

if (empty($pending)) {
    log_msg("No hay cartas pendientes para enviar hoy ($today).");
    exit(0);
}

log_msg("Cartas pendientes encontradas: " . count($pending));

// ---- Enviar cada carta ----
foreach ($pending as $letter) {
    $ok = send_letter($letter);

    if ($ok) {
        // Marcar como enviada
        $upd = $pdo->prepare(
            "UPDATE letters SET sent = 1, sent_at = NOW() WHERE id = :id"
        );
        $upd->execute([':id' => $letter['id']]);
        log_msg("✓ Carta #{$letter['id']} enviada a {$letter['to_email']}");
    } else {
        log_msg("✗ Error al enviar carta #{$letter['id']} a {$letter['to_email']}");
    }
}

// ============================================================
// Función de envío de email (PHP mail() nativo)
// Si prefieres PHPMailer/SMTP, ver bloque comentado al final.
// ============================================================
function send_letter(array $letter): bool
{
    $to      = $letter['to_email'];
    $subject = '=?UTF-8?B?' . base64_encode($letter['subject']) . '?=';

    $htmlBody = build_html_email($letter);

    $headers  = "MIME-Version: 1.0\r\n";
    $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
    $headers .= "From: " . MAIL_FROM_NAME . " <" . MAIL_FROM . ">\r\n";
    $headers .= "X-Mailer: FutureSelf-PHP\r\n";

    return mail($to, $subject, $htmlBody, $headers);
}

// ============================================================
// Construye el HTML del email con estilos inline
// ============================================================
function build_html_email(array $letter): string
{
    $subject     = htmlspecialchars($letter['subject']);
    $body        = nl2br(htmlspecialchars($letter['body']));
    $writtenDate = date('d/m/Y', strtotime($letter['created_at']));
    $sendDate    = date('d/m/Y', strtotime($letter['send_date']));

    return <<<HTML
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>{$subject}</title>
</head>
<body style="margin:0;padding:0;background-color:#0f1117;font-family:'Georgia','Times New Roman',serif;">

  <!-- Wrapper -->
  <table width="100%" cellpadding="0" cellspacing="0" border="0"
         style="background-color:#0f1117;padding:40px 16px;">
    <tr>
      <td align="center">

        <!-- Container -->
        <table width="600" cellpadding="0" cellspacing="0" border="0"
               style="max-width:600px;width:100%;">

          <!-- Header -->
          <tr>
            <td align="center"
                style="background-color:#1a1d27;border-radius:12px 12px 0 0;
                       border:1px solid #2e3347;border-bottom:none;
                       padding:36px 40px 28px;">
              <p style="margin:0 0 6px;font-size:28px;letter-spacing:-0.5px;">✉️</p>
              <h1 style="margin:0;font-size:22px;font-weight:700;color:#e4e6f1;
                         letter-spacing:-0.3px;">FutureSelf</h1>
              <p style="margin:8px 0 0;font-size:13px;color:#7b80a0;">
                Una carta de tu pasado
              </p>
            </td>
          </tr>

          <!-- Divider accent -->
          <tr>
            <td style="background:linear-gradient(90deg,#6c63ff,#a78bfa);
                       height:3px;font-size:0;line-height:0;">&nbsp;</td>
          </tr>

          <!-- Body -->
          <tr>
            <td style="background-color:#1a1d27;border:1px solid #2e3347;
                       border-top:none;border-bottom:none;padding:40px 40px 32px;">

              <!-- Subject -->
              <h2 style="margin:0 0 28px;font-size:18px;font-weight:700;
                         color:#e4e6f1;line-height:1.4;">{$subject}</h2>

              <!-- Letter body -->
              <div style="font-size:16px;line-height:1.95;color:#c8cbe0;
                          white-space:pre-wrap;word-break:break-word;"
                          >{$body}</div>

            </td>
          </tr>

          <!-- Footer meta -->
          <tr>
            <td style="background-color:#22263a;border:1px solid #2e3347;
                       border-top:none;border-radius:0 0 12px 12px;
                       padding:20px 40px;">
              <table width="100%" cellpadding="0" cellspacing="0" border="0">
                <tr>
                  <td style="font-size:12px;color:#7b80a0;">
                    📝 Escrita el {$writtenDate}
                  </td>
                  <td align="right" style="font-size:12px;color:#7b80a0;">
                    📅 Programada para el {$sendDate}
                  </td>
                </tr>
              </table>
            </td>
          </tr>

          <!-- Bottom caption -->
          <tr>
            <td align="center" style="padding:24px 0 0;">
              <p style="margin:0;font-size:11px;color:#3d4260;">
                FutureSelf self-hosted &bull; Este mensaje fue programado por ti.
              </p>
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

// ============================================================
// Función auxiliar de log con timestamp
// ============================================================
function log_msg(string $msg): void
{
    $ts = date('Y-m-d H:i:s');
    echo "[$ts] $msg\n";
}

/*
// ============================================================
// ALTERNATIVA: Envío con PHPMailer (SMTP / Gmail)
// Instala con: composer require phpmailer/phpmailer
// ============================================================
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
require __DIR__ . '/vendor/autoload.php';

function send_letter(array $letter): bool
{
    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host       = MAIL_HOST;
        $mail->SMTPAuth   = true;
        $mail->Username   = MAIL_USERNAME;
        $mail->Password   = MAIL_PASSWORD;
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = MAIL_PORT;
        $mail->CharSet    = 'UTF-8';

        $mail->setFrom(MAIL_FROM, MAIL_FROM_NAME);
        $mail->addAddress($letter['to_email']);
        $mail->Subject  = $letter['subject'];
        $mail->isHTML(true);
        $mail->Body     = build_html_email($letter);
        $mail->AltBody  = $letter['body']; // Fallback texto plano

        $mail->send();
        return true;
    } catch (Exception $e) {
        log_msg('Mailer Error: ' . $mail->ErrorInfo);
        return false;
    }
}
*/
