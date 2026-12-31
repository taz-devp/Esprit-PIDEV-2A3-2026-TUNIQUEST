<?php
$chatBase = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
if ($chatBase === '.') $chatBase = '';
?>
<link rel="stylesheet" href="<?= htmlspecialchars($chatBase . '/chatbot/chatbot.css', ENT_QUOTES, 'UTF-8') ?>">
<div id="tq-chatbot" class="tq-chatbot" data-endpoint="<?= htmlspecialchars($chatBase . '/chatbot/api.php', ENT_QUOTES, 'UTF-8') ?>">
  <button class="tq-chat-launch" type="button" aria-label="Ouvrir Tunis Quest AI" aria-expanded="false"><span class="tq-launch-icon">✦</span><span>Besoin d’aide ?</span></button>
  <section class="tq-chat-panel" aria-label="Tunis Quest AI" hidden>
    <header class="tq-chat-head"><div class="tq-bot-avatar">✦</div><div><strong>Tunis Quest AI</strong><small>Votre guide touristique tunisien</small></div><button type="button" class="tq-chat-close" aria-label="Fermer">×</button></header>
    <div class="tq-chat-messages" aria-live="polite"><div class="tq-msg tq-bot">Aaslema ! 👋 Je suis votre assistant Tunis Quest. Posez-moi vos questions sur les destinations, les restaurants, les hôtels, les activités et les itinéraires en Tunisie.</div></div>
    <form class="tq-chat-form"><label class="tq-sr-only" for="tq-chat-input">Votre message</label><input id="tq-chat-input" maxlength="2500" autocomplete="off" placeholder="Écrivez votre question…" required><button type="submit" aria-label="Envoyer">➤</button></form>
    <div class="tq-chat-note">Les réponses IA peuvent contenir des erreurs. Vérifiez les informations importantes.</div>
  </section>
</div>
<script src="<?= htmlspecialchars($chatBase . '/chatbot/chatbot.js', ENT_QUOTES, 'UTF-8') ?>" defer></script>
