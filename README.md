# IoT Intrusion Detection with a Leakage-Aware, Class-Aware CI/CD Quality Gate

**Student:** Khuzaifa Baseer · 232061 · BSSE-VII-A · Air University · DevOps Lab capstone

**Base paper:** Ogunseyi, T.B.; Thiyagarajan, G. *An Explainable LSTM-Based Intrusion Detection System Optimized by Firefly Algorithm for IoT Networks.* Sensors 2025, 25(7), 2288. https://doi.org/10.3390/s25072288

**Dataset:** IoTID20 (IEEE DataPort, https://doi.org/10.21227/q70p-q449). See [data/README.md](data/README.md).

**Novelty:** a CI/CD quality gate that blocks a model release when the model uses identifier features (ports, IPs, Flow_ID, Timestamp), or when any attack class has recall below 0.60. Accuracy alone hides both problems.

---

## Key results (single 80/20 split, random_state = 42)

| Experiment | Accuracy | Note |
|---|---|---|
| Base paper LSTM (reported) | 89.54% | 15 features |
| Our LSTM, PyTorch and Keras | 79.60% | same features and hyperparameters, same result in both frameworks |
| Gradient boosting, 85 features, no Src_Port | 88.89% | F1 88.84% |
| Random Forest **with** Src_Port | 97.80% | leakage: drops to 88.35% without it |
| Deployed model, unweighted (15 features) | 83.92% | MITM recall **19.33%** → gate **FAILS** (CI red) |
| Deployed model, class-weighted (15 features) | 78.64% | MITM recall **61.87%** → gate **PASSES** |

The gate trades 5.28 points of accuracy for no class falling below 60% recall. If `Src_Port` is injected into the feature list, the gate fails immediately with `Leaky identifier features in model: ['Src_Port']`.

Limits: one dataset, one split, a threshold we chose, and a MITM pass margin (1.87 points) that is within sampling error.

---

## Architecture

```
Browser ──► Angular UI (nginx, :8080) ──/api/──► PHP REST API (Apache, :8000) ──► Python model service (Flask, internal :5000)
                                                  validation, CORS               scikit-learn gradient boosting
```

| Service | Folder | Tech | Port |
|---|---|---|---|
| Frontend | `frontend/` | Angular 22, served by nginx | 8080 (public) |
| Backend API | `php-api/` | PHP 8.3 + Apache. Validates input, handles CORS, forwards to the model | 8000 (public) |
| Model service | `backend/` | Python 3.12, Flask, scikit-learn | 5000 (internal Docker network only) |

The PHP API is the public backend required by the capstone. The trained model stays in Python, and PHP does not run the model.

### PHP REST API

| Method | Path | Result |
|---|---|---|
| GET | `/health` | `{"status":"ok","gateway":"php","php_version":...,"model_service":{...}}`, or 503 if the model service is down |
| POST | `/predict` | JSON object of the 15 numeric features → `prediction`, `classes`, `probabilities`, `gateway:"php"` |
| OPTIONS | any | 204 with `Access-Control-Allow-*` headers (CORS preflight) |

Errors: 400 for a non-object or non-numeric input, 502 if the model service is unreachable, 404 for an unknown route.

---

## Run locally (Windows PowerShell, Docker Desktop running)

```powershell
cd E:\ml_project
git pull
docker compose up --build
```
- UI: http://localhost:8080
- PHP API: http://localhost:8000/health
- Test a prediction: `curl.exe -X POST http://localhost:8000/predict -H "Content-Type: application/json" --data "@backend/test_payload.json"` (expected class: Scan)
- Stop: `docker compose down`

Optional settings (ports, CORS origin): copy `.env.example` to `.env`.

Without Docker: run the model service with `flask --app backend/app run`, the PHP API with `php -S 127.0.0.1:8000 -t php-api/public` (set `MODEL_SERVICE_URL=http://127.0.0.1:5000`), and the UI with `cd frontend; npm ci; npm start` (the dev proxy sends `/api` to port 8000).

### Tests and gate (local)

```powershell
.\.venv\Scripts\Activate.ps1
pip install -r backend/requirements-dev.txt
pytest backend/tests                       # 5 tests
python backend/quality_gate.py 0.60        # QUALITY GATE: PASSED, exit 0
php php-api/tests/run_tests.php            # 12 PHP tests (needs PHP installed)
cd frontend; npx ng test --watch=false     # 4 Angular tests
```

---

## CI/CD (GitHub Actions)

| Workflow | Jobs | Fails when |
|---|---|---|
| `backend-ci.yml` | PHP API: lint, 12 unit tests, image build · Python model service: 5 pytest tests, image build | any PHP or Python test fails, or an image does not build |
| `frontend-ci.yml` | Angular: 4 unit tests, production build, image build | a test or the build fails |
| `integration-e2e.yml` | 1) model quality gate · 2) `docker compose up --wait`, then end-to-end checks through nginx → PHP → Flask (health, prediction, CORS, 400 on bad input, UI served) | the gate fails (the E2E job then does not run), or any E2E check fails |
| `pages.yml` | gate, then deploy the static Angular build to GitHub Pages (`needs: gate`) | the gate fails, so nothing is deployed |

Each workflow runs on its own and writes a step summary, so a failure in one part shows separately from the rest. Images are built in CI but not pushed to a registry. Deployment to EC2 is done by hand, not by the pipeline.

GitHub Pages hosts only the static UI (https://khuzaifabaseer.github.io/ml-project/). Predictions need the Docker stack.

---

## Docker

- All three Dockerfiles are multi-stage:
  - The frontend is built with Node and served by nginx.
  - The model service installs into a venv in a build stage and runs from a slim image.
  - The PHP image runs lint and the unit tests in its first stage, so it cannot be built with failing tests.
- Each service has a `.dockerignore`.
- `compose.yaml` (project name `iot-ids`) starts everything with one command. Health checks order the startup: model service → PHP API → UI.

## AWS EC2 and Ansible

See [docs/DEPLOY_EC2.md](docs/DEPLOY_EC2.md).
- `deploy/ec2-setup.sh` adds swap, installs Docker and Compose, clones this repo and starts the stack. It is deployed and tested on a t3.small, Ubuntu 26.04.1 LTS, in ap-southeast-2.
- `ansible/inventory.ini` lists the three running containers, reached through the Docker connection, not SSH.
- `ansible/install_monitoring.yml` installs and verifies `procps`, `curl`, `htop` and `net-tools` idempotently.
- `deploy/run-ansible.sh` runs the playbook twice. The second run must report `changed=0`.

## Paper

`paper/main_v2.tex` is the current version, in MDPI Sensors format. The deployment pipeline is covered in its Methodology and Results. The first version is kept as `paper/main_v1.tex`. See [paper/README.md](paper/README.md).

## Repository map

```
backend/        Flask model service, training script, quality gate, tests, saved model
php-api/        PHP REST API (public/index.php, src/Gateway.php, tests/run_tests.php)
frontend/       Angular UI + nginx config
data/           gate test set and sample input (full dataset: see data/README.md)
ansible/        inventory.ini, install_monitoring.yml
deploy/         ec2-setup.sh, run-ansible.sh
docs/           DEPLOY_EC2.md, CAPSTONE_CHECKLIST.md, environment.txt
paper/          main_v2.tex (current), main_v1.tex and paper_v1.pdf (first version), analysis/
.github/        workflows and PR template
compose.yaml    single-command stack
```

Capstone requirement → evidence mapping: [docs/CAPSTONE_CHECKLIST.md](docs/CAPSTONE_CHECKLIST.md).
