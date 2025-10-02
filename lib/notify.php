<?php
// lib/notify.php
// Simple email notifications for order status + new messages.
// Uses mailer.php if available; otherwise logs to public/mail.log (respects dev_mode).

require_once __DIR__ . '/../config/config.php'; // $pdo + $MAILER_CFG
$maybeMailer = __DIR__ . '/mailer.php';
if (is_file($maybeMailer)) require_once $maybeMailer;

/** internal: send or log */
function _notify_send(string $toEmail, string $toName, string $subject, string $html): void {
  $cfg = $GLOBALS['MAILER_CFG'] ?? [];
  $dev = !empty($cfg['dev_mode']);      // if true: log to mail.log instead of emailing
  $sent = false;

  if (!$dev && function_exists('mailer_send')) {
    $sent = mailer_send($toEmail, ($toName ?: $toEmail), $subject, $html);
  }

  if ($dev || !$sent) {
    $log = __DIR__ . '/../mail.log';
    @file_put_contents(
      $log,
      '['.date('c')."] TO:$toEmail SUBJECT:$subject\n$html\n\n",
      FILE_APPEND
    );
  }
}

/** Notify buyer that the order’s status changed */
function notify_order_status(PDO $pdo, int $orderId, string $status): void {
  $st = $pdo->prepare("
    SELECT o.id, b.email AS buyer_email, b.full_name AS buyer_name,
           s.full_name AS seller_name
    FROM orders o
    JOIN users b ON b.id = o.buyer_id
    JOIN users s ON s.id = o.seller_id
    WHERE o.id = ?
    LIMIT 1
  ");
  $st->execute([$orderId]);
  if (!$row = $st->fetch(PDO::FETCH_ASSOC)) return;

  $subj = 'Order #' . (int)$row['id'] . ' status: ' . ucfirst($status);
  $html = '<p>Hi '.htmlspecialchars($row['buyer_name'] ?: $row['buyer_email']).',</p>'
        . '<p>Your order <strong>#'.(int)$row['id'].'</strong> with seller '
        . htmlspecialchars($row['seller_name']).' is now <strong>'
        . htmlspecialchars($status).'</strong>.</p>';

  _notify_send($row['buyer_email'], $row['buyer_name'] ?: $row['buyer_email'], $subj, $html);
}

/** Notify the other party that a new message was posted on the order */
function notify_new_message(PDO $pdo, int $orderId, int $senderId, string $body): void {
  $st = $pdo->prepare("
    SELECT o.id,
           b.id AS buyer_id, b.email AS buyer_email, b.full_name AS buyer_name,
           s.id AS seller_id, s.email AS seller_email, s.full_name AS seller_name
    FROM orders o
    JOIN users b ON b.id = o.buyer_id
    JOIN users s ON s.id = o.seller_id
    WHERE o.id = ?
    LIMIT 1
  ");
  $st->execute([$orderId]);
  if (!$row = $st->fetch(PDO::FETCH_ASSOC)) return;

  $snippet = trim(mb_substr($body, 0, 200));
  $toEmail = $toName = $who = '';

  if ($senderId === (int)$row['buyer_id']) {
    // buyer sent -> notify seller
    $toEmail = (string)$row['seller_email'];
    $toName  = (string)($row['seller_name'] ?: $row['seller_email']);
    $who     = (string)($row['buyer_name'] ?: 'Buyer');
  } else {
    // seller sent -> notify buyer
    $toEmail = (string)$row['buyer_email'];
    $toName  = (string)($row['buyer_name'] ?: $row['buyer_email']);
    $who     = (string)($row['seller_name'] ?: 'Seller');
  }

  if ($toEmail === '') return;

  $subj = 'New message on Order #' . (int)$row['id'];
  $html = '<p>You have a new message from <strong>'.htmlspecialchars($who).'</strong> '
        . 'on order <strong>#'.(int)$row['id'].'</strong>:</p>'
        . '<blockquote style="margin:8px 0;padding-left:10px;border-left:3px solid #ddd;">'
        . nl2br(htmlspecialchars($snippet))
        . (mb_strlen($body) > 200 ? '…' : '')
        . '</blockquote>';

  _notify_send($toEmail, $toName, $subj, $html);
}
