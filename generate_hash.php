<?php

// --- 1. METTEZ VOTRE NOUVEAU MOT DE PASSE CI-DESSOUS ---
$nouveauMotDePasse = "exemple123";
// ---------------------------------------------------


// 2. Ce script va générer le "hash" (le code sécurisé)
$hash = password_hash($nouveauMotDePasse, PASSWORD_DEFAULT);

// 3. Il affiche le hash à l'écran
echo "<h1>Votre nouveau hash de mot de passe :</h1>";
echo "<p style='font-family: monospace; font-size: 1.2rem; background: #eee; padding: 10px; border: 1px solid #ccc; border-radius: 5px;'>";
echo htmlspecialchars($hash);
echo "</p>";
echo "<p style='color: red; font-weight: bold;'>COPIEZ ce hash, puis SUPPRIMEZ ce fichier (generate_hash.php) de votre serveur !</p>";

?>