# Offres flash — module Produits

## Installation

Sur une base existante, importer uniquement product_promotions.sql dans la base SkyDrop avec phpMyAdmin. Pour une installation neuve, php database/install.php crée aussi la table des promotions. Aucune remise de démonstration ne fait partie de la migration.

## Vérification

1. Depuis un compte commerçant avec boutique approuvée, ouvrir My products puis Offres flash. Choisir un produit actif en stock. Indiquer une date de début passée, une fin dans deux heures et une remise de 15 %. Tester aussi une période qui chevauche cette offre. Elle doit être refusée.
2. Programmer une seconde offre de 30 % sur un autre produit, pour 36 heures. Sur l’accueil, vérifier que la bannière présente le produit à 30 % et le compte à rebours de deux heures.
3. Ouvrir Voir les offres. La première offre doit apparaître avant la seconde. Seule la première figure dans Dernière chance. Les coupons conservent leur page séparée.
4. Ajouter un produit en promotion au panier d’un client. Comparer les prix de la fiche et du panier. Modifier la remise avant de confirmer. Le serveur doit demander une nouvelle confirmation si le sous-total change.
5. Comparer Top ventes aux quantités des commandes sur 30 jours. Une commande annulée ne doit pas compter. Le classement affiche au maximum trois produits actifs de boutiques approuvées.
6. Supprimer les offres de test. Après actualisation, la bannière disparaît et les prix du catalogue reviennent automatiquement. Les commandes passées gardent leur prix unitaire.
