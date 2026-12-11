# skillmap

Petite application web PHP pour gérer les **employés** d'une entreprise et leurs **compétences**, construite à la main selon l'architecture **Modèle, Vue, Contrôleur (MVC)**.

_Projet de TP par Laureline_

## Fonctionnalités

- Afficher la liste des employés (matricule, nom, prénom)
- Ajouter ou supprimer un employé
- Afficher la liste des compétences (code, nom)
- Ajouter ou supprimer une compétence
- Page d'erreur quand un contrôleur ou une action n'existe pas
- Interface soignée : barre de navigation, cartes, tableaux, confirmation avant suppression, affichage adapté aux téléphones

## Architecture

Toutes les requêtes passent par `index.php`. Le contrôleur et l'action à appeler sont envoyés en `POST` (`controleur` et `action`), puis le routeur les vérifie dans son registre avant de les exécuter.

```
index.php                 Point d'entrée (démarre la session)
layout.php                Gabarit HTML commun (barre de navigation), lance le routage
style.css                 Feuille de style de l'interface
SimpleHandmade.otf / .ttf Police manuscrite des titres et du logo
utils.php                 Connexion PDO et fonctions d'accès à la base
migrer.php                Gestionnaire de migrations (ligne de commande)
migrations/               Migrations SQL numérotées (001_..., 002_...)
.github/
  workflows/migrations.yml   Bot qui vérifie les migrations sur chaque pull request
  dependabot.yml             Mises à jour automatiques des actions GitHub
controleurs/
  root.php                Routeur (registre des contrôleurs et actions)
  demarrage_controleur.php   Accueil et erreur
  employes_controleur.php    show, create, delete
  competences_controleur.php show, create, delete
modeles/
  employe_modele.php      Classe Employe (table employes)
  competence_modele.php   Classe Competence (table competences)
vues/
  outils_vue.php          Fonctions d'affichage partagées (icônes, échappement, menu)
  accueil_vue.php
  employes_vue.php
  competences_vue.php
  erreur_vue.php
```

## Base de données

L'application se connecte à une base MySQL `coursphp` sur `localhost` avec l'utilisateur `root` / `root`. Ces réglages peuvent être changés sans toucher au code grâce aux variables d'environnement `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER` et `DB_PASSWORD`.

Elle utilise trois tables :

| Table         | Colonnes                       | Rôle                                   |
|---------------|--------------------------------|----------------------------------------|
| `employes`    | `matricule`, `nom`, `prenom`   | Les employés                           |
| `competences` | `codeC`, `nomC`                | Les compétences                        |
| `avoir`       | `matricule`, `codeC`           | Lien entre un employé et ses compétences |

## Migrations

Le schéma de la base est décrit par les fichiers SQL du dossier `migrations/`, appliqués dans l'ordre de leur numéro par `migrer.php`. La table `migrations_schema` garde la trace des migrations déjà passées (avec une empreinte de chaque fichier), si bien qu'une migration n'est jamais appliquée deux fois.

```bash
php migrer.php statut                         # migrations appliquées / en attente
php migrer.php migrer                         # appliquer celles en attente (crée la base si besoin)
php migrer.php verifier                       # échoue si la base n'est pas à jour
php migrer.php creer ajout_niveau_competence  # nouveau fichier migrations/002_ajout_niveau_competence.sql
```

Règles à suivre :

- **une migration fusionnée ne se modifie plus** : pour corriger ou annuler un changement, on ajoute une nouvelle migration ;
- chaque instruction SQL se termine par un `;` en fin de ligne ;
- MySQL valide immédiatement les `CREATE` / `ALTER` / `DROP` : si une migration échoue au milieu, vérifier la base avant de relancer.

La première migration crée les tables avec `CREATE TABLE IF NOT EXISTS` : elle peut être appliquée sans risque sur une base déjà créée à la main.

### Bot migrations

Le workflow GitHub Actions `.github/workflows/migrations.yml` se lance sur chaque pull request qui touche aux migrations, à `migrer.php` ou à `utils.php`. Avec un serveur MySQL 8.4 jetable, il :

1. vérifie la syntaxe de tous les fichiers PHP ;
2. refuse la modification, le renommage ou la suppression d'une migration déjà présente sur la branche cible, ainsi qu'une nouvelle migration dont le numéro n'est pas supérieur à la dernière de la branche cible ;
3. applique toutes les migrations sur une base vierge, puis une seconde fois pour s'assurer que rien n'est rejoué ;
4. simule la mise à jour d'une base existante (migrations de la branche cible, puis celles de la pull request) ;
5. publie un commentaire sur la pull request avec le résultat de chaque étape et le schéma obtenu, mis à jour à chaque nouveau commit.

Dependabot (`.github/dependabot.yml`) propose chaque semaine la mise à jour des actions utilisées par ce workflow.

## Lancer le projet

1. Démarrer MySQL et appliquer les migrations : `php migrer.php migrer`.
2. Si besoin, définir les variables `DB_*` (voir plus haut) pour d'autres identifiants.
3. Démarrer un serveur PHP à la racine du projet :

   ```bash
   php -S localhost:8000
   ```

4. Ouvrir http://localhost:8000 dans un navigateur.
