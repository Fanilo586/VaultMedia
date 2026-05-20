<<<<<<< HEAD
# VaultMedia — Documentation d'installation

## Prérequis
- PHP 8.1+ avec extensions: sqlite3, openssl, fileinfo
- Apache avec mod_rewrite (ou Nginx équivalent)
- Dossier projet accessible via web

## Installation rapide

```bash
# 1. Copier le projet dans votre serveur web
cp -r vaultmedia/ /var/www/html/

# 2. Donner les permissions
chmod 700 vaultmedia/data vaultmedia/uploads vaultmedia/locked
chmod 755 vaultmedia/assets vaultmedia/api

# 3. Éditer la configuration
nano vaultmedia/includes/config.php
# → Modifier VAULT_KEY (clé secrète unique)
# → Modifier SITE_URL
```

## Configuration (includes/config.php)
```php
define('VAULT_KEY', 'VOTRE_CLE_SECRETE_UNIQUE_ICI'); // IMPORTANT: changez ceci!
define('SITE_URL', 'https://votredomaine.com/vaultmedia');
define('MAX_FILE_SIZE', 500 * 1024 * 1024); // 500MB
```

## Architecture du projet
```
vaultmedia/
├── index.php          # Page principale — upload + création produit
├── player.php         # Lecteur sécurisé
├── dashboard.php      # Liste des produits
├── .htaccess          # Sécurité Apache
│
├── api/
│   ├── create.php     # POST: crée et verrouille un produit
│   ├── access.php     # POST: valide accès (code/paiement)
│   ├── stream.php     # GET: streaming sécurisé du contenu
│   └── download-vault.php  # GET: téléchargement fichier .vault
│
├── includes/
│   ├── config.php     # Configuration globale
│   ├── db.php         # Base SQLite + schéma
│   └── functions.php  # Chiffrement AES-256, helpers
│
├── assets/
│   ├── css/main.css   # Styles principaux
│   ├── css/player.css # Styles du lecteur
│   ├── js/upload.js   # Logique upload
│   ├── js/form.js     # Logique formulaire multi-étapes
│   └── js/player.js   # Lecteur sécurisé + anti-copie
│
├── data/              # Base SQLite (protégée, non-web-accessible)
├── uploads/           # Fichiers originaux temporaires (protégé)
└── locked/            # Fichiers .vault chiffrés (protégé)
```

## Sécurité du système de verrouillage

### Chiffrement AES-256-CBC
Chaque fichier est chiffré avec une clé dérivée de `VAULT_KEY + product_id`.
Format du fichier .vault:
```
[IV_hex]:[AES256_CBC_encrypted(VAULTMEDIA_V1||{json_meta}||{contenu_brut})]
```

### Protection côté serveur
- Fichiers originaux supprimés après chiffrement
- Dossiers `data/`, `uploads/`, `locked/` inaccessibles depuis le web
- Tokens d'accès avec expiration configurable
- Log de chaque lecture (IP, User-Agent, timestamp)
- Filigrane numérique par session

### Protection côté client (player.js)
- Blocage clic-droit sur tous les médias
- Blocage raccourcis clavier (Ctrl+S, Ctrl+U, F12, PrintScreen…)
- Blocage drag & drop
- Détection basique des DevTools
- Pause automatique si onglet masqué
- Attributs HTML: `controlsList="nodownload"`, `disablePictureInPicture`
- Images: `pointer-events:none`, `user-select:none`, `draggable:false`

### Ce que le fichier .vault contient
- Contenu chiffré (illisible sans la clé serveur)
- Métadonnées: product_id, watermark_key, domain, player_type, mime
- Ne peut être lu que par cette plateforme (clé VAULT_KEY requise)

## Intégration paiement (Stripe)
Dans `player.php`, remplacez la simulation par:
```js
// Ouvrir Stripe Checkout
const stripe = Stripe('pk_live_...');
const session = await fetch('/api/create-checkout.php', {...});
stripe.redirectToCheckout({ sessionId: session.id });
// Après paiement: webhook PHP vérifie et émet token
```

## Types d'accès supportés
| Type    | Description                              |
|---------|------------------------------------------|
| `free`  | Lecture gratuite pour tous               |
| `paid`  | Paiement requis (intégrer Stripe/PayPal) |
| `code`  | Code secret partagé par l'artiste        |

## Lecteurs disponibles
| Player | Fichiers supportés           |
|--------|------------------------------|
| Audio  | MP3, AAC, FLAC, WAV, OGG     |
| Vidéo  | MP4, WebM, MOV               |
| Image  | JPG, PNG, GIF, WebP, SVG     |


