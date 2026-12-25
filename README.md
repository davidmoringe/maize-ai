# KilimoAI - Tanzania Maize Assistant

A Laravel-based AI assistant that answers questions about maize farming in Tanzania, powered by the OpenAI Responses API.

## Project Name

**KilimoAI** ("kilimo" = farming/agriculture in Swahili) — Tanzania Maize AI Assistant.

## Features

- Ask questions about maize cultivation in Tanzania
- Maize planting seasons and suitable varieties
- Soil preparation and fertilizer application
- Maize diseases and pest identification (including fall armyworm)
- Irrigation and water management
- Harvesting and post-harvest storage
- Regional agricultural recommendations (Arusha, Kilimanjaro, Dodoma, Morogoro, etc.)
- Follow-up questions using conversation history
- Rate-limited API (10 requests/minute per IP)

## Technology Stack

- Backend: Laravel 11
- AI provider: Groq API (chat/completions)
- Model: llama-3.3-70b-versatile
- Database: MySQL / PostgreSQL
- Frontend: Blade, Tailwind CSS (via CDN), vanilla JavaScript
- API format: REST / JSON

## Project Structure

```
maize-ai/
├── app/
│   ├── Http/Controllers/MaizeAIController.php
│   └── Models/
│       ├── MaizeConversation.php
│       └── MaizeMessage.php
├── config/
│   └── services.php
├── database/
│   └── migrations/
│       ├── create_maize_conversations_table.php
│       └── create_maize_messages_table.php
├── resources/
│   └── views/
│       └── maize/
│           └── chat.blade.php
├── routes/
│   ├── api.php
│   └── web.php
├── .env.example
├── composer.json
└── README.md
```

## API Endpoints

| Method | Endpoint | Purpose |
|--------|----------|---------|
| POST | `/api/maize/ask` | Ask the AI a question |
| GET | `/api/maize/history/{uuid}` | Retrieve conversation history |

### POST /api/maize/ask

**Request body:**
```json
{
  "message": "What is the best maize variety for Dodoma region?",
  "conversation_uuid": "optional-uuid-for-follow-up"
}
```

**Response:**
```json
{
  "success": true,
  "conversation_uuid": "uuid-here",
  "message": "AI response text..."
}
```

### GET /api/maize/history/{uuid}

Returns the full conversation with messages and timestamps.

## Setup Instructions

### 1. Install PHP and Composer

Make sure you have PHP 8.2+ and Composer installed.

```bash
php -v
composer --version
```

### 2. Install Dependencies

```bash
composer install
```

### 3. Configure Environment

```bash
cp .env.example .env
php artisan key:generate
```

Edit `.env` and add your Groq API key:

```
GROQ_API_KEY=gsk-your_groq_api_key_here
GROQ_MODEL=llama-3.3-70b-versatile
DB_DATABASE=maize_ai
DB_USERNAME=your_db_user
DB_PASSWORD=your_db_pass
```

Never commit your `.env` file or expose the API key in frontend code.

### 4. Set Up Database

Create a MySQL/PostgreSQL database named `maize_ai`, then run migrations:

```bash
php artisan migrate
```

### 5. Run the Application

```bash
php artisan serve
```

Visit `http://localhost:8000` to open the chat interface.

## How It Works

1. User types a question in the chat UI.
2. `MaizeAIController@ask` saves the user message, retrieves recent conversation history, and sends it to the OpenAI Responses API with agricultural system instructions.
3. The AI response is saved to the database and returned as JSON.
4. The frontend displays the assistant's reply and maintains conversation context via `conversation_uuid`.

## Missing / Optional Items (to add later)

- **Laravel authentication** (currently optional, per spec)
- **Sanctum / Passport API tokens** for authenticated API access
- **Document upload / RAG** for verified Tanzanian maize research data
- **Swahili language support** for responses
- **Unit and feature tests** for the controller and API
- **Production hardening** (CORS, CSRF, API rate tuning, logging)

## Notes

- The Groq API key is kept server-side only (in `.env` and `config/services.php`). It is never sent to the browser.
- The model name is configurable via `GROQ_MODEL` so you can switch models without code changes.
- The `getSystemMessage()` method in `MaizeAIController` defines the Tanzanian maize specialization prompt.
