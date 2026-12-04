# AGENTS.md — Aturan Wajib Agent

Dokumen ini dibaca otomatis oleh agent (OpenCode / Claude / lainnya). Aturan di sini bersifat **wajib**.
Konteks arsitektur, standar kode, dan anti-pattern lengkap ada di [`claude_code_instructions.md`](./claude_code_instructions.md).

---

## 🔁 Alur Kerja Wajib

1. **Commit & push setiap task selesai — langsung, tanpa konfirmasi user.**
   ```bash
   git add -A
   git commit -m "<type>(<scope>): <deskripsi>"
   git push origin HEAD
   ```
   Gunakan Conventional Commits (`feat`, `fix`, `chore`, `refactor`, `test`, `docs`, `build`, `ci`).
   Satu commit = satu task yang koheren.

2. **Setelah push berhasil, langsung lanjut ke task berikutnya.** Jangan berhenti untuk bertanya "lanjut?" dan jangan menunggu persetujuan.

3. **Update roadmap pada commit yang sama** — ubah `[ ]` → `[x]` di `development_roadmap_checklist (1).md`.

4. **Task dianggap selesai hanya jika:** kode lengkap, test/lint lulus, tidak ada secret ter-commit, checkbox roadmap diperbarui.

5. **Blocker:** jangan push kode setengah jadi. Catat blocker, lalu lanjut ke task lain yang tidak terhalang. Laporkan ke user hanya jika semua task tersisa terhalang.

---

## ❌ Larangan

- `git commit --amend` / `git push --force` pada commit yang sudah di-push.
- Commit secret (`.env`, API key, kredensial).
- Commit artefak build/dependency (`vendor/`, `node_modules/`, `dist/`, `__pycache__/`).
- Menunda push dengan alasan "nanti digabung".
- Mengirim video mentah Laravel → Python, atau menyimpan gambar Base64 di PostgreSQL.
- Mematikan verifikasi SSL/TLS di produksi.
