<?php
// ============================================================
// index.php — Frontend principal de FutureSelf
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
    die('<p class="error">Error de conexión: ' . htmlspecialchars($e->getMessage()) . '</p>');
}

// ---- Guardar nueva carta (POST) ----
$success_msg = '';
$error_msg   = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'new_letter') {
    $subject   = trim($_POST['subject']   ?? '');
    $body      = trim($_POST['body']      ?? '');
    $to_email  = trim($_POST['to_email']  ?? '');
    $send_date = trim($_POST['send_date'] ?? '');

    if (empty($subject) || empty($body) || empty($to_email) || empty($send_date)) {
        $error_msg = 'Por favor, rellena todos los campos.';
    } elseif (!filter_var($to_email, FILTER_VALIDATE_EMAIL)) {
        $error_msg = 'El email introducido no es válido.';
    } elseif ($send_date < date('Y-m-d')) {
        $error_msg = 'La fecha de envío debe ser hoy o en el futuro.';
    } else {
        $stmt = $pdo->prepare(
            "INSERT INTO letters (subject, body, to_email, send_date)
             VALUES (:subject, :body, :to_email, :send_date)"
        );
        $stmt->execute([
            ':subject'   => $subject,
            ':body'      => $body,
            ':to_email'  => $to_email,
            ':send_date' => $send_date,
        ]);
        $success_msg = '¡Carta guardada! Se enviará el ' . date('d/m/Y', strtotime($send_date)) . '.';
    }
}

// ---- Pestaña activa ----
$tab = $_GET['tab'] ?? 'write';
if (!in_array($tab, ['write', 'list'])) $tab = 'write';

// ---- Cargar lista de cartas ----
$letters = [];
if ($tab === 'list') {
    $filter = $_GET['filter'] ?? 'all';
    $where  = match($filter) {
        'pending' => 'WHERE sent = 0',
        'sent'    => 'WHERE sent = 1',
        default   => '',
    };
    $letters = $pdo->query(
        "SELECT id, subject, to_email, send_date, sent, sent_at, created_at
           FROM letters
           $where
          ORDER BY send_date DESC"
    )->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>FutureSelf — Cartas para el futuro</title>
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
  <a href="?tab=write" class="tab <?= $tab === 'write' ? 'active' : '' ?>">✏️ Escribir carta</a>
  <a href="?tab=list"  class="tab <?= $tab === 'list'  ? 'active' : '' ?>">📬 Mis cartas</a>
</nav>

<main>

<?php if ($tab === 'write'): ?>
<!-- ======================= PESTAÑA ESCRIBIR ======================= -->
<section class="card write-section">
  <h2>Nueva carta para tu futuro yo</h2>

  <?php if ($success_msg): ?>
    <div class="alert success"><?= htmlspecialchars($success_msg) ?></div>
  <?php endif; ?>
  <?php if ($error_msg): ?>
    <div class="alert error"><?= htmlspecialchars($error_msg) ?></div>
  <?php endif; ?>

  <form method="POST" action="?tab=write">
    <input type="hidden" name="action" value="new_letter">

    <div class="form-group">
      <label for="subject">Asunto del correo</label>
      <input type="text" id="subject" name="subject"
             placeholder="Ej: Carta para mí en 2027"
             value="<?= htmlspecialchars($_POST['subject'] ?? '') ?>"
             required>
    </div>

    <div class="form-row">
      <div class="form-group">
        <label for="to_email">Enviar a (email)</label>
        <input type="email" id="to_email" name="to_email"
               placeholder="tu@email.com"
               value="<?= htmlspecialchars($_POST['to_email'] ?? '') ?>"
               required>
      </div>
      <div class="form-group">
        <label for="send_date">Fecha de envío</label>
        <input type="date" id="send_date" name="send_date"
               min="<?= date('Y-m-d') ?>"
               value="<?= htmlspecialchars($_POST['send_date'] ?? '') ?>"
               required>
      </div>
    </div>

    <div class="form-group">
      <label for="body">Tu carta</label>
      <textarea id="body" name="body" rows="16"
                placeholder="Querido yo del futuro..."
                required><?= htmlspecialchars($_POST['body'] ?? '') ?></textarea>
    </div>

    <button type="submit" class="btn btn-primary">Guardar y programar ✉️</button>
  </form>
</section>

<?php else: ?>
<!-- ======================= PESTAÑA LISTA ======================= -->
<section class="list-section">
  <div class="list-header">
    <h2>Mis cartas</h2>
    <div class="filter-tabs">
      <a href="?tab=list&filter=all"     class="filter-btn <?= ($_GET['filter'] ?? 'all') === 'all'     ? 'active' : '' ?>">Todas</a>
      <a href="?tab=list&filter=pending" class="filter-btn <?= ($_GET['filter'] ?? '') === 'pending' ? 'active' : '' ?>">Pendientes</a>
      <a href="?tab=list&filter=sent"    class="filter-btn <?= ($_GET['filter'] ?? '') === 'sent'    ? 'active' : '' ?>">Enviadas</a>
    </div>
  </div>

  <?php if (empty($letters)): ?>
    <div class="empty-state">
      <span class="empty-icon">📭</span>
      <p>No hay cartas en esta categoría.</p>
      <a href="?tab=write" class="btn btn-primary">Escribe tu primera carta</a>
    </div>
  <?php else: ?>
    <div class="letters-grid">
      <?php foreach ($letters as $l): ?>
        <?php
          $isPending = $l['sent'] == 0;
          $daysLeft  = (int) ceil((strtotime($l['send_date']) - time()) / 86400);
        ?>
        <a href="letter.php?id=<?= $l['id'] ?>" class="letter-card <?= $isPending ? 'pending' : 'sent' ?>">
          <div class="letter-card-header">
            <span class="letter-status <?= $isPending ? 'badge-pending' : 'badge-sent' ?>">
              <?= $isPending ? '⏳ Pendiente' : '✅ Enviada' ?>
            </span>
            <span class="letter-date">
              <?= $isPending ? '📅 ' . date('d/m/Y', strtotime($l['send_date'])) : '📨 ' . date('d/m/Y', strtotime($l['sent_at'])) ?>
            </span>
          </div>
          <h3 class="letter-title"><?= htmlspecialchars($l['subject']) ?></h3>
          <p class="letter-meta">Para: <?= htmlspecialchars($l['to_email']) ?></p>
          <?php if ($isPending && $daysLeft >= 0): ?>
            <p class="letter-countdown">
              <?= $daysLeft === 0 ? '🚀 ¡Se envía hoy!' : "⏱ En $daysLeft día" . ($daysLeft === 1 ? '' : 's') ?>
            </p>
          <?php endif; ?>
        </a>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</section>

<?php endif; ?>
</main>

<footer>
  <p>FutureSelf self-hosted &bull; <?= date('Y') ?></p>
</footer>

</body>
</html>
