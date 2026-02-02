# DecisionFlow (DocFlowGov)

DecisionFlow is an internal **government document drafting system** designed to streamline the process of creating, reviewing, and finalizing official decisions, regulations, and attachments (nizom, ilova).

The system focuses on **real Word (.docx) documents**, collaborative editing, and section-based responsibility assignment using ONLYOFFICE.

---

## 🎯 Project Goal

The goal of this project is to build an MVP that proves:

- Government decisions can be drafted collaboratively
- Each decision can contain multiple attachments (Word documents)
- Sections (bands / moddalar) inside Word documents can be selected
- Selected sections can be managed as system entities
- The workflow is understandable and usable by real government employees

This is a **process-validation MVP**, not a feature-complete system.

---

## 🧩 Core Concepts

- **Decision** – a single government decision (qaror)
- **Attachment** – a Word document linked to a decision (nizom, ilova)
- **Section** – a logical part of a document (band / modda) created by selecting text inside Word
- **ONLYOFFICE** – used as the document editor (self-hosted)

---

## 🛠 Tech Stack

### Backend
- PHP 8.4
- Laravel 12
- Filament v3
- Laravel Herd (local development)

### Document Editor
- ONLYOFFICE Document Server (Docker)

### Frontend
- Blade templates
- Vanilla JavaScript
- ONLYOFFICE Plugin API
- No React / Vue (intentionally)

---

## 📦 Project Structure (Simplified)

```
DocFlowGov/
├── app/
├── config/
├── database/
├── onlyoffice/
│   ├── data/
│   ├── logs/
│   ├── docker-compose.yml
│   ├── .env
│   └── .gitignore
├── resources/
│   └── views/
│       └── attachments/
│           └── editor.blade.php
├── routes/
├── storage/
└── README.md
```

---

## 🚀 Features (MVP)

### ✅ Implemented
- Decision creation
- Attachment creation
- Opening `.docx` attachments in ONLYOFFICE
- ONLYOFFICE + Laravel JWT integration
- ONLYOFFICE Admin Panel setup
- Docker-based ONLYOFFICE configuration

### 🚧 In Progress
- Section creation by selecting text inside Word
- ONLYOFFICE plugin for section handling
- Section storage in Laravel
- Section highlighting and bookmarking

### ❌ Out of Scope (MVP)
- Automatic heading parsing
- Advanced permissions
- Real-time collaborative rules
- Electronic signature
- Publishing to Lex.uz

---

## 🧠 How Section Creation Works (Concept)

1. User opens a Word document (attachment)
2. User selects text inside ONLYOFFICE editor
3. A custom ONLYOFFICE plugin:
    - Reads selected text
    - Sends it to Laravel API
4. Laravel creates a `Section` record
5. The plugin:
    - Adds bookmarks to the document
    - Highlights the selected text

This approach keeps documents fully compatible with Microsoft Word.

---

## 🐳 ONLYOFFICE Setup (Local)

ONLYOFFICE runs as a separate Docker service.

```bash
cd onlyoffice
docker compose up -d
```

### Access URLs
- Welcome page: http://localhost:8081
- Admin panel: http://localhost:8081/admin
- Health check: http://localhost:8081/healthcheck

---

## 🔐 Environment Variables

### Laravel `.env`
```
ONLYOFFICE_URL=http://localhost:8081
ONLYOFFICE_JWT_SECRET=decisionflow_secret_key
```

### ONLYOFFICE `.env`
```
ONLYOFFICE_PORT=8081
JWT_ENABLED=true
JWT_SECRET=decisionflow_secret_key
JWT_HEADER=Authorization
JWT_IN_BODY=true
```

---

## 👥 Intended Users

- Government moderators (decision owners)
- Department specialists (contributors)
- Internal reviewers

This system is **not public-facing**.

---

## 🧪 MVP Philosophy

> The purpose of this MVP is not perfection,  
> but validation through real usage.

User feedback defines the next development steps.

---

## 🗺 Roadmap (High-Level)

- [ ] Section selection inside Word
- [ ] Section assignment to users
- [ ] Section comments and suggestions
- [ ] Section status tracking
- [ ] Audit log
- [ ] Final document export flow

---

## ⚖️ Notes

- Word compatibility is mandatory
- No proprietary document formats are introduced
- All documents remain valid `.docx` files
- Designed for long-term internal government use

---

## 📄 License

Internal project.  
Distribution and external use are restricted.
