# FruitShop – Application E-commerce Fruits & Légumes

Bienvenue sur **FruitShop**, une application e-commerce complète pour la vente de fruits et légumes frais.  
Ce projet propose une expérience utilisateur moderne côté client et un back-office puissant pour l’administration.

---

## Fonctionnalités principales

### Côté client

- **Navigation fluide** : Accueil, Produits, Blog, Contact, À propos.
- **Catalogue produits** : Filtres par catégorie, recherche, gestion du stock.
- **Panier** : Ajout, modification, suppression de produits.
- **Favoris** : Ajout/retrait de produits favoris.
- **Commandes** : Passage de commande avec adresse de livraison (livraison uniquement en Côte d’Ivoire).
- **Paiement** : Récapitulatif clair, montant total incluant la livraison.
- **Historique** : Visualisation de toutes les commandes passées, détail de chaque commande, statut en temps réel.
- **Annulation** : Le client peut annuler une commande tant qu’elle n’est pas livrée ou déjà annulée.
- **Commentaires** : Laisser des avis sur les produits.
- **Notifications** : Affichage dynamique des notifications importantes.

### Côté administrateur

- **Dashboard** : Statistiques, dernières commandes, actions récentes.
- **Gestion produits** : Ajout, modification, suppression, gestion des stocks.
- **Gestion catégories** : Création, édition, suppression.
- **Gestion commandes** : Visualisation, modification du statut (En attente, En cours, Livré, Annulé).  
  Les commandes livrées ou annulées disparaissent automatiquement des commandes en cours.
- **Gestion utilisateurs** : Liste, suppression.
- **Gestion promotions** : Ajout, suppression, affichage sur la page d’accueil.
- **Gestion avis & messages** : Modération des commentaires et des messages clients.
- **Logs d’administration** : Historique des actions admin.
- **Paramètres boutique** : Modification des infos générales (nom, email, téléphone…).

---

## Spécificités techniques

- **PHP** (procédural et POO), **MySQL** (mysqli)
- **TailwindCSS** pour le design
- **Sessions** pour la gestion des utilisateurs/admins
- **Sécurité** : Vérification des droits d’accès, protection des actions sensibles
- **Montant total des commandes** :  
  Le prix de la livraison (par défaut 1500 FCFA) est inclus partout où le montant d’une commande est affiché (panier, checkout, espace client, admin…).

---

## Installation

1. **Cloner le projet**  
   `git clone https://github.com/votre-utilisateur/fruitshop.git`

2. **Configurer la base de données**  
   - Importez le fichier `database.sql` dans votre serveur MySQL.
   - Modifiez les accès à la base dans `includes/database.php`.

3. **Configurer les images produits**  
   - Placez vos images dans `public/assets/images/`.

4. **Lancer le serveur local**  
   - Placez le dossier dans `htdocs` (XAMPP) ou `www` (WAMP).
   - Accédez à `http://localhost/e-commerce/public/index.php`.

---

## Utilisation

- **Espace client** :  
  - Inscription, connexion, gestion du panier, commandes, favoris, avis.
  - Adresse de livraison obligatoire à chaque commande (pays fixé à "Côte d’Ivoire").
  - Suivi du statut des commandes en temps réel.

- **Espace admin** :  
  - Connexion via `/admin/login_admin.php`.
  - Gestion complète de la boutique et des commandes.
  - Modification du statut d’une commande : le client voit la mise à jour instantanément.
  - Les commandes livrées ou annulées ne s’affichent plus dans les commandes en cours.

---

## Personnalisation

- **Prix de la livraison** :  
  Modifiez la variable `$delivery_price` dans les fichiers concernés (`checkout.php`, `order_details.php`, `manage_orders.php`, `dashboard.php`, etc.).

- **Statuts de commande** :  
  Les statuts doivent être : `En attente`, `En cours`, `Livré`, `Annulé`.

- **Pays de livraison** :  
  Par défaut, seul "Côte d’Ivoire" est proposé.

---

## Sécurité

- Les pages admin sont protégées par session.
- Les actions sensibles (modification, suppression, annulation) nécessitent confirmation et vérification des droits.

---

## Structure des dossiers

```
e-commerce/
│
├── admin/           # Back-office (gestion)
├── includes/        # Connexion BDD, paramètres, fonctions utilitaires
├── public/          # Front-office (site client)
│   ├── assets/      # Images, CSS, JS
│   └── ...
├── src/classes/     # Classes PHP (ex: Product)
└── ...
```

---

## Support

Pour toute question ou bug, ouvrez une issue sur le dépôt GitHub ou contactez l’administrateur du projet.

---

**FruitShop** – Vendez vos fruits et légumes