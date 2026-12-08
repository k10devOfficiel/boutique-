<?php
declare(strict_types=1);

namespace App\Models;

/**
 * Le reçu d'une commande. Une seule logique, du client au vendeur :
 *
 *  - nouvelle, confirmée, expédiée : BON DE COMMANDE, « Montant à payer à la livraison »
 *  - livrée                         : REÇU DE PAIEMENT n° REC-AAAA-NNNNN, mode de paiement, tampon PAYÉ
 *  - annulée                        : BON DE COMMANDE barré du tampon ANNULÉE, rien à payer
 *
 * Le code de contrôle (8 caractères) est calculé à partir de la référence, du total et de la date :
 * le vendeur peut vérifier qu'un reçu présenté n'a pas été modifié.
 */
final class Receipt
{
    public const MODES_PAIEMENT = ['Espèces', 'Orange Money', 'MTN MoMo', 'Moov Money', 'Wave'];

    public static function build(array $commande): array
    {
        $statut = $commande['statut'];
        $paye = $statut === 'livree';
        return [
            'paye' => $paye,
            'annule' => $statut === 'annulee',
            'titre' => $paye ? 'Reçu de paiement' : 'Bon de commande',
            'numero' => $paye && $commande['recu_numero'] ? $commande['recu_numero'] : $commande['reference'],
            'date' => $paye && $commande['paye_le'] ? $commande['paye_le'] : $commande['created_at'],
            'libelle_total' => match (true) {
                $paye => 'Montant payé',
                $statut === 'annulee' => 'Commande annulée',
                default => 'À payer à la livraison',
            },
            'code' => self::code($commande),
        ];
    }

    public static function code(array $commande): string
    {
        $base = $commande['reference'] . '|' . $commande['total'] . '|' . $commande['created_at'];
        return strtoupper(substr(hash_hmac('sha256', $base, defined('APP_KEY') ? APP_KEY : DB_NAME . DB_PASS), 0, 8));
    }
}
