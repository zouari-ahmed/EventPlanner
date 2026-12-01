# EventPlanner — Gestion des Événements & Inscriptions (ISAAS)

Application web Symfony 7.4 permettant de publier, consulter, filtrer et gérer les événements
universitaires de l'ISAAS (conférences, ateliers, compétitions, formations) ainsi que les
inscriptions des participants en temps réel.

Projet Symfony — Licence 3 Informatique de Gestion (BI & E-Business) — Année 2026-2027.

---

## Fonctionnalités

**A. Événements**
- Catalogue des événements à venir en cartes (date de début ≥ maintenant)
- Filtre par catégorie et recherche par mot-clé (titre, lieu, description)
- Fiche détaillée avec jauge de remplissage
- CRUD complet (ajout, modification, suppression) avec validation des formulaires
- Upload sécurisé des affiches dans `public/uploads/events/`

**B. Inscriptions**
- Formulaire d'inscription (nom, e-mail)
- Contrôle de la jauge : blocage automatique quand la capacité est atteinte
- Unicité de l'e-mail par événement (insensible à la casse)
- Inscriptions fermées quand l'événement a commencé
- Liste des inscrits, annulation (statut `ANNULE`, la place est libérée)
- Export CSV de la liste des participants

**C. Catégories**
- CRUD complet ; suppression bloquée si la catégorie contient des événements

**Tableau de bord**
- Chiffres clés, taux d'occupation moyen par catégorie (graphique Chart.js), prochains événements

---

## Technologies

- PHP 8.2, Symfony 7.4 (LTS)
- Doctrine ORM + Doctrine Migrations, MySQL / MariaDB (XAMPP)
- Twig, thème Bootstrap SB Admin 2, Font Awesome, Chart.js

---

## Installation

```bash
# 1. Installer les dépendances
composer install

# 2. Configurer la base de données dans .env (XAMPP : utilisateur root sans mot de passe)
# DATABASE_URL="mysql://root:@127.0.0.1:3306/eventplanner?serverVersion=10.4.32-MariaDB&charset=utf8mb4"

# 3. Créer la base et les tables
php bin/console doctrine:database:create
php bin/console doctrine:migrations:migrate

#    ou bien importer les données de démonstration :
#    phpMyAdmin > base "eventplanner" > Importer > database/eventplanner.sql

# 4. Lancer le serveur
symfony serve        # ou : php -S 127.0.0.1:8000 -t public
```

Ouvrir ensuite http://127.0.0.1:8000

> Recommandé : `date.timezone = Africa/Tunis` dans `php.ini` (le filtre « à venir » compare avec l'heure du serveur).

---

## Organisation : espace étudiant / administration

| Espace étudiant (public) | Administration (`/admin/...`) |
|---|---|
| `/evenements` : catalogue, filtre, recherche | `/admin` : tableau de bord statistique |
| `/evenements/{id}` : fiche + inscription | `/admin/evenements` : gestion (CRUD) |
| | `/admin/evenements/{id}` : liste des inscrits, annulation, export CSV |
| | `/admin/categories` : gestion des catégories |

L'espace étudiant est public. L'administration est protégée par le composant **Security** :
toutes ses pages sont regroupées sous `/admin`, et une seule règle les réserve à l'administrateur :
`access_control: - { path: ^/admin, roles: ROLE_ADMIN }` (`config/packages/security.yaml`).

**Compte administrateur de démonstration** — page `/login` :

| Identifiant | Mot de passe |
|---|---|
| `admin` | `Isaas@2026` |

Le mot de passe est stocké haché (bcrypt). Pour le changer : `php bin/console security:hash-password`,
puis remplacer la valeur `password` dans `security.yaml`.

## Architecture

```
src/
├── Controller/   HomeController, CategorieController, EvenementController, InscriptionController, SecurityController
├── Entity/       Categorie, Evenement, Inscription
├── Form/         CategorieType, EvenementType, InscriptionType
├── Repository/   un repository par entité (généré par make:entity)
└── Service/      EvenementService, InscriptionService, StatistiqueService
templates/
├── base.html.twig            squelette maître (asset(), blocs, messages flash)
├── partials/                 _navbar, _sidebar, _footer (inclus avec include)
├── home/ categorie/ evenement/ inscription/
migrations/                   migrations Doctrine
database/eventplanner.sql     export SQL avec données de démonstration
```

**Modèle de données**

```
Categorie (1) <── ManyToOne ── (*) Evenement (1) <── ManyToOne ── (*) Inscription
```

**Services métiers** (injectés par autowiring)

| Service | Méthodes |
|---|---|
| `EvenementService` | `getEvenementsAVenir()`, `getEvenementsParCategorie()`, `getNombreInscriptions()`, `estComplet()`, `getPlacesRestantes()`, `getTauxOccupation()`, `rechercherEvenements()` |
| `InscriptionService` | `peutSinscrire()`, `isEmailDejaInscrit()`, `enregistrerInscription()`, `annulerInscription()`, `estCommence()` |
| `StatistiqueService` | `getChiffresCles()`, `getStatistiquesParCategorie()` |
