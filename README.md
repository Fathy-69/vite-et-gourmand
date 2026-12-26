# Vite & Gourmand

## Installation locale
Prérequis : Docker Desktop (WSL2) et Git.

1. Cloner le dépôt
2. `cp .env.example .env` puis choisir les mots de passe
3. `docker compose up -d --build`
4. `docker compose exec web composer install`

- Site : http://localhost:8000
- phpMyAdmin : http://localhost:8080
- Mailpit : http://localhost:8025
