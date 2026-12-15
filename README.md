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
  workflows/migrations.yml   Bot qui vérifie les migrations (schéma et version de MySQL)
  bot-migrations/            Outils et données de test du bot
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

### Versions testées

<!-- readme-sync:start -->

| Tool | Version |
| --- | --- |
| PHP | `8.3` |
| MySQL (version actuelle) | `8.4` |
| MySQL (version cible) | `9.7` |

<!-- readme-sync:end -->

### Maintenance Skillmap

Le workflow GitHub Actions `.github/workflows/migrations.yml` se lance sur les pull requests qui touchent aux migrations, à leur outillage ou aux workflows GitHub Actions, ainsi que lors d’un changement de ces fichiers sur `main`, tous les jours et à la demande. Le lundi, il lance aussi les vérifications complètes sur des serveurs MySQL jetables. Les autres passages planifiés sont réservés aux correctifs de sécurité des actions GitHub.

**Contrôles**

1. syntaxe de tous les fichiers PHP ;
2. refus de la modification, du renommage ou de la suppression d'une migration déjà présente sur la branche cible, ainsi que d'une nouvelle migration dont le numéro n'est pas supérieur à la dernière de la branche cible.

**Migrations de schéma**, sur les deux versions de MySQL du tableau ci-dessus :

3. application de toutes les migrations sur une base vierge, puis une seconde fois pour s'assurer que rien n'est rejoué ;
4. mise à jour d'une base existante (migrations de la branche cible, puis celles de la pull request).

**Migration de version de MySQL** :

5. création d'une base sur la version actuelle de MySQL avec les migrations et un jeu de données de test (`.github/bot-migrations/donnees-test.sql`, avec accents et emoji) ;
6. analyse de compatibilité par MySQL Shell (`util.checkForServerUpgrade()`) : la montée est refusée s'il signale une erreur ;
7. arrêt complet du serveur actuel puis redémarrage des mêmes fichiers de données sur la version cible (montée de version en place) ;
8. vérification que les migrations sont intactes, que les données sont identiques à l'octet près et que l'application lit et écrit toujours dans la base.

Le workflow publie le résultat de chaque étape et le schéma obtenu dans le résumé de l’exécution. Il actualise aussi le commentaire des pull requests internes ouvertes par des contributeurs à chaque nouveau commit.

Les versions de MySQL se changent en haut du workflow (`MYSQL_ACTUELLE`, `MYSQL_CIBLE`) et dans la matrice du job `schema`.

**Monter son propre serveur MySQL de version** : faire une sauvegarde (`mysqldump`), lancer l'analyse de compatibilité sur son serveur avec `mysqlsh root@localhost:3306 -- util check-for-server-upgrade`, corriger ce qu'elle signale (notamment les comptes encore en `mysql_native_password`, qui n'existe plus en MySQL 9), puis installer la nouvelle version et lancer `php migrer.php verifier`.

Le même workflow recherche chaque lundi les nouvelles versions majeures des actions GitHub. Il peut ouvrir une PR après les vérifications MySQL.

À chaque exécution, zizmor compare les références des actions utilisées dans les workflows aux avis de sécurité publics de GitHub. Le résumé indique les avis détectés, leur gravité et les lignes concernées. L’audit signale les vulnérabilités sans bloquer la PR. Une erreur d’analyse fait échouer le job.

Quand un avis indique un tag correctif applicable, le workflow prépare un patch qui épingle l’action au commit de ce tag. Il relance l’audit sur le patch et ouvre une PR si les références corrigées passent la vérification. La PR passe ensuite les contrôles habituels. Le résumé continue d’afficher les avis qui nécessitent une intervention manuelle. Le workflow donne la priorité aux correctifs de sécurité et garde une seule PR automatique de sécurité ouverte à la fois.

La publication est automatique sur `main` lors des passages planifiés et, pour les correctifs de sécurité, après un changement suivi par le workflow. Un lancement manuel sur `main` publie seulement si l’option `publier` est cochée. Pour ouvrir les PR, créer le secret Actions `SKILLMAP_WORKFLOWS_TOKEN` avec un jeton GitHub limité à Skillmap et les permissions d’écriture **Contents**, **Pull requests** et **Workflows**. Le patch reste disponible en artefact si la publication échoue. Une fois la publication vérifiée, les mises à jour de sécurité de Dependabot peuvent être désactivées dans les paramètres du dépôt.

## Lancer le projet

1. Démarrer MySQL et appliquer les migrations : `php migrer.php migrer`.
2. Si besoin, définir les variables `DB_*` (voir plus haut) pour d'autres identifiants.
3. Démarrer un serveur PHP à la racine du projet :

   ```bash
   php -S localhost:8000
   ```

4. Ouvrir http://localhost:8000 dans un navigateur.
