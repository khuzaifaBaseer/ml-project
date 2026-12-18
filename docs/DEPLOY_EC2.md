# Deploy on AWS EC2 (step 6) and Ansible automation (step 7)

Never commit or paste AWS access keys or the `.pem` key file anywhere.

## 1. Launch the instance (AWS console, EC2 > Launch instance)
- Name: `iot-ids-capstone`
- AMI: Ubuntu Server LTS (x86_64); deployed on Ubuntu 26.04 LTS in ap-southeast-2
- Instance type: `t3.small` (2 GB RAM; `t2.micro`/`t3.micro` can run out of memory while building images)
- Key pair: create one (`.pem`), keep it on your PC only
- Storage: 20 GB gp3
- Security group `iot-ids-sg`, inbound rules:

| Type | Port | Source | Why |
|---|---|---|---|
| SSH | 22 | My IP | admin access |
| Custom TCP | 8080 | 0.0.0.0/0 | Angular UI (nginx) |
| Custom TCP | 8000 | 0.0.0.0/0 | PHP REST API (for reviewers / CORS demo) |

The Flask model service (5000) is NOT exposed; only the PHP API talks to it on the Docker network.

## 2. Connect and deploy (from PowerShell on your PC)
```
ssh -i C:\path\to\key.pem ubuntu@<PUBLIC_IP>
curl -fsSL https://raw.githubusercontent.com/khuzaifaBaseer/ml-project/main/deploy/ec2-setup.sh | bash
```
The script adds 4 GB of swap (the first build froze on 2 GB RAM without it), installs Docker Engine + Compose, clones this repo and runs `docker compose up -d --build`.
Then open `http://<PUBLIC_IP>:8080` and `http://<PUBLIC_IP>:8000/health`.
The public DNS name (`ec2-...compute.amazonaws.com`) works too. The IP changes after stop/start unless an Elastic IP is attached.

## 3. Ansible (on the same instance)
```
bash ~/ml-project/deploy/run-ansible.sh
```
- `ansible/inventory.ini` lists the three running containers (connection `community.docker.docker`, no SSH).
- `ansible/install_monitoring.yml` installs `procps` (`procps-ng` on Alpine), `curl`, `htop` and `net-tools` in each container with `state: present`, then verifies them (package facts + `which`).
- Run 1 reports `changed`; run 2 must report `changed=0` (idempotency). Screenshot both PLAY RECAPs.

Note: packages installed into a running container are lost when it is recreated; that is expected (runtime configuration, not image changes).

## 4. Evidence to capture
1. EC2 instance page showing state Running, public IP/DNS, security group rules.
2. Browser at `http://<PUBLIC_IP>:8080` with a prediction ("Served by the PHP API gateway").
3. `http://<PUBLIC_IP>:8000/health` JSON.
4. Ansible run 1 and run 2 recaps.

## 5. Avoid charges
Stop the instance when not demonstrating; terminate it after grading.
