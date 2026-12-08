"""Génère database/demo.sql : produits, variantes, zones, codes promo et
commandes de démonstration réparties sur les 90 derniers jours.
Les dates sont relatives (NOW() - INTERVAL ...) : les statistiques restent
à jour quel que soit le jour de l'import.
Écrit aussi images.json, la liste des illustrations à générer.
"""
import json
import random

random.seed(2026)
COUL = {
    'Rouge': '#C8102E', 'Noir': '#1D1D1F', 'Blanc': '#FFFFFF', 'Beige': '#D9B48A', 'Vert': '#2E5E4E',
    'Bleu': '#1F4E8C', 'Jaune': '#E0A800', 'Rose': '#E07A9B', 'Gris': '#8A8A8A', 'Marron': '#6B3A20',
    'Kaki': '#6B6B3A', 'Bordeaux': '#6D0F1F', 'Or': '#C9A227', 'Argent': '#9EA3A8', 'Bleu nuit': '#14213D',
}
FOND = {
    'Rouge': '#FFE3E6', 'Noir': '#EFE9EA', 'Blanc': '#D6CEC8', 'Beige': '#F6EEE6', 'Vert': '#E4EFEA',
    'Bleu': '#E3ECF7', 'Jaune': '#FFF4D6', 'Rose': '#FDE8EF', 'Gris': '#EEEEEE', 'Marron': '#F3E9E2',
    'Kaki': '#EEF0E4', 'Bordeaux': '#F6E2E5', 'Or': '#FBF3DC', 'Argent': '#DDE1E5', 'Bleu nuit': '#E4E8F0',
}
ADULTE = ['S', 'M', 'L', 'XL']
CATS = [
    (1, 'Femme', 'femme', 'Robes, jupes et hauts pour toutes les occasions.'),
    (2, 'Homme', 'homme', 'Chemises, polos, pantalons et sweats.'),
    (3, 'Enfant', 'enfant', 'Des tenues confortables pour les petits.'),
    (4, 'Chaussures', 'chaussures', 'Baskets, escarpins, sandales et bottines.'),
    (5, 'Accessoires', 'accessoires', 'Sacs, casquettes, lunettes et bijoux.'),
]
# (cat, nom, description, prix, promo, vedette, icône, couleurs, tailles, jours depuis l'ajout, stock de base)
P = [
    (1, 'Robe pagne wax', 'Robe mi-longue en pagne wax, coupe ajustée à la taille et fermeture éclair dans le dos. Coton 100 %.', 15000, 12000, 1, 'GiDress', ['Rouge', 'Jaune', 'Vert'], ADULTE, 80, 6),
    (1, 'Robe longue de soirée', 'Robe longue fluide pour tes cérémonies, dos légèrement ouvert.', 25000, None, 1, 'GiLargeDress', ['Noir', 'Bordeaux'], ['S', 'M', 'L'], 60, 3),
    (1, 'Jupe plissée', 'Jupe plissée longue, taille élastique, tombé léger.', 9000, None, 0, 'GiSkirt', ['Noir', 'Rose', 'Beige'], ['S', 'M', 'L'], 75, 5),
    (1, 'Robe ample d\'été', 'Robe ample et légère, parfaite pour la chaleur d\'Abidjan.', 12000, 9500, 0, 'GiAmpleDress', ['Bleu', 'Blanc', 'Jaune'], ADULTE, 20, 5),
    (1, 'Débardeur côtelé', 'Débardeur près du corps en maille côtelée stretch.', 4500, None, 0, 'GiTankTop', ['Blanc', 'Noir', 'Rose'], ['S', 'M', 'L'], 40, 8),
    (2, 'Chemise en lin', 'Chemise légère en lin, manches longues, coupe droite.', 11000, None, 1, 'GiShirt', ['Blanc', 'Beige', 'Bleu'], ['M', 'L', 'XL'], 85, 6),
    (2, 'Polo piqué', 'Polo en coton piqué, col classique deux boutons.', 8000, None, 0, 'GiPoloShirt', ['Noir', 'Blanc', 'Bleu nuit'], ADULTE + ['XXL'], 70, 7),
    (2, 'T-shirt oversize', 'T-shirt ample en coton épais, col rond, coupe tendance.', 6000, 5000, 1, 'GiTShirt', ['Noir', 'Blanc', 'Rouge'], ['M', 'L', 'XL', 'XXL'], 50, 10),
    (2, 'Pantalon chino', 'Pantalon chino en coton stretch, coupe ajustée.', 13000, None, 0, 'GiTrousers', ['Beige', 'Kaki', 'Noir'], ['38', '40', '42', '44'], 65, 4),
    (2, 'Sweat à capuche', 'Sweat molletonné à capuche, poche kangourou.', 16000, None, 1, 'GiHoodie', ['Gris', 'Noir', 'Bordeaux'], ADULTE, 12, 5),
    (2, 'Veste matelassée', 'Veste matelassée légère, idéale pour la saison fraîche.', 28000, 22000, 0, 'GiMonclerJacket', ['Noir', 'Kaki'], ['M', 'L', 'XL'], 9, 3),
    (2, 'Short cargo', 'Short cargo avec poches latérales, toile résistante.', 9000, None, 0, 'GiShorts', ['Kaki', 'Beige', 'Noir'], ['38', '40', '42', '44'], 55, 6),
    (3, 'Ensemble t-shirt et short', 'Ensemble deux pièces en coton doux pour enfant.', 7000, None, 0, 'GiTShirt', ['Jaune', 'Bleu', 'Rouge'], ['2 ans', '4 ans', '6 ans', '8 ans', '10 ans'], 45, 5),
    (3, 'Robe fillette', 'Robe à volants pour fillette, coton léger.', 8500, 7000, 0, 'GiDress', ['Rose', 'Jaune'], ['2 ans', '4 ans', '6 ans', '8 ans'], 30, 4),
    (3, 'Sweat enfant', 'Sweat à capuche pour enfant, intérieur molletonné.', 9000, None, 0, 'GiHoodie', ['Jaune', 'Bleu'], ['4 ans', '6 ans', '8 ans', '10 ans'], 6, 4),
    (4, 'Baskets montantes', 'Baskets montantes en toile, semelle blanche cousue.', 18000, None, 1, 'GiConverseShoe', ['Blanc', 'Noir'], ['39', '40', '41', '42', '43', '44'], 88, 3),
    (4, 'Baskets de course', 'Baskets légères et respirantes, semelle amortissante.', 22000, 18500, 1, 'GiRunningShoe', ['Noir', 'Blanc', 'Rouge'], ['40', '41', '42', '43', '44'], 25, 3),
    (4, 'Escarpins', 'Escarpins à talon 8 cm, bout pointu.', 16000, None, 0, 'GiHighHeel', ['Noir', 'Rouge', 'Beige'], ['36', '37', '38', '39', '40'], 58, 3),
    (4, 'Sandales en cuir', 'Sandales en cuir véritable, fabriquées à la main.', 10000, None, 0, 'GiSandal', ['Marron', 'Noir'], ['38', '39', '40', '41', '42', '43'], 35, 4),
    (4, 'Bottines', 'Bottines en simili cuir, fermeture zippée.', 24000, None, 0, 'GiLeatherBoot', ['Marron', 'Noir'], ['38', '39', '40', '41', '42'], 70, 0),
    (5, 'Sac à main', 'Sac à main en simili cuir avec bandoulière amovible.', 14000, None, 1, 'GiHandBag', ['Noir', 'Marron', 'Rouge'], ['Unique'], 78, 6),
    (5, 'Casquette', 'Casquette brodée, réglable à l\'arrière.', 5000, None, 0, 'GiBilledCap', ['Noir', 'Blanc', 'Rouge'], ['Unique'], 48, 12),
    (5, 'Lunettes de soleil', 'Lunettes de soleil protection UV400, monture légère.', 7500, 6000, 0, 'GiSunglasses', ['Noir', 'Marron'], ['Unique'], 15, 8),
    (5, 'Ceinture en cuir', 'Ceinture en cuir, boucle métal brossé.', 6500, None, 0, 'GiBelt', ['Noir', 'Marron'], ['90', '100', '110'], 62, 5),
    (5, 'Collier doré', 'Collier fin en acier doré, ne noircit pas.', 9000, None, 0, 'GiNecklace', ['Or'], ['Unique'], 3, 6),
    (5, 'Montre classique', 'Montre à quartz, bracelet en acier inoxydable.', 20000, None, 0, 'GiWatch', ['Noir', 'Argent'], ['Unique'], 40, 2),
    (5, 'Sac à dos', 'Sac à dos urbain avec compartiment ordinateur.', 15000, 12500, 0, 'GiBackpack', ['Noir', 'Kaki'], ['Unique'], 2, 5),
]
ZONES = [('Cocody', 1500, '24 h'), ('Plateau', 1500, '24 h'), ('Marcory', 1500, '24 h'), ('Treichville', 1500, '24 h'),
         ('Adjamé', 1500, '24 h'), ('Koumassi', 1500, '24 h'), ('Yopougon', 2000, '24 à 48 h'), ('Abobo', 2000, '24 à 48 h'),
         ('Port-Bouët', 2000, '24 à 48 h'), ('Bingerville', 2500, '48 h'), ('Grand-Bassam', 3000, '48 h'), ('Intérieur du pays', 3500, '2 à 4 jours')]
PRENOMS = ['Awa', 'Aminata', 'Fatou', 'Mariam', 'Aïcha', 'Grâce', 'Christelle', 'Prisca', 'Ruth', 'Esther', 'Nadia', 'Linda',
           'Koffi', 'Yao', 'Kouassi', 'Ibrahim', 'Moussa', 'Serge', 'Didier', 'Hervé', 'Jean-Marc', 'Arnaud', 'Junior', 'Patrick']
NOMS = ['Kouamé', 'Koné', 'Traoré', 'Ouattara', 'Bamba', 'Yao', 'N\'Guessan', 'Kouassi', 'Diabaté', 'Coulibaly', 'Touré', 'Aka', 'Gnagne', 'Brou', 'Kra']


def q(s):
    return "NULL" if s is None else "'" + str(s).replace('\\', '\\\\').replace("'", "''") + "'"


out = ['-- Données de démonstration (générées). À importer APRÈS schema.sql.', 'SET NAMES utf8mb4;', '']
out.append("INSERT INTO settings (cle, valeur) VALUES "
           "('boutique_nom','Ta Boutique'),('slogan','La mode qui te ressemble, livrée chez toi.'),"
           "('whatsapp','225XXXXXXXXXX'),('adresse','Cocody Angré, Abidjan'),"
           "('horaires','Du lundi au samedi, 9h à 20h'),('livraison_gratuite_des','50000'),('stock_alerte','3'),"
           "('annonce','Livraison offerte dès 50 000 FCFA d''achat, partout à Abidjan');")
out.append('INSERT INTO categories (id, nom, slug, description, ordre) VALUES ' + ', '.join(
    f"({i}, {q(n)}, {q(s)}, {q(d)}, {i})" for i, n, s, d in CATS) + ';')
out.append('INSERT INTO delivery_zones (nom, frais, delai, ordre) VALUES ' + ', '.join(
    f"({q(n)}, {f}, {q(d)}, {i})" for i, (n, f, d) in enumerate(ZONES)) + ';')
out.append("INSERT INTO coupons (code, type, valeur, minimum, date_fin, max_utilisations, utilisations, actif) VALUES "
           "('BIENVENUE10','pourcentage',10,10000,NULL,NULL,0,1),"
           "('NOEL2026','montant',2000,15000,'2026-12-31',100,0,1),"
           "('L3C15','pourcentage',15,0,NULL,50,0,1),"
           "('RENTREE','montant',3000,20000,'2026-09-30',NULL,0,0);")

images = []
variantes = []  # (id, product_id, taille, couleur, prix_effectif, nom)
vid = 0
prod_rows, var_rows, img_rows = [], [], []
slugs = set()
for pid, (cat, nom, desc, prix, promo, vedette, icone, couleurs, tailles, jours, stock) in enumerate(P, start=1):
    import unicodedata, re
    slug = re.sub(r'[^a-z0-9]+', '-', unicodedata.normalize('NFKD', nom).encode('ascii', 'ignore').decode().lower()).strip('-')
    while slug in slugs:
        slug += '-2'
    slugs.add(slug)
    vues = random.randint(40, 600)
    prod_rows.append(f"({pid}, {cat}, {q(nom)}, {q(slug)}, {q(desc)}, {prix}, {promo if promo else 'NULL'}, {vedette}, 1, {vues}, NOW() - INTERVAL {jours} DAY)")
    for ci, c in enumerate(couleurs):
        for t in tailles:
            vid += 1
            s = 0 if stock == 0 else max(0, stock + random.randint(-3, 4) - ci)
            if random.random() < 0.08:
                s = random.randint(0, 2)
            var_rows.append(f"({vid}, {pid}, {q(t)}, {q(c)}, {s})")
            variantes.append((vid, pid, t, c, promo or prix, nom))
    for k, c in enumerate(couleurs[:2] if len(couleurs) > 1 and pid % 2 == 1 else couleurs[:1]):
        fichier = f'demo-{slug}-{k + 1}.webp'
        images.append({'fichier': fichier, 'icone': icone, 'couleur': COUL[c], 'fond': FOND[c]})
        img_rows.append(f"({pid}, {q(fichier)}, {k})")

out.append('INSERT INTO products (id, category_id, nom, slug, description, prix, prix_promo, en_vedette, actif, vues, created_at) VALUES\n  ' + ',\n  '.join(prod_rows) + ';')
out.append('INSERT INTO product_variants (id, product_id, taille, couleur, stock) VALUES\n  ' + ',\n  '.join(var_rows) + ';')
out.append('INSERT INTO product_images (product_id, fichier, ordre) VALUES\n  ' + ',\n  '.join(img_rows) + ';')

# ---- Clients et commandes ----
clients = []
for _ in range(70):
    nom = random.choice(PRENOMS) + ' ' + random.choice(NOMS)
    tel = random.choice(['07', '05', '01']) + ' ' + ' '.join(f'{random.randint(0, 99):02d}' for _ in range(4))
    zone = random.choices(range(1, len(ZONES) + 1), weights=[16, 8, 10, 6, 5, 6, 14, 10, 5, 4, 3, 4])[0]
    clients.append((nom, tel, zone))
fideles = clients[:18]

orders, items, hist = [], [], []
oid = 0
coupons_utilises = {'BIENVENUE10': 0, 'NOEL2026': 0, 'L3C15': 0}
for jour in range(89, -1, -1):
    # Tendance à la hausse et pics le week-end
    base = 1.0 + (89 - jour) / 45
    weekday = (jour + 3) % 7
    n = max(0, int(random.gauss(base + (1.2 if weekday in (5, 6) else 0), 1.0)))
    for _ in range(n):
        oid += 1
        client = random.choice(fideles) if random.random() < 0.45 else random.choice(clients)
        nom, tel, zone_id = client
        heure = random.choices([9, 10, 11, 12, 13, 14, 15, 16, 17, 18, 19, 20, 21, 22, 23],
                               weights=[2, 3, 4, 6, 7, 5, 4, 4, 6, 8, 10, 11, 9, 6, 3])[0]
        if jour == 0:
            moment = f"NOW() - INTERVAL {random.randint(5, 420)} MINUTE"
        else:
            moment = f"TIMESTAMP(CURDATE() - INTERVAL {jour} DAY, '{heure:02d}:{random.randint(0, 59):02d}:00')"
        lignes = []
        for _ in range(random.choices([1, 2, 3], weights=[55, 33, 12])[0]):
            v = random.choice(variantes)
            # Produits ajoutés récemment : pas de ventes avant leur ajout
            jours_produit = P[v[1] - 1][9]
            if jour > jours_produit:
                v = random.choice([x for x in variantes if P[x[1] - 1][9] >= jour] or variantes)
            qte = random.choices([1, 2], weights=[85, 15])[0]
            lignes.append((v, qte))
        sous_total = sum(v[4] * qte for v, qte in lignes)
        retrait = random.random() < 0.12
        frais = 0 if retrait else ZONES[zone_id - 1][1]
        if sous_total >= 50000:
            frais = 0
        code, remise = None, 0
        r = random.random()
        if r < 0.10 and sous_total >= 10000:
            code, remise = 'BIENVENUE10', sous_total // 10
        elif r < 0.15 and jour < 20 and sous_total >= 15000:
            code, remise = 'NOEL2026', 2000
        elif r < 0.18:
            code, remise = 'L3C15', sous_total * 15 // 100
        total = sous_total - remise + frais
        if jour > 7:
            statut = random.choices(['livree', 'annulee'], weights=[92, 8])[0]
        elif jour > 2:
            statut = random.choices(['livree', 'expediee', 'confirmee', 'annulee'], weights=[55, 20, 15, 10])[0]
        else:
            statut = random.choices(['nouvelle', 'confirmee', 'expediee', 'livree', 'annulee'], weights=[45, 25, 12, 10, 8])[0]
        if code and statut != 'annulee':
            coupons_utilises[code] += 1
        zone_nom = 'Retrait en boutique' if retrait else ZONES[zone_id - 1][0]
        orders.append(f"({oid}, 'TB-{oid:05d}', {q(nom)}, {q(tel)}, {q('retrait' if retrait else 'livraison')}, "
                      f"{'NULL' if retrait else zone_id}, {q(zone_nom)}, {'NULL' if retrait else q(random.choice(['Près de la pharmacie', 'Carrefour', 'Derrière l’école', 'Rue principale', None]))}, NULL, "
                      f"{sous_total}, {remise}, {frais}, {total}, {q(code)}, {q(statut)}, {moment}, LEAST(NOW(), {moment} + INTERVAL 60 MINUTE))")
        for v, qte in lignes:
            items.append(f"({oid}, {v[1]}, {v[0]}, {q(v[5])}, {q(v[2])}, {q(v[3])}, {v[4]}, {qte}, {v[4] * qte})")
        etapes = {'nouvelle': ['nouvelle'], 'confirmee': ['nouvelle', 'confirmee'], 'expediee': ['nouvelle', 'confirmee', 'expediee'],
                  'livree': ['nouvelle', 'confirmee', 'expediee', 'livree'], 'annulee': ['nouvelle', 'annulee']}[statut]
        decalage = 0
        for k, e in enumerate(etapes):
            decalage += 0 if k == 0 else random.randint(30, 900)
            hist.append(f"({oid}, {q(e)}, LEAST(NOW(), {moment} + INTERVAL {decalage} MINUTE))")

out.append('INSERT INTO orders (id, reference, client_nom, client_tel, mode_livraison, zone_id, zone_nom, adresse, note, sous_total, remise, frais_livraison, total, coupon_code, statut, created_at, updated_at) VALUES\n  ' + ',\n  '.join(orders) + ';')
out.append('INSERT INTO order_items (order_id, product_id, variant_id, nom, taille, couleur, prix_unitaire, quantite, total) VALUES\n  ' + ',\n  '.join(items) + ';')
out.append('INSERT INTO order_status_history (order_id, statut, created_at) VALUES\n  ' + ',\n  '.join(hist) + ';')
for code, n in coupons_utilises.items():
    out.append(f"UPDATE coupons SET utilisations = {n} WHERE code = '{code}';")

open('demo.sql', 'w', encoding='utf-8').write('\n\n'.join(out) + '\n')
json.dump(images, open('images.json', 'w'))
print(len(P), 'produits,', vid, 'variantes,', oid, 'commandes,', len(images), 'images')
