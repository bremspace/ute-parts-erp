# Panduan Nilai GitHub Secrets untuk Auto-Deploy (CI/CD)

Buka repositori GitHub:  
**Settings** -> **Secrets and variables** -> **Actions** -> klik **New repository secret**.

Tambahkan 3 secret berikut:

---

## 1. Secret: `VPS_HOST`
- **Name:**
```text
VPS_HOST
```
- **Secret:**
```text
<IP_VPS>
```

---

## 2. Secret: `VPS_USER`
- **Name:**
```text
VPS_USER
```
- **Secret:**
```text
root
```

---

## 3. Secret: `VPS_SSH_PRIVATE_KEY`
- **Name:**
```text
VPS_SSH_PRIVATE_KEY
```
**Jangan simpan kunci privat di repositori.** Kunci yang sebelumnya tercatat di dokumen ini sudah exposure di history publik dan wajib dianggap bocor.

Langkah wajib:
1. Buat pasangan kunci baru khusus CI (`ssh-keygen -t ed25519 -C "ci-deploy"`).
2. Hapus public key lama dari `authorized_keys` VPS, lalu pasang public key baru.
3. Simpan **private key baru** hanya sebagai GitHub Secret `VPS_SSH_PRIVATE_KEY` — jangan pernah di-commit.
4. Rotasi secret `VPS_SSH_PRIVATE_KEY` lama dan, bila bisa, purge history repo (`git filter-repo`/BFG).

---

## Cara Verifikasi Setelah Ketiganya Disimpan

1. Buka tab **Actions** di GitHub.
2. Klik workflow **`CI/CD Pipeline (Auto-Deploy)`** di sebelah kiri.
3. Klik tombol **Run workflow** (pilih branch `main`).
4. Pipeline akan langsung mengeksekusi deployment ke server secara otomatis.
