<?php
// src/DB.php

require_once __DIR__ . '/config.php';

class DB {
    private static $instance = null;

    public static function getInstance() {
        if (self::$instance === null) {
            $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;

            // Utilisation de array() au lieu de [] pour compatibilité PHP 5.5
            $options = array(
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false
            );

            try {
                self::$instance = new PDO($dsn, DB_USER, DB_PASS, $options);
            } catch (PDOException $e) {
                // Die avec message JSON pour que l'API retourne quelque chose de propre
                die(json_encode(array('error' => "Erreur Connexion BDD : " . $e->getMessage())));
            }
        }
        return self::$instance;
    }
}
?>