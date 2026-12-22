# Capstone checklist: requirement → evidence

Sheet: "End-to-End DevOps & Research Deployment Pipeline" (8 steps). Status as of 18 Dec 2026.
✅ done and verified · 🟡 done, verification pending · ⏳ waiting on AWS access

## 1. Understand research & dataset ✅
| Requirement | Evidence |
|---|---|
| Use semester research & dataset | Base paper Sensors 25(7) 2288 (DOI 10.3390/s25072288); IoTID20 ([data/README.md](../data/README.md)) |
| Define baseline & novel model | Baseline: LSTM replication (79.60%) and gradient boosting (88.89%). Novel: class-weighted 15-feature GB released through the leakage-aware, class-aware gate (`backend/quality_gate.py`). Paper §4–5 |

## 2. Multi-tech stack ✅
| Requirement | Evidence |
|---|---|
| Mandatory PHP backend API | `php-api/` (PHP 8.3 + Apache): `GET /health`, `POST /predict`, 12 unit tests |
| Next.js or Angular UI | `frontend/` (Angular 22). It shows "Served by the PHP API gateway" on each result |
| REST API & CORS local test | `curl.exe -i -X OPTIONS http://localhost:8000/predict -H "Origin: http://example.com"` → 204 + `Access-Control-Allow-Origin`; also automated in `integration-e2e.yml` |

## 3. Git & GitHub repo ✅
| Requirement | Evidence |
|---|---|
| Branching & commit history | Feature branches merged by pull requests #2–#7 (`feature/php-api`, `feature/docker-multistage`, `feature/split-ci`, `feature/ec2-ansible`, `feature/paper`, `fix/ci-yaml`), plus the earlier history (red CI #4 = gate blocking a model) |
| Upload source code & dataset | All source in the repo; gate test set `data/gate_test.csv` (7,500 rows) and `data/sample_inputs.csv`; full IoTID20 linked by DOI (too large to commit) |
| .gitignore & .env.example | `.gitignore` (venv, node_modules, builds, `.env`, large data, logs); `.env.example` (ports, model service URL, CORS origin; no secrets) |

## 4. Decoupled & E2E CI ✅
| Requirement | Evidence |
|---|---|
| backend-ci.yml & frontend-ci.yml | `.github/workflows/backend-ci.yml` (PHP job + Python job), `.github/workflows/frontend-ci.yml` |
| integration-e2e.yml quality gate | `.github/workflows/integration-e2e.yml`: gate job, then compose E2E job (`needs: quality-gate`) |
| Independent failure reporting | Separate workflows/jobs with their own status and step summary (Actions tab) |

## 5. Docker & Compose ✅
| Requirement | Evidence |
|---|---|
| PHP & UI Dockerfiles | `php-api/Dockerfile`, `frontend/Dockerfile` (+ `backend/Dockerfile`) |
| Multi-stage builds & .dockerignore | All three are multi-stage; `.dockerignore` in each service folder |
| Single-command compose.yaml | `docker compose up --build` (3 services, health-checked start order) |

## 6. Deploy on AWS EC2 ✅
| Requirement | Evidence |
|---|---|
| Ubuntu EC2 & Security Group | t3.small, Ubuntu 26.04.1 LTS, ap-southeast-2; SG `iot-ids-sg` (22 from my IP, 8080 and 8000 open). Steps in [DEPLOY_EC2.md](DEPLOY_EC2.md) |
| Install Docker & Compose | `deploy/ec2-setup.sh` (adds 4 GB swap, Docker Compose v5.8.1) |
| Live public IP/DNS deployment | UI at `http://<PUBLIC_IP>:8080` returned Scan via the PHP gateway; `:8000/health` OK (screenshots taken 18 Dec 2026). The IP changes after a stop/start |

## 7. Ansible automation ✅
| Requirement | Evidence |
|---|---|
| Container inventory.ini | `ansible/inventory.ini` (3 containers, `community.docker.docker` connection) |
| Run install_monitoring.yml | `ansible/install_monitoring.yml` via `deploy/run-ansible.sh` on the EC2 host: all 3 containers ok=7, failed=0 |
| Idempotent package verification | `state: present` + package_facts/assert + `which`; after recreating the containers: run 1 `changed=2`, run 2 `changed=0` on all 3 containers |

## 8. Overleaf LaTeX paper ✅
| Requirement | Evidence |
|---|---|
| Target journal LaTeX format | `paper/main_v2.tex` (current) and `paper/main_v1.tex`, MDPI Sensors class (`Definitions/mdpi`) |
| Reproducibility & DevOps section | v2: "Deployment Pipeline" (Methodology) and "Deployment Results" (Results); v1: §5.6 "Reproducibility and DevOps" |
| Commit source & PDF to GitHub | v1: `paper/main_v1.tex` and `paper/paper_v1.pdf` (Overleaf, 12 pages); v2: `paper/main_v2.tex` and `paper/paper_v2.pdf` (Overleaf, 17 pages) |

## Professor's earlier 5 points
1. Base paper implemented with benchmark performance: ✅ (replication + honest gap)
2. Frontend and backend run locally and pushed to GitHub: ✅
3. Frontend on GitHub Pages: ✅ (`pages.yml`, deployed only after the gate passes)
4. Novelty identified, progress shown: ✅ (gate blocks the unweighted model, passes the weighted one)
5. Literature support: ✅ (all references checked; no TO VERIFY items left)

## Screenshots to collect for the presentation
1. Actions tab: Backend CI, Frontend CI, Integration E2E green on `main`; old red CI #4 (gate blocking).
2. `docker compose ps` showing 3 healthy containers; browser at :8080 with a prediction and the "PHP API gateway" line.
3. `http://localhost:8000/health` JSON; CORS preflight output.
4. EC2 console (instance + security group); browser at `http://<PUBLIC_IP>:8080`.
5. Ansible run 1 and run 2 recaps (`changed=0` on run 2).
6. Overleaf compiled PDF.
