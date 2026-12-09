<?php
/**
 * Toutes les adresses de l'application et le contrôleur qui s'en occupe.
 */
declare(strict_types=1);

use App\Core\Router;
use App\Controllers\HomeController;
use App\Controllers\ShopController;
use App\Controllers\CartController;
use App\Controllers\CheckoutController;
use App\Controllers\AccountController;
use App\Controllers\CourierController;
use App\Controllers\PageController;
use App\Controllers\Admin\AuthController;
use App\Controllers\Admin\DashboardController;
use App\Controllers\Admin\OrderController;
use App\Controllers\Admin\ProductController;
use App\Controllers\Admin\CategoryController;
use App\Controllers\Admin\CouponController;
use App\Controllers\Admin\ZoneController;
use App\Controllers\Admin\CustomerController;
use App\Controllers\Admin\SettingController;
use App\Controllers\Admin\StatusController;

$r = new Router();

// ---------------- Boutique ----------------
$r->get('', [HomeController::class, 'index']);
$r->get('boutique', [ShopController::class, 'index']);
$r->get('categorie/{slug}', [ShopController::class, 'category']);
$r->get('produit/{id}', [ShopController::class, 'show']);
$r->get('produit/{id}/{slug}', [ShopController::class, 'show']);

$r->get('panier', [CartController::class, 'index']);
$r->get('statut/{id}', [ShopController::class, 'statusImage']);
$r->post('alerte-stock', [ShopController::class, 'alert']);
$r->post('panier/ajouter', [CartController::class, 'add']);
$r->post('panier/modifier', [CartController::class, 'update']);
$r->post('panier/retirer', [CartController::class, 'remove']);
$r->post('panier/code-promo', [CartController::class, 'coupon']);
$r->post('panier/code-promo/retirer', [CartController::class, 'removeCoupon']);

$r->get('commande', [CheckoutController::class, 'index']);
$r->post('commande', [CheckoutController::class, 'store']);
$r->get('commande/merci/{slug}', [CheckoutController::class, 'thanks']);
$r->get('commande/image/{slug}', [CheckoutController::class, 'image']);
$r->get('commande/photo/{slug}', [CheckoutController::class, 'photo']);

// Espace client
$r->get('connexion', [AccountController::class, 'login']);
$r->post('connexion', [AccountController::class, 'authenticate']);
$r->get('inscription', [AccountController::class, 'register']);
$r->post('inscription', [AccountController::class, 'store']);
$r->post('deconnexion', [AccountController::class, 'logout']);
$r->get('compte', [AccountController::class, 'index']);
$r->post('compte', [AccountController::class, 'update']);
$r->post('compte/mot-de-passe', [AccountController::class, 'password']);
$r->get('compte/recu/{slug}', [AccountController::class, 'receipt']);
// Livreur : lien secret reçu sur WhatsApp
$r->get('livreur/{slug}', [CourierController::class, 'show']);
$r->post('livreur/{slug}', [CourierController::class, 'deliver']);
// Anciennes adresses : le suivi se fait maintenant dans « Mon compte »
$r->get('suivi', [AccountController::class, 'index']);

$r->get('livraison', [PageController::class, 'delivery']);
$r->get('contact', [PageController::class, 'contact']);

// ---------------- Espace vendeur ----------------
$a = ADMIN_PATH;
$r->get("$a/connexion", [AuthController::class, 'login']);
$r->post("$a/connexion", [AuthController::class, 'authenticate']);
$r->get("$a/installation", [AuthController::class, 'setup']);
$r->post("$a/installation", [AuthController::class, 'storeSetup']);
$r->post("$a/deconnexion", [AuthController::class, 'logout']);
$r->get("$a/compte", [AuthController::class, 'account']);
$r->post("$a/compte", [AuthController::class, 'updateAccount']);

$r->get($a, [DashboardController::class, 'index']);

$r->get("$a/commandes", [OrderController::class, 'index']);
$r->get("$a/commandes/{id}", [OrderController::class, 'show']);
$r->get("$a/commandes/{id}/imprimer", [OrderController::class, 'print']);
$r->post("$a/commandes/{id}/statut", [OrderController::class, 'status']);

$r->get("$a/produits", [ProductController::class, 'index']);
$r->get("$a/produits/nouveau", [ProductController::class, 'create']);
$r->post("$a/produits/nouveau", [ProductController::class, 'store']);
$r->get("$a/produits/{id}", [ProductController::class, 'edit']);
$r->post("$a/produits/{id}", [ProductController::class, 'update']);
$r->post("$a/produits/{id}/supprimer", [ProductController::class, 'destroy']);
$r->post("$a/produits/{id}/basculer", [ProductController::class, 'toggle']);
$r->post("$a/photos/{id}/principale", [ProductController::class, 'mainImage']);
$r->post("$a/photos/{id}/supprimer", [ProductController::class, 'deleteImage']);

$r->get("$a/categories", [CategoryController::class, 'index']);
$r->post("$a/categories", [CategoryController::class, 'store']);
$r->post("$a/categories/{id}", [CategoryController::class, 'update']);
$r->post("$a/categories/{id}/supprimer", [CategoryController::class, 'destroy']);

$r->get("$a/codes-promo", [CouponController::class, 'index']);
$r->post("$a/codes-promo", [CouponController::class, 'store']);
$r->post("$a/codes-promo/{id}/basculer", [CouponController::class, 'toggle']);
$r->post("$a/codes-promo/{id}/supprimer", [CouponController::class, 'destroy']);

$r->get("$a/livraison", [ZoneController::class, 'index']);
$r->post("$a/livraison", [ZoneController::class, 'store']);
$r->post("$a/livraison/{id}", [ZoneController::class, 'update']);
$r->post("$a/livraison/{id}/basculer", [ZoneController::class, 'toggle']);
$r->post("$a/livraison/{id}/supprimer", [ZoneController::class, 'destroy']);

$r->get("$a/statuts", [StatusController::class, 'index']);
$r->post("$a/alertes/{id}/prevenu", [DashboardController::class, 'alertNotified']);
$r->get("$a/clients", [CustomerController::class, 'index']);
$r->post("$a/clients/{id}/mot-de-passe", [CustomerController::class, 'resetPassword']);

$r->get("$a/parametres", [SettingController::class, 'index']);
$r->post("$a/parametres", [SettingController::class, 'update']);

return $r;
