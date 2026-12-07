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

**Billet et e-mails (côté étudiant, sans compte)**
- Après l'inscription : billet numéroté (`/mon-billet/{token}`, lien secret de 32 caractères)
- E-mail de confirmation avec le fichier agenda `.ics` en pièce jointe, e-mail d'annulation
- Le participant peut annuler lui-même son inscription depuis son billet
- « Retrouver mon billet » : les liens sont renvoyés par e-mail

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

# 3. Créer la base
php bin/console doctrine:database:create

# 4. Choisir UNE des deux options :
#  A) Données de démonstration (événements, inscrits, compte admin) :
#     phpMyAdmin > base "eventplanner" > Importer > database/eventplanner.sql
#  B) Base vide : créer les tables puis le compte organisateur
php bin/console doctrine:migrations:migrate
php bin/console app:creer-admin

# 5. Lancer le serveur
symfony serve
```

**E-mails (optionnel)** : par défaut `MAILER_DSN=null://null` (aucun envoi). Pour envoyer de vrais
e-mails, créer un fichier `.env.local` (jamais commité) avec par exemple
`MAILER_DSN=smtp://adresse%40gmail.com:MOT_DE_PASSE_APPLICATION@smtp.gmail.com:587`.

Ouvrir ensuite http://127.0.0.1:8000

> Recommandé : `date.timezone = Africa/Tunis` dans `php.ini` (le filtre « à venir » compare avec l'heure du serveur).

---

## Organisation : espace étudiant / administration

| Espace étudiant (public) | Administration (`/admin/...`) |
|---|---|
| `/` : accueil (chiffres, catégories, prochains événements) | `/admin` : tableau de bord statistique |
| `/evenements` : catalogue, filtre, recherche | `/admin/categories` : gestion des catégories |
| `/evenements/{id}` : fiche + inscription | `/admin/evenements` : gestion (CRUD) |
| `/mon-billet/{token}` : billet, annulation | `/admin/evenements/{id}` : liste des inscrits, annulation, export CSV |
| `/retrouver-mon-billet` | `/admin/profil` : changer son mot de passe |

L'espace étudiant est public : un étudiant s'inscrit avec son nom et son e-mail, sans compte.
L'administration est protégée par le composant **Security** : toutes ses pages sont sous `/admin`,
et la règle `access_control: - { path: ^/admin, roles: ROLE_ADMIN }` les réserve aux organisateurs.

Les organisateurs sont des utilisateurs Doctrine (entité `User`, table `user`) : e-mail unique,
rôles, mot de passe **haché** (bcrypt). Connexion par formulaire (`form_login` + jeton CSRF),
case « Se souvenir de moi » (7 jours), déconnexion. Il n'y a pas d'inscription publique pour les
administrateurs : un compte se crée (ou son mot de passe se réinitialise) avec
`php bin/console app:creer-admin`.

**Compte organisateur de démonstration** — page `/login` :

| E-mail | Mot de passe |
|---|---|
| `admin@isaas.tn` | `Isaas@2026` |

## Architecture

```
src/
├── Command/      CreerAdminCommand (app:creer-admin)
├── Controller/   HomeController, EvenementController, CategorieController, InscriptionController,
│                 BilletController, SecurityController, ProfilController
├── Entity/       Categorie, Evenement, Inscription, User
├── Form/         CategorieType, EvenementType, InscriptionType, ChangementMotDePasseType
├── Repository/   un repository par entité (généré par make:entity / make:user)
└── Service/      EvenementService, InscriptionService, StatistiqueService,
                  NotificationService (e-mails), CalendrierService (fichier .ics)
templates/
├── base.html.twig            squelette maître (asset(), blocs, messages flash) - back-office
├── layouts/public.html.twig  mise en page du front-office (hérite de base.html.twig)
├── partials/                 _navbar, _sidebar, _footer, _navbar_public, _flash (inclus avec include)
├── home/ evenement/ categorie/ inscription/ billet/ admin/ security/ emails/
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
| `StatistiqueService` | `getChiffresCles()`, `getStatistiquesParCategorie()`, `getCategoriesAvecNombreAVenir()` |
| `NotificationService` | `envoyerConfirmation()`, `envoyerAnnulation()`, `envoyerMesBillets()` |
| `CalendrierService` | `genererIcs()` |
---

## Choix de conception

**Les règles métier sont vérifiées côté serveur, pas seulement dans Twig.**
Cacher le formulaire quand l'événement est complet ne protège de rien : une
requête forgée passerait. `InscriptionService::enregistrerInscription()`
revérifie trois conditions et lève une `LogicException` si l'une échoue —
événement déjà commencé, capacité atteinte, e-mail déjà inscrit.

**Les contrôleurs ne contiennent pas de logique métier.** Ils lisent la requête,
appellent un service, rendent un template. Les calculs de places, les règles
d'inscription, les e-mails et les statistiques vivent dans cinq services injectés
par autowiring, ce qui évite de réécrire le même calcul à deux endroits.

**Annuler ne supprime rien.** Le statut passe à `ANNULE` : l'historique est
conservé, et comme seules les inscriptions `CONFIRME` sont comptées, la place
redevient libre.

**Un billet sans compte.** Chaque inscription reçoit un jeton de 32 caractères
(`bin2hex(random_bytes(16))`) généré dans le constructeur de l'entité. La route
ne l'accepte qu'au format `[a-f0-9]{32}`.

**Les e-mails sont normalisés** avec `mb_strtolower(trim(...))` avant comparaison
et enregistrement, pour que `Ali@Gmail.com ` et `ali@gmail.com` soient la même
personne.

**Toute action qui modifie des données passe en POST avec un jeton CSRF** —
suppression, annulation. Jamais un simple lien. Les valeurs des requêtes passent
par `setParameter()`, jamais par concaténation.

---

## Limites connues

- Pas de pagination sur le catalogue ni sur la liste des inscrits : suffisant pour
  le volume d'un établissement, à revoir au-delà.
- Les statistiques du tableau de bord sont recalculées à chaque affichage, sans cache.
- Les affiches sont stockées sur le disque local, pas sur un service de stockage externe.
- Les e-mails partent de façon synchrone pendant la requête, sans file d'attente.
- Le compte de démonstration ci-dessus n'existe que pour l'évaluation locale ;
  il doit être supprimé avant tout déploiement.