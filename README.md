# CliniFlow

[![CI](https://github.com/ngbesso/cliniflow/actions/workflows/ci.yml/badge.svg)](https://github.com/ngbesso/cliniflow/actions/workflows/ci.yml)

Plateforme de triage et de suivi des patients à l'urgence : priorisation automatique (P1 à P5), file d'attente des médecins, import des résultats de laboratoire depuis un DME simulé et journal d'audit.

> Projet d'apprentissage. Toutes les données sont fictives et les règles de triage n'ont aucune valeur clinique.

## Stack

| Couche | Technologies |
|---|---|
| Back-end | PHP 8.5, Laravel 13, Clean Architecture par feature |
| Front-end | React 19, TypeScript, Vite, TanStack Query, Tailwind CSS |
| Données | MySQL 8.4, Redis (Elasticsearch en phase 2) |
| Qualité | Pest, Vitest, Playwright, Postman/Newman, Larastan, Deptrac, Pint, ESLint |
| Livraison | Docker Compose, GitHub Actions, AWS (phase finale) |

## Structure du dépôt

```
cliniflow/
├── backend/     API Laravel
├── frontend/    Application React
├── docs/        Documentation (backlog, décisions, schémas)
└── .github/     Modèles de PR et workflows CI
```

## Démarrage

Les instructions arrivent avec la tâche CLF-34 (Docker Compose).

## Documentation de l'API

Tout est dans [`docs/api/`](docs/api/) :

| Fichier | Contenu |
|---|---|
| [`openapi.yaml`](docs/api/openapi.yaml) | Spécification OpenAPI 3.1 : routes, corps des requêtes, réponses, erreurs, droits par rôle |
| [`cliniflow.postman_collection.json`](docs/api/cliniflow.postman_collection.json) | Collection Postman : une requête par cas, avec ses tests |
| [`local.postman_environment.json`](docs/api/local.postman_environment.json) | Environnement Postman local (URL, comptes de démonstration) |

**Lire la spécification** : l'ouvrir dans [Swagger Editor](https://editor.swagger.io) ou avec l'extension OpenAPI de votre éditeur.

**Utiliser la collection dans Postman** : importer la collection et l'environnement, choisir l'environnement « CliniFlow — local », puis lancer la collection entière avec le Runner. Les requêtes s'enchaînent : chacune prépare la suivante.

L'authentification est gérée automatiquement : la collection appelle `/sanctum/csrf-cookie`, envoie l'en-tête `Origin` attendu par Sanctum et recopie le jeton `XSRF-TOKEN` dans l'en-tête `X-XSRF-TOKEN`.

**En ligne de commande** (Node requis sur la machine) :

```bash
make up
docker compose exec app php artisan migrate:fresh --seed   # comptes de démonstration
make api-lint   # valider la spécification
make api-test   # lancer la collection avec Newman
```

À chaque changement d'API, mettre à jour la spécification et la collection dans la même PR.

## DME simulé

Les résultats de laboratoire viennent d'un DME (dossier médical électronique) externe. En local, le service `emr` de Docker Compose en joue le rôle : un petit serveur Node, sans dépendance, qui répond comme une API FHIR R4 avec des résultats fictifs ([`docker/emr/`](docker/emr/)).

| Requête | Effet |
|---|---|
| `GET http://localhost:8090/fhir/Observation` | Tous les résultats, en `Bundle` FHIR, par pages de 4 (lien `next`) |
| `?_lastUpdated=gt2026-12-13T16:00:00Z` | Seulement ceux modifiés après cette date |
| `?_count=10` | Taille de page (100 au plus) |

Les résultats sont dans [`docker/emr/observations.json`](docker/emr/observations.json). Ils contiennent un NAM inconnu (`lab-0010`) et un résultat préliminaire (`lab-0011`) pour tester ces cas.

Pour vérifier ce que l'application lit, sans rien enregistrer :

```bash
docker compose exec app php artisan emr:read
docker compose exec app php artisan emr:read --since=2026-12-13T16:00:00Z
```

Pour importer les résultats dans les dossiers (rattachés par NAM, sans jamais de doublon : la commande peut être relancée sans danger) :

```bash
docker compose exec app php artisan lab:import
```

Un résultat dont le NAM ne correspond à aucun dossier est mis de côté, sans bloquer les autres : les médecins le voient dans « Résultats de laboratoire », liste « à rapprocher ». Il rejoint son dossier au premier import qui suit l'inscription du patient.

## Contribuer

Le flux de travail (branches, commits, pull requests) est décrit dans [CONTRIBUTING.md](CONTRIBUTING.md).

## Gestion de projet

Backlog et sprints suivis dans Jira, projet `CLF`. Chaque branche, commit et pull request référence une clé de ticket.
