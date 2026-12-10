<?php
require __DIR__ . '/PHPMailer/src/Exception.php';
require __DIR__ . '/PHPMailer/src/PHPMailer.php';
require __DIR__ . '/PHPMailer/src/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

function send_order_notification($order) {
    $config = require __DIR__ . '/mail_config.php';
    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host       = $config['host'];
        $mail->SMTPAuth   = true;
        $mail->Username   = $config['username'];
        $mail->Password   = $config['password'];
        $mail->SMTPSecure = $config['encryption'];
        $mail->Port       = $config['port'];
        $mail->CharSet    = 'UTF-8';

        $mail->setFrom($config['from_email'], $config['from_name']);
        $mail->addAddress($config['admin_email'], $config['admin_name']);
        
        // On ajoute le ReplyTo SEULEMENT si le client a un email
        if (!empty($order['customer_email'])) {
            $mail->addReplyTo($order['customer_email'], $order['customer_name']);
        }

        $mail->isHTML(true);
        $mail->Subject = 'Nouvelle commande #' . $order['order_id'];

        $body  = "<h2>Nouvelle commande reçue</h2>";
        $body .= "<p><strong>Client :</strong> " . htmlspecialchars($order['customer_name']) . "</p>";
        $body .= "<p><strong>Téléphone :</strong> " . htmlspecialchars($order['customer_phone']) . "</p>";
        $body .= "<p><strong>Adresse :</strong> " . nl2br(htmlspecialchars($order['shipping_address'])) . "</p>";
        $body .= "<h3>Articles :</h3>";
        $body .= "<table border='1' cellpadding='8' style='border-collapse:collapse; width:100%; max-width:600px;'>";
        $body .= "<tr style='background:#f5f5f5'><th>Produit</th><th>Qté</th><th>Prix</th></tr>";
        foreach ($order['items'] as $it) {
            $body .= "<tr><td>" . htmlspecialchars($it['name']) . "</td>";
            $body .= "<td>" . (int)$it['qty'] . "</td>";
            $body .= "<td>" . number_format($it['price'], 2, ',', ' ') . " DA</td></tr>";
        }
        $body .= "</table>";
        $body .= "<p style='font-size:1.2em; margin-top:20px;'><strong>Total à encaisser : " . number_format($order['total'], 2, ',', ' ') . " DA</strong></p>";

        $mail->Body    = $body;
        $mail->AltBody = "Nouvelle commande #" . $order['order_id'] . " - Client: " . $order['customer_name'];
        
        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log("Erreur: " . $mail->ErrorInfo);
        return false;
    }
}