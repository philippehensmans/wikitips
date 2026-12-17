<?php
/**
 * News - Configuration
 * Application de publication d'articles avec analyse des droits humains
 */

// Charger la configuration locale si elle existe (non versionnée)
if (file_exists(__DIR__ . '/config.local.php')) {
    require_once __DIR__ . '/config.local.php';
}

// Mode debug (à désactiver en production)
if (!defined('DEBUG_MODE')) {
    define('DEBUG_MODE', false);
}

// Configuration de la base de données SQLite
if (!defined('DB_PATH')) {
    define('DB_PATH', __DIR__ . '/data/news.db');
}

// Configuration de l'API Claude
if (!defined('CLAUDE_API_KEY')) {
    define('CLAUDE_API_KEY', getenv('CLAUDE_API_KEY') ?: 'YOUR_API_KEY_HERE');
}
if (!defined('CLAUDE_API_URL')) {
    define('CLAUDE_API_URL', 'https://api.anthropic.com/v1/messages');
}
if (!defined('CLAUDE_MODEL')) {
    define('CLAUDE_MODEL', 'claude-sonnet-4-20250514');
}

// Configuration du site
if (!defined('SITE_NAME')) {
    define('SITE_NAME', 'News - Droits Humains');
}
if (!defined('SITE_DESCRIPTION')) {
    define('SITE_DESCRIPTION', 'Veille et analyse sous l\'angle des droits humains');
}
if (!defined('SITE_URL')) {
    $siteUrlEnv = getenv('SITE_URL');
    if ($siteUrlEnv) {
        define('SITE_URL', rtrim($siteUrlEnv, '/'));
    } elseif (php_sapi_name() !== 'cli' && !empty($_SERVER['HTTP_HOST'])) {
        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        define('SITE_URL', $scheme . '://' . $_SERVER['HTTP_HOST']);
    } else {
        // En CLI sans SITE_URL défini, utiliser localhost par défaut
        // IMPORTANT: Définissez SITE_URL dans config.local.php ou en variable
        // d'environnement pour que le cron newsletter fonctionne
        define('SITE_URL', 'http://localhost:8080');
    }
}

// Configuration de sécurité
if (!defined('API_SECRET_KEY')) {
    // Vide = API d'analyse désactivée (aucune valeur par défaut connue)
    define('API_SECRET_KEY', getenv('API_SECRET_KEY') ?: '');
}

// Configuration Bluesky (AT Protocol)
// Créez un "App Password" sur https://bsky.app/settings/app-passwords
if (!defined('BLUESKY_IDENTIFIER')) {
    define('BLUESKY_IDENTIFIER', ''); // Votre handle (ex: user.bsky.social) ou email
}
if (!defined('BLUESKY_APP_PASSWORD')) {
    define('BLUESKY_APP_PASSWORD', ''); // App Password (pas votre mot de passe principal)
}
if (!defined('BLUESKY_AUTO_SHARE')) {
    define('BLUESKY_AUTO_SHARE', false); // Partage automatique à la création d'article
}

// Configuration Mailchimp
// Créez un compte sur https://mailchimp.com et obtenez une API key
// L'API key se trouve dans Account > Extras > API keys
if (!defined('MAILCHIMP_API_KEY')) {
    define('MAILCHIMP_API_KEY', getenv('MAILCHIMP_API_KEY') ?: '');
}
if (!defined('MAILCHIMP_LIST_ID')) {
    define('MAILCHIMP_LIST_ID', getenv('MAILCHIMP_LIST_ID') ?: ''); // Audience/List ID
}
if (!defined('MAILCHIMP_FROM_NAME')) {
    define('MAILCHIMP_FROM_NAME', SITE_NAME);
}
if (!defined('NEWSLETTER_DAY')) {
    define('NEWSLETTER_DAY', 'monday'); // Jour d'envoi de la newsletter hebdomadaire
}
if (!defined('MAILCHIMP_NEWSLETTER_TAG')) {
    define('MAILCHIMP_NEWSLETTER_TAG', 'newsletter-hebdo'); // Tag pour cibler les abonnés newsletter
}

// Configuration Matomo Analytics
// Pour le plugin WP Matomo, renseignez les URLs du tracker et du JS
if (!defined('MATOMO_TRACKER_URL')) {
    define('MATOMO_TRACKER_URL', ''); // Ex: '//www.k1m.be/wp-content/plugins/matomo/app/matomo.php'
}
if (!defined('MATOMO_JS_URL')) {
    define('MATOMO_JS_URL', ''); // Ex: '//www.k1m.be/wp-content/uploads/matomo/matomo.js'
}
if (!defined('MATOMO_SITE_ID')) {
    define('MATOMO_SITE_ID', ''); // Ex: '1'
}
// Domaine cookie pour le tracking cross-sous-domaines (optionnel)
// Ex: '*.www.k1m.be'
if (!defined('MATOMO_COOKIE_DOMAIN')) {
    define('MATOMO_COOKIE_DOMAIN', '');
}

// Token secret pour les appels cron via HTTP (ex: cron-job.org)
// Définissez un token aléatoire dans config.local.php
if (!defined('CRON_SECRET_TOKEN')) {
    define('CRON_SECRET_TOKEN', getenv('CRON_SECRET_TOKEN') ?: '');
}

// Ancien chemin de base (pour redirection automatique)
// Si l'application était précédemment accessible sous /wikitips/,
// les requêtes seront redirigées vers /news/
if (!defined('OLD_BASE_PATH')) {
    define('OLD_BASE_PATH', '/wikitips');
}

// Redirection automatique de l'ancien chemin vers le nouveau (HTTP uniquement)
if (php_sapi_name() !== 'cli') {
    $requestUri = $_SERVER['REQUEST_URI'] ?? '';
    if (defined('OLD_BASE_PATH') && OLD_BASE_PATH !== '' && preg_match('#^' . preg_quote(OLD_BASE_PATH, '#') . '(/.*)?$#i', $requestUri, $matches)) {
        $newBasePath = defined('BASE_PATH') ? BASE_PATH : '/news';
        $newPath = $newBasePath . ($matches[1] ?? '/');
        header('HTTP/1.1 301 Moved Permanently');
        header('Location: ' . $newPath);
        exit;
    }
}

// Chemin de base (auto-détecté ou défini manuellement)
// Ex: si installé dans /news/, définir BASE_PATH = '/news'
if (!defined('BASE_PATH')) {
    $basePathEnv = getenv('BASE_PATH');
    if ($basePathEnv !== false) {
        define('BASE_PATH', rtrim($basePathEnv, '/'));
    } elseif (php_sapi_name() === 'cli') {
        // En CLI, pas d'auto-détection possible — utiliser un défaut vide
        define('BASE_PATH', '');
    } else {
        // Auto-détection du chemin de base en HTTP
        $scriptName = $_SERVER['SCRIPT_NAME'] ?? '';
        $basePath = rtrim(dirname($scriptName), '/');
        // Éviter les doubles slashes pour la racine
        define('BASE_PATH', $basePath === '/' ? '' : $basePath);
    }
}

require_once __DIR__ . '/includes/Helpers.php';

/**
 * Génère une URL avec le chemin de base
 */
function url(string $path = ''): string {
    $path = ltrim($path, '/');
    return BASE_PATH . '/' . $path;
}

/**
 * Récupère l'image og:image d'une URL source
 * Tente d'abord og:image, puis twitter:image.
 *
 * Protection SSRF : seules les URLs http(s) vers des adresses publiques sont
 * acceptées, l'adresse IP est épinglée (CURLOPT_RESOLVE) et chaque redirection
 * est revalidée.
 */
function fetchOgImage(string $url): ?string {
    if (empty($url) || !filter_var($url, FILTER_VALIDATE_URL)) {
        return null;
    }

    $html = null;
    $httpCode = 0;
    $current = $url;

    for ($hop = 0; $hop <= 3; $hop++) {
        $target = ia_resolve_public_target($current);
        if ($target === null) {
            return null;
        }
        [$host, $port, $ip] = $target;

        $ch = curl_init($current);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_HEADER => true,
            CURLOPT_TIMEOUT => 10,
            CURLOPT_USERAGENT => 'Mozilla/5.0 (compatible; WikiTips/1.0)',
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
            CURLOPT_REDIR_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
            CURLOPT_RESOLVE => ["$host:$port:" . (str_contains($ip, ':') ? "[$ip]" : $ip)],
            CURLOPT_MAXFILESIZE => 2 * 1024 * 1024,
        ]);
        $response = curl_exec($ch);
        $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $headerSize = (int)curl_getinfo($ch, CURLINFO_HEADER_SIZE);
        curl_close($ch);

        if ($response === false) {
            return null;
        }

        if ($httpCode >= 300 && $httpCode < 400) {
            if (!preg_match('/^Location:\s*(\S+)/mi', substr($response, 0, $headerSize), $m)) {
                return null;
            }
            $current = ia_absolute_url($current, trim($m[1]));
            continue;
        }

        $html = substr($response, $headerSize);
        break;
    }

    if ($html === null || $httpCode !== 200 || $html === '') {
        return null;
    }

    // Chercher og:image
    if (preg_match('/<meta[^>]+property=["\']og:image["\'][^>]+content=["\']([^"\']+)["\']/i', $html, $matches)) {
        return $matches[1];
    }
    // Variante avec content avant property
    if (preg_match('/<meta[^>]+content=["\']([^"\']+)["\'][^>]+property=["\']og:image["\']/i', $html, $matches)) {
        return $matches[1];
    }

    // Chercher twitter:image
    if (preg_match('/<meta[^>]+(?:name|property)=["\']twitter:image["\'][^>]+content=["\']([^"\']+)["\']/i', $html, $matches)) {
        return $matches[1];
    }
    if (preg_match('/<meta[^>]+content=["\']([^"\']+)["\'][^>]+(?:name|property)=["\']twitter:image["\']/i', $html, $matches)) {
        return $matches[1];
    }

    return null;
}

/**
 * Valide qu'une URL pointe vers une adresse publique et retourne [host, port, ip].
 * Retourne null si le schéma n'est pas http(s) ou si l'hôte résout vers une adresse privée/réservée.
 */
function ia_resolve_public_target(string $url): ?array {
    $parts = parse_url($url);
    if (!$parts || empty($parts['scheme']) || empty($parts['host'])) {
        return null;
    }
    $scheme = strtolower($parts['scheme']);
    if ($scheme !== 'http' && $scheme !== 'https') {
        return null;
    }
    $host = strtolower(trim($parts['host'], '[]'));
    $port = $parts['port'] ?? ($scheme === 'https' ? 443 : 80);

    // Adresse littérale : vérifier directement
    if (filter_var($host, FILTER_VALIDATE_IP)) {
        $ips = [$host];
    } else {
        $ips = [];
        foreach ((array)gethostbynamel($host) as $ip) {
            $ips[] = $ip;
        }
        foreach ((array)@dns_get_record($host, DNS_AAAA) as $rec) {
            if (!empty($rec['ipv6'])) {
                $ips[] = $rec['ipv6'];
            }
        }
    }
    if (empty($ips)) {
        return null;
    }

    // Plages IPv4 non couvertes par les filtres PHP (CGNAT, benchmark, multicast)
    $extraDenied = ['100.64.0.0/10', '198.18.0.0/15', '192.0.0.0/24', '224.0.0.0/4'];

    foreach ($ips as $ip) {
        $public = filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE);
        if ($public === false) {
            return null; // au moins une adresse interne : on refuse
        }
        if (strpos($ip, ':') === false) {
            foreach ($extraDenied as $cidr) {
                if (ia_ipv4_in_cidr($ip, $cidr)) {
                    return null;
                }
            }
        }
    }

    return [$host, $port, $ips[0]];
}

/**
 * Vérifie si une adresse IPv4 appartient à un bloc CIDR
 */
function ia_ipv4_in_cidr(string $ip, string $cidr): bool {
    [$net, $bits] = explode('/', $cidr);
    $mask = -1 << (32 - (int)$bits);
    return (ip2long($ip) & $mask) === (ip2long($net) & $mask);
}

/**
 * Résout une URL de redirection relative par rapport à l'URL courante
 */
function ia_absolute_url(string $base, string $location): string {
    if (preg_match('#^https?://#i', $location)) {
        return $location;
    }
    $b = parse_url($base);
    $origin = $b['scheme'] . '://' . $b['host'] . (isset($b['port']) ? ':' . $b['port'] : '');
    if (str_starts_with($location, '/')) {
        return $origin . $location;
    }
    $dir = isset($b['path']) ? rtrim(dirname($b['path']), '/') : '';
    return $origin . $dir . '/' . $location;
}

/**
 * Extrait la première image d'un contenu HTML
 */
function extractFirstImage(string $html): ?string {
    if (empty($html)) {
        return null;
    }
    if (preg_match('/<img[^>]+src=["\']([^"\']+)["\']/i', $html, $matches)) {
        return $matches[1];
    }
    return null;
}

/**
 * Ajoute l'URL de l'article en italique sous chaque image du contenu HTML.
 * - Les images déjà dans une <figure> reçoivent (ou voient compléter) un <figcaption>.
 * - Les images isolées sont enveloppées dans une <figure> avec <figcaption>.
 */
function addImageCaption(string $html, string $url): string {
    if (empty($html) || stripos($html, '<img') === false || empty($url)) {
        return $html;
    }

    $safeUrl = htmlspecialchars($url, ENT_QUOTES, 'UTF-8');
    $emUrl = '<em>' . $safeUrl . '</em>';

    // Séparer le HTML en tronçons : dans/hors <figure>
    $parts = preg_split('/(<figure\b[^>]*>.*?<\/figure>)/is', $html, -1, PREG_SPLIT_DELIM_CAPTURE);

    foreach ($parts as $i => &$part) {
        if ($i % 2 === 1) {
            // Tronçon : bloc <figure>...</figure>
            if (strpos($part, $url) !== false) {
                continue;
            }
            if (preg_match('/<figcaption\b[^>]*>.*?<\/figcaption>/is', $part)) {
                // Ajouter l'URL à la fin du <figcaption> existant
                $part = preg_replace(
                    '/<\/figcaption>/i',
                    '<br>' . $emUrl . '</figcaption>',
                    $part,
                    1
                );
            } else {
                // Insérer un <figcaption> avant </figure>
                $part = preg_replace(
                    '/<\/figure>/i',
                    '<figcaption>' . $emUrl . '</figcaption></figure>',
                    $part,
                    1
                );
            }
        } else {
            // Tronçon hors <figure> : envelopper les <img> isolées
            $part = preg_replace(
                '/(<img\b[^>]*\/?>)/i',
                '<figure>$1<figcaption>' . $emUrl . '</figcaption></figure>',
                $part
            );
        }
    }
    unset($part);

    return implode('', $parts);
}

// En-têtes de sécurité (envoyés avant toute sortie)
if (php_sapi_name() !== 'cli' && !headers_sent()) {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
}

// Session : cookie HttpOnly, SameSite, Secure en HTTPS. Démarrée tôt pour éviter "headers already sent"
if (session_status() === PHP_SESSION_NONE && php_sapi_name() !== 'cli') {
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

// Fuseau horaire
date_default_timezone_set('Europe/Brussels');

// Gestion des erreurs
if (DEBUG_MODE) {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
} else {
    error_reporting(0);
    ini_set('display_errors', 0);
}

// Autoloader simple
spl_autoload_register(function ($class) {
    $file = __DIR__ . '/includes/' . $class . '.php';
    if (file_exists($file)) {
        require_once $file;
    }
});
