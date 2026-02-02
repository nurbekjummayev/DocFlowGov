DecisionFlow (DocFlowGov)

DecisionFlow is an internal government document drafting system designed to streamline the process of creating, reviewing, and finalizing official decisions, regulations, and attachments (nizom, ilova).

The system focuses on real Word (.docx) documents, collaborative editing, and section-based responsibility assignment using ONLYOFFICE.

🎯 Project Goal

To prove (MVP) that:

Government decisions can be drafted collaboratively

Each decision can contain multiple attachments (Word documents)

Sections (bands) inside Word documents can be selected and assigned

The process is transparent, auditable, and user-friendly

This project is process-first, not feature-heavy.

🧩 Core Concepts

Decision – a single government decision (qaror)

Attachment – a Word document linked to a decision (nizom, ilova)

Section – a logical part of a document (band / modda), created by selecting text inside Word

ONLYOFFICE – used as the document editor (self-hosted)

🛠 Tech Stack
Backend

PHP 8.4

Laravel 12

Filament v3 (admin & internal UI)

Laravel Herd (local development)

Document Editor

ONLYOFFICE Document Server (Docker)

Frontend

Blade templates

Vanilla JavaScript (ONLYOFFICE Plugin API)

No React / Vue (intentionally)

📦 Project Structure (Simplified)
DocFlowGov/
├── app/
├── config/
├── database/
├── onlyoffice/           # ONLYOFFICE Docker setup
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

🚀 Features (MVP)
✅ Implemented

Decision creation

Attachment creation

Opening .docx attachments in ONLYOFFICE

ONLYOFFICE + Laravel JWT integration

Admin panel for ONLYOFFICE

Docker-based ONLYOFFICE setup

🚧 In Progress

Section creation by selecting text inside Word

Section storage in Laravel

Section highlighting and bookmarks

Simple section assignment

❌ Out of Scope (for MVP)

Automatic heading parsing

Advanced permissions

Real-time collaboration rules

Electronic signature

Publishing to Lex.uz

🧠 How Section Creation Works (Concept)

User opens a Word document (attachment)

User selects text inside ONLYOFFICE editor

Custom ONLYOFFICE plugin is used:

Reads selected text

Sends it to Laravel API

Laravel creates a Section record

The plugin:

Adds bookmarks to the document

Highlights the selected text

This approach preserves Word compatibility and ensures long-term document integrity.

🐳 ONLYOFFICE Setup (Local)

ONLYOFFICE runs separately via Docker.

cd onlyoffice
docker compose up -d


Access:

Editor / Welcome: http://localhost:8081

Admin Panel: http://localhost:8081/admin

Health Check: http://localhost:8081/healthcheck

🔐 Environment Variables
Laravel (.env)
ONLYOFFICE_URL=http://localhost:8081
ONLYOFFICE_JWT_SECRET=decisionflow_secret_key

ONLYOFFICE (onlyoffice/.env)
ONLYOFFICE_PORT=8081
JWT_ENABLED=true
JWT_SECRET=decisionflow_secret_key
JWT_HEADER=Authorization
JWT_IN_BODY=true

👥 Intended Users

Government moderators (decision owners)

Department specialists (contributors)

Internal reviewers

This system is not public-facing.

🧪 MVP Philosophy

The goal of this MVP is not perfection,
but to validate that the workflow is usable by real government employees.

Feedback from users drives further development.

📌 Roadmap (High-Level)

Section selection inside Word

Section assignment to users

Section comments and suggestions

Section status (draft / review / final)

Audit log

Export-ready final documents

⚖️ Notes

Word compatibility is a strict requirement

All documents remain valid .docx files

No proprietary formats are introduced

Designed for long-term government use

📄 License

Internal project.
Usage and distribution are restricted.
