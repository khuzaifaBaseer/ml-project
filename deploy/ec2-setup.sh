#!/usr/bin/env bash
# One-time setup on a fresh Ubuntu EC2 instance (tested on Ubuntu 26.04 LTS, t3.small).
# Installs Docker Engine + Compose plugin, clones the repo and starts the stack.
# Usage (on the instance):  curl -fsSL https://raw.githubusercontent.com/khuzaifaBaseer/ml-project/main/deploy/ec2-setup.sh | bash
set -euo pipefail

REPO_URL="${REPO_URL:-https://github.com/khuzaifaBaseer/ml-project.git}"
APP_DIR="${APP_DIR:-$HOME/ml-project}"

# Small instances (t3.small = 2 GB RAM) can freeze while building the images.
# Add a 4 GB swap file once, if the machine has no swap yet.
if [ "$(swapon --show --noheadings | wc -l)" -eq 0 ]; then
  echo "==> Adding 4 GB swap"
  sudo fallocate -l 4G /swapfile
  sudo chmod 600 /swapfile
  sudo mkswap /swapfile
  sudo swapon /swapfile
  grep -q '^/swapfile ' /etc/fstab || echo '/swapfile none swap sw 0 0' | sudo tee -a /etc/fstab >/dev/null
fi

echo "==> Installing Docker Engine and Compose plugin"
sudo apt-get update -y
sudo apt-get install -y ca-certificates curl git
sudo install -m 0755 -d /etc/apt/keyrings
sudo curl -fsSL https://download.docker.com/linux/ubuntu/gpg -o /etc/apt/keyrings/docker.asc
sudo chmod a+r /etc/apt/keyrings/docker.asc
echo "deb [arch=$(dpkg --print-architecture) signed-by=/etc/apt/keyrings/docker.asc] https://download.docker.com/linux/ubuntu $(. /etc/os-release && echo "$VERSION_CODENAME") stable" \
  | sudo tee /etc/apt/sources.list.d/docker.list >/dev/null
sudo apt-get update -y
sudo apt-get install -y docker-ce docker-ce-cli containerd.io docker-buildx-plugin docker-compose-plugin
sudo usermod -aG docker "$USER"

echo "==> Getting the code"
if [ -d "$APP_DIR/.git" ]; then git -C "$APP_DIR" pull --ff-only; else git clone "$REPO_URL" "$APP_DIR"; fi
cd "$APP_DIR"
[ -f .env ] || cp .env.example .env

echo "==> Starting the stack"
sudo docker compose up -d --build --wait --wait-timeout 600
sudo docker compose ps

PUBLIC_IP=$(curl -fsS -H "X-aws-ec2-metadata-token: $(curl -fsS -X PUT http://169.254.169.254/latest/api/token -H 'X-aws-ec2-metadata-token-ttl-seconds: 60')" http://169.254.169.254/latest/meta-data/public-ipv4 || echo "<public-ip>")
echo "==> Done. Open http://$PUBLIC_IP:8080  (API health: http://$PUBLIC_IP:8000/health)"
