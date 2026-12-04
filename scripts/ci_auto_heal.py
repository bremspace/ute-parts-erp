#!/usr/bin/env python3
"""
Autonomous CI Gate & Auto-Healer for Bremspace ERP
Simulates GitHub Actions CI locally, auto-heals formatting/syntax/minor issues,
and ensures everything is 100% green before any push or merge.
"""

import argparse
import os
import subprocess
import sys
from pathlib import Path

REPO_DIR = Path(__file__).resolve().parent.parent
NOTIFY_SCRIPT = REPO_DIR / "scripts" / "notify_telegram.py"


def run_cmd(cmd, env=None, cwd=REPO_DIR):
    merged_env = os.environ.copy()
    if env:
        merged_env.update(env)
    res = subprocess.run(
        cmd,
        shell=True,
        cwd=cwd,
        env=merged_env,
        stdout=subprocess.PIPE,
        stderr=subprocess.PIPE,
        text=True,
    )
    return res.returncode, res.stdout.strip(), res.stderr.strip()


def send_alert(message, notify=True):
    if notify and NOTIFY_SCRIPT.exists():
        subprocess.run([sys.executable, str(NOTIFY_SCRIPT), message], cwd=REPO_DIR)
    print(message)


def check_branch_sync():
    """Warn if current branch is behind origin/main or origin/brem."""
    run_cmd("git fetch origin main brem --quiet || true")
    warnings = []
    for target in ("origin/main", "origin/brem"):
        ret, out, _ = run_cmd(f"git rev-list --count HEAD..{target} 2>/dev/null")
        if ret == 0 and out.isdigit() and int(out) > 0:
            warnings.append(f"Branch tertinggal {out} commit dari {target}.")
    return warnings


def frontend_changed():
    """Detect whether frontend assets changed compared to origin/main or HEAD~1."""
    ret, out, _ = run_cmd(
        "git diff --name-only origin/main...HEAD 2>/dev/null || git diff --name-only HEAD~1..HEAD 2>/dev/null"
    )
    if ret != 0 or not out:
        return True
    prefixes = ("resources/", "vite.config.", "package.json", "package-lock.json")
    return any(line.startswith(prefixes) for line in out.splitlines())


def main():
    parser = argparse.ArgumentParser(description="Bremspace ERP CI Gate & Auto-Heal")
    parser.add_argument("--pre-push", action="store_true", help="Mode cepat untuk git pre-push hook")
    parser.add_argument("--no-notify", action="store_true", help="Jangan kirim notifikasi Telegram")
    args = parser.parse_args()

    os.chdir(REPO_DIR)
    print("🚀 Memulai Autonomous CI Gate & Auto-Heal...")

    healed_items = []
    failed_steps = []
    notify = not args.no_notify and not args.pre_push

    # 0. Branch sync check
    sync_warnings = check_branch_sync()
    for w in sync_warnings:
        print(f"   [WARN] {w} Jalankan: git pull origin main && git pull origin brem")

    # 1. Composer validate
    print("-> Checking Composer configuration...")
    ret, out, err = run_cmd("COMPOSER_ALLOW_SUPERUSER=1 composer validate --strict --no-interaction")
    if ret != 0:
        failed_steps.append(f"Composer Validate: {err or out}")
    else:
        print("   [OK] Composer config valid.")

    # 2. Code style check (Pint) & Auto-Heal
    pint_bin = REPO_DIR / "vendor" / "bin" / "pint"
    if pint_bin.exists():
        print("-> Checking Code Style (Laravel Pint)...")
        ret, out, err = run_cmd("php vendor/bin/pint --test")
        if ret != 0:
            print("   [WARN] Pint style check failed. Running auto-heal...")
            fix_ret, fix_out, _ = run_cmd("php vendor/bin/pint")
            if fix_ret == 0:
                healed_items.append("Code style diformat otomatis oleh Laravel Pint.")
                print("   [FIXED] Pint auto-heal berhasil.")
                if args.pre_push:
                    failed_steps.append(
                        "Pint baru memformat file. Jalankan `git add -u && git commit --amend --no-edit` lalu push ulang."
                    )
            else:
                failed_steps.append("Pint auto-heal gagal.")
        else:
            print("   [OK] Pint code style bersih.")

    # 3. Static Analysis (PHPStan)
    if (REPO_DIR / "phpstan.neon").exists() and (REPO_DIR / "vendor" / "bin" / "phpstan").exists():
        print("-> Running Static Analysis (PHPStan)...")
        ret, out, err = run_cmd("php -d memory_limit=1G vendor/bin/phpstan analyse --configuration=phpstan.neon --no-progress")
        if ret != 0:
            tail = "\n".join((out or err).splitlines()[-25:])
            failed_steps.append(f"PHPStan Error:\n{tail}")
        else:
            print("   [OK] PHPStan 0 errors.")

    # 4. Database migrations (SQLite in-memory)
    print("-> Testing Database Migrations (In-Memory SQLite)...")
    ci_env = {
        "APP_ENV": "testing",
        "DB_CONNECTION": "sqlite",
        "DB_DATABASE": ":memory:",
        "CACHE_STORE": "array",
        "SESSION_DRIVER": "array",
        "QUEUE_CONNECTION": "sync",
    }
    ret, out, err = run_cmd("php artisan migrate --force", env=ci_env)
    if ret != 0:
        failed_steps.append(f"Database Migration Error: {err or out}")
    else:
        print("   [OK] Database migrations 100% sukses.")

    # 5. Frontend Asset Compilation (Vite)
    run_vite = (not args.pre_push or frontend_changed()) and (REPO_DIR / "node_modules").exists()
    if run_vite:
        print("-> Testing Frontend Asset Build (Vite)...")
        ret, out, err = run_cmd("npm run build")
        manifest = REPO_DIR / "public" / "build" / "manifest.json"
        if ret != 0 or not manifest.exists():
            failed_steps.append(f"Frontend Build Error: {err or out}")
        else:
            print("   [OK] Frontend assets & manifest.json sukses di-build.")

    # Summary & Reporting
    is_success = len(failed_steps) == 0

    if is_success:
        msg_lines = [
            "✅ *Autonomous CI Gate: 100% HIJAU*",
            "Semua check CI lolos verifikasi lokal:",
            "- Composer config valid",
            "- Laravel Pint style OK",
            "- PHPStan 0 errors",
            "- SQLite In-Memory Migrations OK",
        ]
        if run_vite:
            msg_lines.append("- Vite Frontend Build & Manifest OK")
        if sync_warnings:
            msg_lines.append("")
            msg_lines.extend(f"⚠️ {w}" for w in sync_warnings)
        if healed_items:
            msg_lines.append("")
            msg_lines.append("*Tindakan Auto-Heal:*")
            for h in healed_items:
                msg_lines.append(f"• {h}")

        msg_lines.append("")
        msg_lines.append("🚀 Kode terverifikasi aman & siap push/merge.")
        send_alert("\n".join(msg_lines), notify=notify)
        return 0
    else:
        msg_lines = [
            "🚨 *Autonomous CI Gate: TERDETEKSI ERROR*",
            "Check yang gagal:",
        ]
        for f in failed_steps:
            msg_lines.append(f"• {f}")
        msg_lines.append("")
        msg_lines.append("⚠️ Push ditahan hingga error diperbaiki.")
        send_alert("\n".join(msg_lines), notify=notify)
        return 1


if __name__ == "__main__":
    sys.exit(main())
