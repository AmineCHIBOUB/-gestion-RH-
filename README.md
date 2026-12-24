# Gestion RH

Application web de gestion des ressources humaines : dossiers des employés, congés, pointage, bulletins de paie et rapports, avec un espace dédié à chaque profil (administrateur, RH, employé).

## Voir le site

**[gestion-rh-demo.onrender.com](https://gestion-rh-demo.onrender.com)**

Sur la page de connexion, cliquer sur un des trois profils : administrateur, RH ou employé. Les données sont fictives. Après une période sans visite, le premier chargement prend environ une minute.

## Fonctionnalités

**Espace employé**
- Demandes de congé, avec calcul des jours travaillés (week-ends et jours fériés exclus) et solde
- Feuilles de temps par semaine, envoyées aux RH pour validation
- Bulletins de paie en PDF, documents personnels et partagés, annonces, notifications

**Espace RH**
- Dossiers des employés et leurs documents
- Validation des congés et des feuilles de temps, calendrier des absences
- Pointage de la journée, registre des présences, import CSV
- Paie du mois : éléments variables, calcul, vérification, validation, export
- Recrutement : offres, candidatures suivies par étape, CV et entretiens
- Rapports (effectifs, congés, présences, absences, paie), exportables en CSV

**Espace administrateur**
- Comptes et rôles, départements et postes
- Paramètres de l'entreprise et taux de paie, import et export des données
- Rapports d'usage et de coûts, journal des actions et journal système

**Sécurité**
- Jetons Laravel Sanctum, limités dans le temps et révoqués à la désactivation d'un compte
- Droits vérifiés par l'API à chaque requête : un employé n'accède qu'à ses propres données
- Fichiers stockés hors du dossier public ; mots de passe provisoires aléatoires, affichés une seule fois

La paie est un **calcul simplifié** (un taux de cotisations, un taux d'impôt). Elle ne remplace pas un logiciel de paie déclaré.

## Stack technique

| Partie | Technologies |
|---|---|
| API | PHP 8.1+, Laravel 10, Sanctum, DomPDF |
| Interface | Angular 20, TypeScript, Angular Material, Chart.js |
| Base de données | MySQL ou MariaDB (SQLite pour les tests et la démonstration) |
| Tests | PHPUnit |

## Structure

```
backend/    API Laravel
frontend/   Application Angular
deploiement/ Fichiers utilisés par l'image Docker
```

## Installation

### Prérequis

PHP 8.1+, Composer, Node.js 20+, MySQL ou MariaDB.

### Backend

```bash
cd backend
composer install
cp .env.example .env
php artisan key:generate
```

Dans `.env`, configurer la base de données MySQL (`DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`), puis :

```bash
php artisan migrate --seed
php artisan serve
```

L'API est disponible sur `http://localhost:8000/api`.

### Frontend

```bash
cd frontend
npm install
npm start
```

L'application est disponible sur `http://localhost:4200`.

## Comptes de démonstration

`php artisan migrate --seed` crée une petite entreprise fictive. Mot de passe commun : `password123`.

| Rôle | E-mail |
|---|---|
| Administrateur | admin@admin.com |
| RH | rh@rh.com |
| Employé | employe@employe.com |

Ces comptes sont publics : pour une vraie utilisation, installer sans `--seed` ou changer tous les mots de passe.

## Tests

```bash
cd backend
php artisan test
```

## Démonstration en ligne

`Dockerfile` construit une seule image qui contient l'API et l'interface. `render.yaml` la décrit pour [Render](https://render.com) (offre gratuite) : *New > Blueprint*, puis choisir ce dépôt.

Avec `APP_DEMO=true`, la base est recréée à chaque démarrage puis toutes les six heures, les comptes de démonstration s'affichent sur la page de connexion, et le changement des mots de passe comme l'envoi de documents sont bloqués.

## Auteur

Amine CHIBOUB · [LinkedIn](https://www.linkedin.com/in/mohamed-amine-chiboub/) · [GitHub](https://github.com/AmineCHIBOUB)
