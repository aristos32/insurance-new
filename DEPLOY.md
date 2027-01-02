# Deploy staging on a new AWS server

This is the staging path for a new AWS machine. The app runs as Docker Compose, the same shape as local development: Laravel and MySQL 8.4 together on one EC2 instance. MySQL can move to RDS later.

The dump file `docker/mysql/dbdump.db` is gitignored. Copy it onto the server yourself.

Current staging Elastic IP: [http://63.185.211.41/](http://63.185.211.41/)

## 1. Create the EC2 server

In the AWS console:

1. Launch an instance in the region you want, for example `eu-central-1`.
2. Use **Ubuntu 24.04**. A small size such as `t3.small` is enough for staging.
3. Create or select an SSH key pair and keep the `.pem` file.
4. Attach a security group with:
   - **22** from your IP only
   - **80** from anywhere, for the first HTTP check
   - **443** from anywhere, once HTTPS is in front
   - **no public 3306**. MySQL stays inside Docker.
5. Give the disk at least 20 GB. The dump, MySQL volume, and images need room.
6. Allocate an Elastic IP and associate it, so the address does not change after a reboot.

SSH in from your laptop:

```bash
chmod 400 your-key.pem
ssh -i your-key.pem ubuntu@63.185.211.41
```

## 2. Install Docker on the instance

```bash
sudo apt-get update
sudo apt-get install -y docker.io docker-compose-v2 git
sudo usermod -aG docker ubuntu
```

Log out and SSH back in so the `docker` group applies. Check:

```bash
docker --version
docker compose version
```

## 3. Put the code and dump on the server

The GitHub repo is `aristos32/insurance-new`. If it is private, add a deploy key on the instance or clone with a GitHub token.

```bash
git clone git@github.com:aristos32/insurance-new.git
cd insurance-new
```

Copy the dump from your laptop:

```bash
scp -i your-key.pem docker/mysql/dbdump.db ubuntu@63.185.211.41:~/insurance-new/docker/mysql/dbdump.db
```

On first start, MySQL imports that dump, then runs:

- `docker/mysql/01-unify-systemuser.sql`
- `docker/mysql/02-add-owner-id.sql`
- `docker/mysql/03-normalize-address-type.sql`

Those scripts run only when the `staging_mysql_data` volume is empty.

## 4. Create the staging `.env`

On the server:

```bash
cd ~/insurance-new
cp .env.staging.example .env
```

Edit `.env`:

- `APP_URL=http://63.185.211.41` for now
- `DB_PASSWORD` and `MYSQL_ROOT_PASSWORD` to strong unique values
- keep `DB_USERNAME=insurance` because the init SQL grants that user
- keep `DB_HOST=database` while MySQL is in this Compose stack
- leave `APP_DEBUG=false`

## 5. Set `APP_KEY`

Keep the `base64:` prefix. Laravel expects the full value:

```dotenv
APP_KEY=base64:AbCdEf123...=
```

`php artisan key:generate --show` already prints that whole string. Copy from `base64:` through the last character, including any trailing `=`. Do not strip the prefix.

The staging entrypoint caches config on boot and refuses to start without `APP_KEY`. Generate it before the first `up`.

### Write the key without copy-paste

Mouse copy-paste often fails on the server, especially middle-click paste, EC2 Instance Connect, and `nano`. Write the key with a command instead:

```bash
cd ~/insurance-new
docker compose -f compose.staging.yaml build
KEY="$(docker compose -f compose.staging.yaml run --rm --no-deps --entrypoint php app artisan key:generate --show | tail -n 1 | tr -d '\r')"
python3 - <<PY
from pathlib import Path
key = """$KEY""".strip()
if not key.startswith("base64:"):
    raise SystemExit(f"Unexpected APP_KEY output: {key!r}")
path = Path(".env")
lines = [("APP_KEY=" + key if line.startswith("APP_KEY=") else line) for line in path.read_text().splitlines()]
path.write_text("\n".join(lines) + "\n")
print("APP_KEY written")
PY
grep '^APP_KEY=base64:' .env
```

### If you paste by hand

- In a normal SSH terminal, use **Ctrl+Shift+V** on Linux, or **Cmd+V** on a Mac. Middle-click paste often does nothing in SSH or in the AWS browser console.
- In **EC2 Instance Connect**, use the browser clipboard / paste control. Mouse selection and middle-click usually do not paste there.
- In `nano`, paste with **Ctrl+Shift+V**, then save with **Ctrl+O**, Enter, **Ctrl+X**.

## 6. Start the stack

```bash
docker compose -f compose.staging.yaml up -d
docker compose -f compose.staging.yaml ps
```

Wait until `database` is healthy and `app` is up. Then open:

```text
http://63.185.211.41/
```

Guests should be sent to `/login`. Sign in with an office account such as `kat` or `aristos33`.

Useful checks:

```bash
docker compose -f compose.staging.yaml logs app --tail 50
docker compose -f compose.staging.yaml exec database mysqladmin ping -h 127.0.0.1 -uroot -p
```

## 7. Put HTTPS in front before office testing

The app container speaks HTTP on port 80. For a real hostname:

1. Point a DNS name such as `stage.example.com` at `63.185.211.41`.
2. Terminate TLS on the instance with Caddy or Nginx, or put an Application Load Balancer in front.
3. Update `.env`:

```dotenv
APP_URL=https://stage.example.com
SESSION_SECURE_COOKIE=true
```

4. Recreate the app container:

```bash
docker compose -f compose.staging.yaml up -d --force-recreate app
```

## 8. Later deploys

```bash
cd ~/insurance-new
git pull
docker compose -f compose.staging.yaml up -d --build
```

A code deploy leaves the MySQL volume alone. Reload the dump only when you want a fresh copy of office data:

```bash
docker compose -f compose.staging.yaml down -v
docker compose -f compose.staging.yaml up -d --build
```

If you change `.env`, recreate the app container so Compose reloads it:

```bash
docker compose -f compose.staging.yaml up -d --force-recreate app
```

## 9. Moving MySQL to RDS later

When you want the database off this machine:

1. Create RDS MySQL 8.0 or 8.4 in the same VPC.
2. Allow 3306 only from the EC2 security group.
3. Import the dump and run the three SQL files, or snapshot from this staging database.
4. On the EC2 host, set `DB_HOST` to the RDS endpoint and the SSL values:

```dotenv
DB_HOST=insurance.xxxx.eu-central-1.rds.amazonaws.com
MYSQL_ATTR_SSL_CA=/path/to/global-bundle.pem
MYSQL_ATTR_SSL_VERIFY_SERVER_CERT=true
```

5. Start only the app:

```bash
docker compose -f compose.staging.yaml up -d --build --no-deps app
```

The CA file must be readable inside the app container. Mount it in Compose when you reach that step.
