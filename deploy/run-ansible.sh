#!/usr/bin/env bash
# Run on the EC2 host after the stack is up. Installs Ansible, then runs the
# monitoring playbook twice to show idempotency (second run: changed=0).
set -euo pipefail
cd "$(dirname "$0")/../ansible"
command -v ansible-playbook >/dev/null || { sudo apt-get update -y && sudo apt-get install -y ansible; }
ansible-galaxy collection install -r requirements.yml
echo "===== RUN 1 ====="; sudo ansible-playbook install_monitoring.yml | tee run1.log
echo "===== RUN 2 (idempotency check) ====="; sudo ansible-playbook install_monitoring.yml | tee run2.log
grep -E "changed=[1-9]" run2.log && { echo "Second run changed something: not idempotent"; exit 1; } || echo "Idempotent: second run reported changed=0"
