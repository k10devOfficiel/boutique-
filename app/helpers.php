<?php
/**
 * Fonctions utilitaires disponibles partout (contrôleurs et vues).
 */
declare(strict_types=1);

use App\Core\Csrf;
use App\Models\Setting;

// ------------------------------------------------------------------
// Affichage
// ------------------------------------------------------------------

/** Échappe un texte avant affichage (contre les failles XSS). */
function e(mixed $texte): string
{
    return htmlspecialchars((string) $texte, ENT_QUOTES, 'UTF-8');
}

/** 12000 devient "12 000 FCFA" (RG8 : pas de décimales). */
function prix(int|float|string|null $montant, string $devise = 'FCFA'): string
{
    return number_format((int) $montant, 0, ',', ' ') . ($devise !== '' ? ' ' . $devise : '');
}

/** Nombre avec séparateur de milliers. */
function nombre(int|float|string|null $n): string
{
    return number_format((int) $n, 0, ',', ' ');
}

/** "Robe Pagne Été" devient "robe-pagne-ete". */
function slugify(string $texte): string
{
    $texte = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $texte) ?: $texte;
    $texte = strtolower(preg_replace('/[^A-Za-z0-9]+/', '-', $texte));
    return trim($texte, '-') ?: 'produit';
}

/** Transforme "S, M ,L" en ['S', 'M', 'L']. */
function liste(string $texte): array
{
    return array_values(array_unique(array_filter(array_map('trim', explode(',', $texte)), 'strlen')));
}

/** Couleur d'affichage d'une pastille à partir de son nom. */
function couleur_hex(string $nom): string
{
    $couleurs = [
        'rouge' => '#C8102E', 'noir' => '#1D1D1F', 'blanc' => '#FFFFFF', 'beige' => '#E8C9A0',
        'vert' => '#2E5E4E', 'bleu' => '#1F4E8C', 'jaune' => '#F2B705', 'rose' => '#F29CB4',
        'gris' => '#9A9A9A', 'marron' => '#6B3A20', 'orange' => '#F07C21', 'violet' => '#6A3FA0',
        'kaki' => '#6B6B3A', 'bordeaux' => '#6D0F1F', 'or' => '#C9A227', 'doré' => '#C9A227',
        'argent' => '#C0C0C0', 'camel' => '#C19A6B', 'bleu nuit' => '#14213D', 'corail' => '#F26B5B', 'turquoise' => '#5FC9BF', 'multicolore' => 'conic-gradient(#C8102E,#F2B705,#2E5E4E,#1F4E8C,#C8102E)',
    ];
    return $couleurs[mb_strtolower(trim($nom), 'UTF-8')] ?? '#CCCCCC';
}

/** Date lisible : "08/12/2026 à 21:04". */
function date_fr(?string $date, bool $heure = true): string
{
    if (!$date) {
        return '';
    }
    $t = strtotime($date);
    return date('d/m/Y', $t) . ($heure ? ' à ' . date('H:i', $t) : '');
}

/** "il y a 3 h", "il y a 2 j"... */
function il_y_a(?string $date): string
{
    $s = time() - strtotime((string) $date);
    return match (true) {
        $s < 60 => 'à l\'instant',
        $s < 3600 => 'il y a ' . intdiv($s, 60) . ' min',
        $s < 86400 => 'il y a ' . intdiv($s, 3600) . ' h',
        $s < 86400 * 30 => 'il y a ' . intdiv($s, 86400) . ' j',
        default => date_fr($date, false),
    };
}

/** Libellés et couleurs des statuts de commande. */
function statuts(): array
{
    return [
        'nouvelle' => 'Nouvelle',
        'confirmee' => 'Confirmée',
        'expediee' => 'Expédiée',
        'livree' => 'Livrée',
        'annulee' => 'Annulée',
    ];
}

function statut_label(string $statut): string
{
    return statuts()[$statut] ?? $statut;
}

// ------------------------------------------------------------------
// Adresses
// ------------------------------------------------------------------

/** Dossier de l'application dans l'adresse, ex. "/ta-boutique". */
function base_path(): string
{
    static $base = null;
    if ($base === null) {
        $base = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
    }
    return $base;
}

/** Les adresses courtes (/produit/3) fonctionnent si mod_rewrite est actif. */
function pretty_urls(): bool
{
    return getenv('HTTP_MOD_REWRITE') === 'On'
        || ($_SERVER['HTTP_MOD_REWRITE'] ?? '') === 'On'
        || ($_SERVER['REDIRECT_HTTP_MOD_REWRITE'] ?? '') === 'On';
}

/** Adresse d'une page : url('produit/3', ['ref' => 'x']). */
function url(string $chemin = '', array $params = []): string
{
    $chemin = trim($chemin, '/');
    if (pretty_urls()) {
        $adresse = base_path() . '/' . $chemin;
        return $adresse . ($params ? '?' . http_build_query($params) : '');
    }
    $params = $chemin !== '' ? ['url' => $chemin] + $params : $params;
    return base_path() . '/index.php' . ($params ? '?' . http_build_query($params) : '');
}

/** Adresse complète (avec le nom du site), pour les liens envoyés sur WhatsApp. */
function absolute_url(string $chemin): string
{
    $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    $hote = preg_replace('/[^A-Za-z0-9.:\-]/', '', (string) ($_SERVER['HTTP_HOST'] ?? 'localhost'));
    return ($https ? 'https' : 'http') . '://' . $hote . $chemin;
}

/** Adresse d'une page de l'espace vendeur. */
function admin_url(string $chemin = '', array $params = []): string
{
    return url(ADMIN_PATH . ($chemin !== '' ? '/' . trim($chemin, '/') : ''), $params);
}

/** Adresse d'un fichier CSS, JS ou image. */
function asset(string $chemin): string
{
    $fichier = ROOT . '/assets/' . ltrim($chemin, '/');
    $version = is_file($fichier) ? '?v=' . filemtime($fichier) : '';
    return base_path() . '/assets/' . ltrim($chemin, '/') . $version;
}

/** Adresse d'une photo de produit. */
function photo(?string $fichier): string
{
    return base_path() . '/uploads/' . rawurlencode($fichier ?: 'aucune-photo.png');
}

/** Redirige et arrête le script. */
function redirect(string $adresse): never
{
    header('Location: ' . $adresse);
    exit;
}

/** La page demandée correspond-elle à ce chemin ? (pour le menu actif) */
function route_active(string $debut): bool
{
    $actuelle = trim($_GET['url'] ?? '', '/');
    return $debut === '' ? $actuelle === '' : str_starts_with($actuelle, trim($debut, '/'));
}

// ------------------------------------------------------------------
// Formulaires, sécurité et messages
// ------------------------------------------------------------------

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(Csrf::token()) . '">';
}

/** Message affiché une seule fois après une redirection. */
function flash(string $message, string $type = 'succes'): void
{
    $_SESSION['_flash'][] = ['message' => $message, 'type' => $type];
}

function flashes(): array
{
    $messages = $_SESSION['_flash'] ?? [];
    unset($_SESSION['_flash']);
    return $messages;
}

/** Valeur précédemment tapée dans un formulaire, après une erreur. */
function old(string $champ, mixed $defaut = ''): mixed
{
    return $_SESSION['_old'][$champ] ?? $defaut;
}

function keep_old(array $valeurs): void
{
    $_SESSION['_old'] = $valeurs;
}

function clear_old(): void
{
    unset($_SESSION['_old']);
}

/** Paramètre de la boutique (nom, WhatsApp, adresse...). */
function setting(string $cle, string $defaut = ''): string
{
    return Setting::get($cle, $defaut);
}

/** Lien WhatsApp avec message déjà rempli. */
function whatsapp_link(string $numero, string $message = ''): string
{
    $numero = preg_replace('/\D/', '', $numero);
    // Numéro ivoirien à 10 chiffres saisi sans indicatif (07 00 00 00 00) : WhatsApp exige +225 devant
    if (strlen($numero) === 10 && $numero[0] === '0') {
        $numero = '225' . $numero;
    }
    // rawurlencode transforme espaces, accents et retours à la ligne pour qu'ils passent dans l'adresse
    return 'https://wa.me/' . $numero . ($message !== '' ? '?text=' . rawurlencode($message) : '');
}

// ------------------------------------------------------------------
// Icônes (SVG intégrés, style trait)
// ------------------------------------------------------------------

function icon(string $nom, int $taille = 20, string $classe = ''): string
{
    $chemins = [
        'bag' => '<path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"/><path d="M3 6h18"/><path d="M16 10a4 4 0 0 1-8 0"/>',
        'heart' => '<path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1-1.1a5.5 5.5 0 0 0-7.8 7.8l1 1.1L12 21l7.8-7.5 1-1.1a5.5 5.5 0 0 0 0-7.8z"/>',
        'search' => '<circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/>',
        'menu' => '<path d="M3 6h18M3 12h18M3 18h18"/>',
        'x' => '<path d="M18 6 6 18M6 6l12 12"/>',
        'copy' => '<rect x="9" y="9" width="13" height="13" rx="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/>',
        'share' => '<circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><path d="m8.6 13.5 6.8 4M15.4 6.5l-6.8 4"/>',
        'download' => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="m7 10 5 5 5-5M12 15V3"/>',
        'bell' => '<path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.9 1.9 0 0 0 3.4 0"/>',
        'truck' => '<path d="M1 3h15v13H1z"/><path d="M16 8h4l3 3v5h-7z"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/>',
        'shield' => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>',
        'chat' => '<path d="M21 11.5a8.4 8.4 0 0 1-9 8.4 8.6 8.6 0 0 1-3.8-.9L3 21l1.9-5.2A8.4 8.4 0 1 1 21 11.5z"/>',
        'refresh' => '<path d="M23 4v6h-6"/><path d="M1 20v-6h6"/><path d="M3.5 9a9 9 0 0 1 14.9-3.4L23 10M1 14l4.6 4.4A9 9 0 0 0 20.5 15"/>',
        'arrow-right' => '<path d="M5 12h14M12 5l7 7-7 7"/>',
        'arrow-left' => '<path d="M19 12H5M12 19l-7-7 7-7"/>',
        'check' => '<path d="M20 6 9 17l-5-5"/>',
        'tag' => '<path d="M20.6 13.4 13.4 20.6a2 2 0 0 1-2.8 0L2 12V2h10l8.6 8.6a2 2 0 0 1 0 2.8z"/><circle cx="7" cy="7" r="1.5"/>',
        'map' => '<path d="M21 10c0 7-9 13-9 13S3 17 3 10a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/>',
        'clock' => '<circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/>',
        'phone' => '<path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1 1 .4 1.9.7 2.8a2 2 0 0 1-.5 2.1L8 9.9a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.4c.9.3 1.8.6 2.8.7a2 2 0 0 1 1.7 2z"/>',
        'filter' => '<path d="M22 3H2l8 9.5V19l4 2v-8.5z"/>',
        'package' => '<path d="m16.5 9.4-9-5.2"/><path d="M21 16V8a2 2 0 0 0-1-1.7l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.7l7 4a2 2 0 0 0 2 0l7-4a2 2 0 0 0 1-1.7z"/><path d="M3.3 7 12 12l8.7-5M12 22V12"/>',
        'home' => '<path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><path d="M9 22V12h6v10"/>',
        'chart' => '<path d="M3 3v18h18"/><path d="m19 9-5 5-4-4-3 3"/>',
        'cart' => '<circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.7 13.4a2 2 0 0 0 2 1.6h9.7a2 2 0 0 0 2-1.6L23 6H6"/>',
        'box' => '<path d="M21 8v13H3V8"/><path d="M1 3h22v5H1z"/><path d="M10 12h4"/>',
        'grid' => '<rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/>',
        'user' => '<path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>',
        'receipt' => '<path d="M4 2v20l3-2 3 2 3-2 3 2 3-2 2 2V2l-2 2-3-2-3 2-3-2-3 2-3-2Z"/><path d="M8 8h8M8 12h8M8 16h5"/>',
        'lock' => '<rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/>',
        'users' => '<path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.9M16 3.1a4 4 0 0 1 0 7.8"/>',
        'percent' => '<path d="M19 5 5 19"/><circle cx="6.5" cy="6.5" r="2.5"/><circle cx="17.5" cy="17.5" r="2.5"/>',
        'settings' => '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 0 0 .3 1.8l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.7 1.7 0 0 0-1.8-.3 1.7 1.7 0 0 0-1 1.5V21a2 2 0 0 1-4 0v-.1a1.7 1.7 0 0 0-1.1-1.5 1.7 1.7 0 0 0-1.8.3l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1a1.7 1.7 0 0 0 .3-1.8 1.7 1.7 0 0 0-1.5-1H3a2 2 0 0 1 0-4h.1a1.7 1.7 0 0 0 1.5-1.1 1.7 1.7 0 0 0-.3-1.8l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1a1.7 1.7 0 0 0 1.8.3H9a1.7 1.7 0 0 0 1-1.5V3a2 2 0 0 1 4 0v.1a1.7 1.7 0 0 0 1 1.5 1.7 1.7 0 0 0 1.8-.3l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1a1.7 1.7 0 0 0-.3 1.8V9a1.7 1.7 0 0 0 1.5 1H21a2 2 0 0 1 0 4h-.1a1.7 1.7 0 0 0-1.5 1z"/>',
        'logout' => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="m16 17 5-5-5-5M21 12H9"/>',
        'eye' => '<path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/>',
        'plus' => '<path d="M12 5v14M5 12h14"/>',
        'edit' => '<path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.1 2.1 0 0 1 3 3L12 15l-4 1 1-4z"/>',
        'trash' => '<path d="M3 6h18M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6M10 11v6M14 11v6M9 6V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"/>',
        'printer' => '<path d="M6 9V2h12v7"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><path d="M6 14h12v8H6z"/>',
        'alert' => '<path d="M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0z"/><path d="M12 9v4M12 17h.01"/>',
        'star' => '<path d="m12 2 3.1 6.3 6.9 1-5 4.9 1.2 6.8L12 17.8 5.8 21l1.2-6.8-5-4.9 6.9-1z"/>',
        'sun' => '<circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/>',
        'moon' => '<path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z"/>',
        'trending' => '<path d="m23 6-9.5 9.5-5-5L1 18"/><path d="M17 6h6v6"/>',
    ];
    $c = $chemins[$nom] ?? '';
    return '<svg class="icon ' . e($classe) . '" width="' . $taille . '" height="' . $taille . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $c . '</svg>';
}

/** Logo WhatsApp (plein). */
function icon_whatsapp(int $taille = 22): string
{
    return '<svg width="' . $taille . '" height="' . $taille . '" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M17.5 14.4c-.3-.1-1.8-.9-2-1-.3-.1-.5-.1-.7.1-.2.3-.8 1-.9 1.2-.2.2-.3.2-.6.1-.3-.1-1.3-.5-2.4-1.5-.9-.8-1.5-1.8-1.7-2.1-.2-.3 0-.5.1-.6l.4-.5c.1-.2.2-.3.3-.5.1-.2 0-.4 0-.5l-.9-2.2c-.2-.6-.5-.5-.7-.5h-.6c-.2 0-.5.1-.8.4-.3.3-1 1-1 2.5s1.1 2.9 1.2 3.1c.1.2 2.1 3.2 5.1 4.5 2.5 1 3 .8 3.6.7.6-.1 1.8-.7 2-1.4.2-.7.2-1.3.2-1.4-.1-.1-.3-.2-.6-.3zM12 21.8c-1.8 0-3.5-.5-5-1.4l-.4-.2-3.7 1 1-3.6-.2-.4C2.7 15.6 2.2 13.8 2.2 12 2.2 6.6 6.6 2.2 12 2.2S21.8 6.6 21.8 12 17.4 21.8 12 21.8zM12 0C5.4 0 0 5.4 0 12c0 2.1.6 4.2 1.6 6L0 24l6.2-1.6C8 23.4 10 24 12 24c6.6 0 12-5.4 12-12S18.6 0 12 0z"/></svg>';
}

/** Script à placer dans <head> : applique le thème clair ou sombre avant l'affichage (pas de flash). */
function theme_script(): string
{
    return "<script>(function(){var t;try{t=localStorage.getItem('theme')}catch(e){}if(t!=='dark'&&t!=='light'){t=matchMedia('(prefers-color-scheme: dark)').matches?'dark':'light'}document.documentElement.dataset.theme=t})();</script>";
}

/** Bouton pour passer du mode clair au mode sombre. */
function theme_toggle(string $classe = 'icon-btn'): string
{
    return '<button class="' . e($classe) . ' theme-toggle" type="button" data-theme-toggle aria-label="Changer le thème clair ou sombre" title="Mode clair ou sombre">'
        . '<span class="theme-moon">' . icon('moon', 21) . '</span><span class="theme-sun">' . icon('sun', 21) . '</span></button>';
}

/** Numéro lisible : « 0700000001 » devient « 07 00 00 00 01 ». */
function tel_fr(string $telephone): string
{
    $chiffres = preg_replace('/\D/', '', $telephone);
    return strlen($chiffres) === 10 ? trim(chunk_split($chiffres, 2, ' ')) : $telephone;
}
