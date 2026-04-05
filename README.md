# Flirty 
**A modern web dating application built with Symfony**

Live demo: [https://fliirty.alwaysdata.net](https://fliirty.alwaysdata.net)

---

## About
Flirty is a full-featured dating platform focused on authentic connections through a clean and secure user experience. Built as a team project of 5 developers over one semester.

---

## Features
- Secure registration with **KYC identity verification** (documents stored outside public space, auto-deleted after validation)
- Profile discovery with filtering by preferences
- Like / match system with mutual like detection
- **Real-time messaging** via the Mercure protocol
- Notification system (in-app + email)
- **Moderation dashboard**: manual profile validation, report management, statistics
- Password reset via secure email token

---

## Tech Stack
| Layer | Technology |
|-------|-----------|
| Backend | PHP 8, Symfony 7 |
| Templating | Twig |
| Frontend | JavaScript, CSS3 |
| Real-time | Mercure |
| Database | MySQL |
| Testing | PHPUnit |
| Hosting | AlwaysData |

---

## Installation

### 1. Clone the repository
```bash
git clone https://github.com/Ousmane29-maker/flirty.git
cd flirty
```

### 2. Install dependencies
```bash
composer install
```

### 3. Configure environment
```bash
cp .env .env.local
# Edit .env.local with your database credentials
```

### 4. Database setup
```bash
# Drop existing database (warning: irreversible)
php bin/console doctrine:database:drop --force
 
# Create the database
php bin/console doctrine:database:create
 
# Run migrations
php bin/console doctrine:migrations:migrate
```

### 5. Seed the database
```bash
# Create centers of interest
php bin/console app:create-interest
 
# Create test users (default: 30)
php bin/console app:create-user
# or specify a count:
php bin/console app:create-user 50
 
# Create moderator account
php bin/console app:create-moderator
# Email: moderator@flirty.fr
# Password: adminFlirty
```

### 6. Start the server
```bash
symfony server:start
 
# Open in browser
symfony open:local
```

---

## Architecture
MVC architecture following Symfony conventions:

```
src/
├── Controller/   # 20+ controllers (auth, messaging, moderation...)
├── Entity/       # 14 entities (User, Message, Interaction, Report...)
├── Service/      # Business logic (notifications...)
├── Security/     # Authentication, login listeners
├── Form/         # Symfony form types
└── Repository/   # Database queries
```

---

## Security Highlights
- KYC documents stored outside the public directory
- Role-based API access control
- Automatic deletion of sensitive documents post-validation
- CSRF protection on all forms

---

## Tests
Functional test suite with PHPUnit covering critical user flows and business logic.

```bash
php bin/phpunit
```

---

## Team
| Développeur | Contributions |
|-------------|--------------|
| DIA Ousmane | Registration, profile discovery, real-time messaging, conversation list, search |
| HAMIDOUNI Kaël | KYC verification, profile view, notifications, conversation list |
| RAJONHARISOA Sanda Johns | Password reset, mutual like, reported profiles list |
| LEVERT Ethan | Profile configuration, preferences, like system, reports |
| QIN Xiao | Authentication, first message, report handling |
