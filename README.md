# IoT Intrusion Detection - ML Full Stack CI/CD

## Run with Docker

    docker compose up --build

- Frontend: http://localhost:8080 (nginx serves the Angular build and forwards /api/ to the PHP API)
- PHP REST API: http://localhost:8000/health and POST http://localhost:8000/predict
- The Flask model service (backend/) is internal; only the PHP API calls it

Architecture: Angular (nginx) -> PHP REST API gateway (php-api/) -> Python Flask model service (backend/).
Optional settings: copy .env.example to .env.
- Stop with: docker compose down

## CI (GitHub Actions)

- backend-ci.yml: PHP lint + unit tests + image; Python pytest + image (separate jobs)
- frontend-ci.yml: Angular build + image
- integration-e2e.yml: model quality gate (leakage + per-class recall >= 0.60), then the full compose stack end-to-end
- pages.yml: deploys the Angular build to GitHub Pages only after the gate passes

Each workflow fails and reports independently. Images are built, not pushed to a registry.

## Deploy on AWS EC2 and Ansible

See docs/DEPLOY_EC2.md (deploy/ec2-setup.sh, ansible/inventory.ini, ansible/install_monitoring.yml).
