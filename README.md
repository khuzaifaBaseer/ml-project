# IoT Intrusion Detection - ML Full Stack CI/CD

## Run with Docker

    docker compose up --build

- Frontend: http://localhost:8080 (nginx serves the Angular build and forwards /api/ to the backend)
- Backend health check: http://localhost:5000/health
- Stop with: docker compose down

The Docker build workflow (.github/workflows/docker-build.yml) builds both images and validates compose.yaml on every push. It does not push images to a registry or run the containers.
