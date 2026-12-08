<?php
/**
 * Configuration : MODÈLE.
 * Copie ce fichier sous le nom config.php. config.php est exclu de GitHub (.gitignore).
 *
 * Le nom de la boutique, le numéro WhatsApp, l'adresse et les horaires
 * se règlent dans l'espace vendeur, page Paramètres.
 */

// --- Base de données ---
// En local avec WampServer : localhost, root, mot de passe vide.
// En ligne (InfinityFree) : les valeurs de ton espace client, rubrique MySQL Databases.
const DB_HOST = 'localhost';
const DB_NAME = 'ta_boutique';
const DB_USER = 'root';
const DB_PASS = '';

// --- Application ---
const APP_DEBUG = true;                 // false une fois en ligne
const APP_TIMEZONE = 'Africa/Abidjan';

// Clé secrète des codes de contrôle des reçus : mets une longue phrase à toi.
const APP_KEY = 'change-moi-une-longue-phrase-secrete';

// Adresse de l'espace vendeur : choisis un mot difficile à deviner (jamais "admin").
const ADMIN_PATH = 'gestion-k7p2';

// --- Photos ---
const UPLOAD_MAX_SIZE = 3 * 1024 * 1024; // 3 Mo par photo
const UPLOAD_MAX_WIDTH = 1200;           // redimensionnées au-delà, pour charger vite
