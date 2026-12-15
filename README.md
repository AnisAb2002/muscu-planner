# Muscu Planner : chaîne CI/CD complète

Application PHP (planificateur de séances de musculation) livrée via une chaîne CI/CD : 
GitHub Actions → image Docker → GitHub Container Registry → Docker Swarm.

## Architecture

```
git tag vX.Y.Z → [test] → [build + push ghcr.io] → [deploy SSH] → VM (Docker Swarm, 2 réplicas)
```

## Contenu du dépôt

| Fichier | Rôle |
|---|---|
| `src/` | Application PHP (`index.php`, `functions.php`, `health.php`) |
| `tests/test.php` | Tests unitaires simples (code de sortie 0/1) |
| `Dockerfile` | Image `php:8.5.13-apache` + healthcheck + version injectée |
| `compose.yml` | Description du déploiement Swarm (réplicas, rolling update, rollback, secret) |
| `.github/workflows/ci.yml` | CI : tests à chaque push / pull request |
| `.github/workflows/release.yml` | CD : sur tag `v*` : test, build, publication, déploiement |
| `.github/workflows/rollback.yml` | Rollback manuel |

## Exigences du projet

| # | Exigence | Implémentation |
|---|---|---|
| 1 | Déclenchement par événements Git | `push`/`pull_request` (CI), tag `v*` (release) |
| 2 | Tests et validation | `php -l` + `tests/test.php` |
| 3 | Image Docker versionnée | tag de l'image = tag Git |
| 4 | Publication dans un registry | `ghcr.io/À_REMPLACER_USER/gym-planner` |
| 5 | Déploiement automatique | SSH + `docker stack deploy` sur une VM |
| 6 | Secrets sécurisés | GitHub Environment `production` + Docker Secret versionné |
| 7 | Retour arrière | `failure_action: rollback` + workflow `rollback.yml` |

## Publier une version

```bash
git tag vX.X.X
git push origin vX.X.X
```
Puis approuver le déploiement dans l'onglet Actions.

## Secrets et variables requis (Environment `production`)

| Nom | Type | Contenu |
|---|---|---|
| `SSH_PRIVATE_KEY` | secret | Clé privée de déploiement |
| `SSH_KNOWN_HOSTS` | secret | Résultat de `ssh-keyscan -H <IP>` |
| `ENV_FILE_CONTENT` | secret | Contenu du fichier `.env` de production |
| `MASTER_HOST` | variable | IP de la VM |

## Lancer en local

```bash
docker build -t muscu-planner:dev .
docker run --rm -p 8080:80 muscu-planner:dev
```
Puis http://localhost:8080

## Rollback

- Automatique : en cas d'échec pendant 30 s après une mise à jour (healthcheck), Swarm revient à la version précédente.
- Manuel : workflow *Rollback*, ou relance du workflow Release d'un ancien tag.