<?php
// ============================================================
// letter.php — Vista de detalle de una carta
// ============================================================
require_once __DIR__ . '/config.php';

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id) {
    header('Location: index.php?tab=list');
    exit;
}

try {
    $dsn = sprintf('mysql:host=%s;dbname=%s;charset=%s', DB_HOST, DB_NAME, DB_CHARSET);
    $pdo = new PDO($dsn, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
} catch (PDOException $e) {
    die('<p class="error">Error de conexión: ' . htmlspecialchars($e->getMessage()) . '</p>');
}

$stmt = $pdo->prepare("SELECT * FROM letters WHERE id = :id");
$stmt->execute([':id' => $id]);
$letter = $stmt->fetch();

if (!$letter) {
    header('Location: index.php?tab=list');
    exit;
}

// ---- Estadísticas ----
$isPending   = $letter['sent'] == 0;
$createdDate = new DateTime($letter['created_at']);
$sendDate    = new DateTime($letter['send_date']);
$today       = new DateTime('today');

$writtenAgo  = $today->diff($createdDate);
$daysUntil   = $today->diff($sendDate);
$totalWait   = $createdDate->diff($sendDate);

// Si ya fue enviada
$sentDate     = $letter['sent_at'] ? new DateTime($letter['sent_at']) : null;
$waitedActual = $sentDate ? $createdDate->diff($sentDate) : null;

$wordCount = str_word_count($letter['body']);
$charCount = mb_strlen($letter['body']);
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= htmlspecialchars($letter['subject']) ?> — FutureSelf</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>

<header>
  <div class="header-inner">
    <span class="logo">✉️ FutureSelf</span>
    <p class="tagline">Escribe hoy, léelo mañana.</p>
  </div>
</header>

<nav class="tabs">
  <a href="index.php?tab=write" class="tab">✏️ Escribir carta</a>
  <a href="index.php?tab=list"  class="tab active">📬 Mis cartas</a>
</nav>

<main>

  <div class="detail-back">
    <a href="index.php?tab=list" class="btn-back">← Volver a la lista</a>
  </div>

  <div class="detail-wrapper">

    <!-- ========== CABECERA CARTA ========== -->
    <div class="card detail-header <?= $isPending ? 'pending' : 'sent' ?>">
      <div class="detail-header-top">
        <span class="letter-status <?= $isPending ? 'badge-pending' : 'badge-sent' ?> badge-lg">
          <?= $isPending ? '⏳ Pendiente de envío' : '✅ Enviada' ?>
        </span>
        <span class="detail-id">#<?= $letter['id'] ?></span>
      </div>
      <h1 class="detail-title"><?= htmlspecialchars($letter['subject']) ?></h1>
      <p class="detail-to">Para: <strong><?= htmlspecialchars($letter['to_email']) ?></strong></p>
    </div>

    <!-- ========== ESTADÍSTICAS ========== -->
    <div class="stats-grid">

      <div class="stat-card">
        <span class="stat-icon">📝</span>
        <span class="stat-value"><?= $wordCount ?></span>
        <span class="stat-label">Palabras</span>
      </div>

      <div class="stat-card">
        <span class="stat-icon">🔤</span>
        <span class="stat-value"><?= $charCount ?></span>
        <span class="stat-label">Caracteres</span>
      </div>

      <div class="stat-card">
        <span class="stat-icon">🗓️</span>
        <span class="stat-value"><?= date('d/m/Y', strtotime($letter['created_at'])) ?></span>
        <span class="stat-label">Escrita el</span>
      </div>

      <div class="stat-card">
        <span class="stat-icon"><?= $isPending ? '📅' : '📨' ?></span>
        <span class="stat-value">
          <?= $isPending
              ? date('d/m/Y', strtotime($letter['send_date']))
              : date('d/m/Y', strtotime($letter['sent_at'])) ?>
        </span>
        <span class="stat-label"><?= $isPending ? 'Fecha de envío' : 'Enviada el' ?></span>
      </div>

      <?php if ($isPending): ?>
        <div class="stat-card highlight">
          <span class="stat-icon">⏱️</span>
          <span class="stat-value">
            <?php
              if ($sendDate <= $today) {
                  echo '¡Hoy!';
              } else {
                  $diff = $today->diff($sendDate);
                  if ($diff->y > 0)      echo $diff->y . ' año' . ($diff->y > 1 ? 's' : '');
                  elseif ($diff->m > 0)  echo $diff->m . ' mes' . ($diff->m > 1 ? 'es' : '');
                  else                   echo $diff->days . ' día' . ($diff->days > 1 ? 's' : '');
              }
            ?>
          </span>
          <span class="stat-label">Para el envío</span>
        </div>

        <div class="stat-card">
          <span class="stat-icon">⌛</span>
          <span class="stat-value">
            <?php
              if ($totalWait->y > 0)     echo $totalWait->y . ' año' . ($totalWait->y > 1 ? 's' : '');
              elseif ($totalWait->m > 0) echo $totalWait->m . ' mes' . ($totalWait->m > 1 ? 'es' : '');
              else                       echo $totalWait->days . ' día' . ($totalWait->days > 1 ? 's' : '');
            ?>
          </span>
          <span class="stat-label">Espera total</span>
        </div>

      <?php else: ?>
        <div class="stat-card highlight">
          <span class="stat-icon">⌛</span>
          <span class="stat-value">
            <?php
              if ($waitedActual->y > 0)     echo $waitedActual->y . ' año' . ($waitedActual->y > 1 ? 's' : '');
              elseif ($waitedActual->m > 0) echo $waitedActual->m . ' mes' . ($waitedActual->m > 1 ? 'es' : '');
              else                          echo $waitedActual->days . ' día' . ($waitedActual->days > 1 ? 's' : '');
            ?>
          </span>
          <span class="stat-label">Esperó</span>
        </div>

        <div class="stat-card">
          <span class="stat-icon">🕐</span>
          <span class="stat-value"><?= date('H:i', strtotime($letter['sent_at'])) ?></span>
          <span class="stat-label">Hora de envío</span>
        </div>
      <?php endif; ?>

    </div>

    <!-- ========== CUERPO DE LA CARTA ========== -->
    <div class="card letter-body-card">
      <h2 class="body-title">📄 Contenido de la carta</h2>
      <?php if ($isPending): ?>
        <div class="pending-notice">
          🔒 Esta carta aún no ha sido enviada. Se enviará el <strong><?= date('d/m/Y', strtotime($letter['send_date'])) ?></strong>.
        </div>
      <?php endif; ?>
      <div class="letter-body">
        <?= nl2br(htmlspecialchars($letter['body'])) ?>
      </div>
    </div>

  </div><!-- /.detail-wrapper -->
</main>

<footer>
  <p>FutureSelf self-hosted &bull; <?= date('Y') ?></p>
</footer>

</body>
</html>
