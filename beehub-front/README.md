# BeeHub — Frontend (React + Vite + Tailwind)

```bash
npm install
npm run dev        # http://localhost:5173
```
Le backend Laravel doit tourner sur http://localhost:8000 (`php artisan serve`).
Le proxy Vite (vite.config.js) redirige `/api` vers Laravel, donc pas de config CORS en dev.

Comptes de test (mot de passe `password123`) : admin@beehub.ma, samir@beehub.ma, fournisseur@beehub.ma

Pour la prod : `VITE_API_URL=https://ton-api npm run build` (et activer CORS côté Laravel).
