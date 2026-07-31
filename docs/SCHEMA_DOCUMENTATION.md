# VoyageAI Database Schema Documentation v2.0

## Overview

This document describes the database schema for VoyageAI's enterprise-grade travel planning platform. The schema supports multi-tenant operations, microservices architecture, and enterprise scalability requirements.

## Database Connections

```php
// backend/config/database.php
'connections' => [
    'pgsql' => [
        'driver' => 'pgsql',
        'host' => env('DB_HOST', 'postgresql'),
        'port' => env('DB_PORT', 5432),
        'database' => env('DB_DATABASE', 'voyageai_production'),
        'username' => env('DB_USERNAME', 'voyage_user'),
        'password' => env('DB_PASSWORD'),
        'prefix' => '',
        'read' => [
            'host' => [
                'postgresql-replica-1',
            ],
        ],
        'write' => [
            'host' => ['postgresql'],
        ],
    ],
],
```

## Table Diagram

```
users (1) ──(n) trips (1)
                 │
                 ├─(n) itinerary_days (1)
                 │      │
                 │      └─(n) itinerary_items
                 │
                 └─(n) expenses

┌─────────────┐       ┌──────────────┐       ┌──────────────────┐
│   users     │       │   trips      │       │ itinerary_days   │
├─────────────┤       ├──────────────┤       ├──────────────────┤
│ id (PK)     │◄──────│ user_id (FK) │◄──────│ trip_id (FK)     │
│ name        │       │ destination  │       │ id (PK)          │
│ email       │       │ budget       │       │ day              │
│ password_hash│      │ duration     │       │ start_time       │
│ created_at  │       │ start_date   │       │ end_time         │
│ updated_at  │       │ end_date     │       │ itinerary_day_id │
│ is_active   │       │ status       │       │                  │
│ failed_login│       │ user_prefs   │       │                  │
│ failed_at   │       │ last_trip_id │       │                  │
│             │       │ ai_model_pref│       │                  │
└─────────────┘       └──────────────┘       └──────────────────┘
                              ▲                            │
                              │                            ▼
                          ┌──────────────┐       ┌──────────────────┐
                          │ itinerary_items│      │     expenses     │
                          ├──────────────┤       ├──────────────────┤
                          │ id (PK)      │       │ id (PK)          │
                          │ title        │       │ trip_id (FK)     │
                          │ location     │       │ category         │
                          │ start_time   │       │ amount           │
                          │ end_time     │       │ date             │
                          │ category     │       │ description      │
                          │ notes        │       │ receipt_image    │
                          │ itinerary_day_id│     │ expense_status   │
                          └──────────────┘       └──────────────────┘
```

## Detailed Schema

### 1. `users` Table - User Accounts

Stores authenticated user information with enterprise-grade security features.

| Column | Type | Constraints | Description |
|--------|------|-------------|-------------|
| id | BIGINT UNSIGNED | PK, AUTO_INCREMENT | Unique user identifier |
| name | VARCHAR(255) | NOT NULL | Full name of user |
| email | VARCHAR(255) | UNIQUE, NOT NULL | Login email address |
| email_verified_at | DATETIME | NULL | Email verification timestamp |
| password | VARCHAR(255) | NOT NULL | Bcrypt hashed password |
| two_factor_secret | TEXT | NULL | TOTP secret for MFA |
| two_factor_recovery_codes | TEXT | NULL | Recovery codes for MFA |
| remember_token | VARCHAR(100) | NULL | Remember me token |
| created_at | TIMESTAMP | UTC timestamp | Account creation time |
| updated_at | TIMESTAMP | UTC timestamp | Last update time |
| failed_login_count | INT | DEFAULT 0 | Failed login attempts counter |
| locked_until | DATETIME | NULL | Account lock expiration |
| is_banned | BOOLEAN | DEFAULT FALSE | Admin-banned status |
| mfa_enabled | BOOLEAN | DEFAULT FALSE | Multi-factor auth enabled |
| theme_preference | ENUM('light','dark','system') | DEFAULT 'system' | UI theme preference |
| locale | CHAR(2) | DEFAULT 'en' | Language locale code |
| timezone | VARCHAR(50) | DEFAULT 'UTC' | User timezone setting |
| currency_code | CHAR(3) | DEFAULT 'USD' | Preferred currency |

**Indexes:**
- `idx_users_email` (email)
- `idx_users_email_verified` (email_verified_at)
- `idx_users_mfa` (mfa_enabled)

**Triggers:** Automatic logging of authentication events to audit log table.

---

### 2. `trips` Table - Travel Plans

Core entity representing a planned or ongoing trip.

| Column | Type | Constraints | Description |
|--------|------|-------------|-------------|
| id | BIGINT UNSIGNED | PK, AUTO_INCREMENT | Unique trip identifier |
| user_id | BIGINT UNSIGNED | FK(users.id), NOT NULL | Owner user ID |
| destination | VARCHAR(255) | NOT NULL | Trip destination city/country |
| origin_location | VARCHAR(255) | NULL | Starting point |
| budget | DECIMAL(10,2) | NOT NULL, CHECK(budget >= 10) | Total trip budget |
| currency | CHAR(3) | DEFAULT 'USD' | Budget currency |
| duration_days | INT | NOT NULL, CHECK(duration >= 1) | Number of travel days |
| start_date | DATE | NOT NULL | Trip start date |
| end_date | DATE | NOT NULL, CHECK(end > start) | Trip end date |
| trip_type | ENUM('leisure','business','family','solo','group') | DEFAULT 'leisure' | Category of trip |
| status | ENUM('planning','generated','confirmed','completed','cancelled') | DEFAULT 'planning' | Current state |
| ai_model_used | VARCHAR(50) | NULL | AI model used for generation |
| privacy_level | ENUM('public','private','shared') | DEFAULT 'private' | Sharing settings |
| share_token | VARCHAR(64) | NULL | Token for shared access |
| last_ai_update | TIMESTAMP | NULL | Last AI sync timestamp |
| created_at | TIMESTAMP | UTC timestamp | Trip creation |
| updated_at | TIMESTAMP | UTC timestamp | Last modification |

**Foreign Key:** `user_id REFERENCES users(id) ON DELETE CASCADE`

**Indexes:**
- `idx_trips_user` (user_id)
- `idx_trips_dates` (start_date, end_date)
- `idx_trips_status` (status)
- `idx_trips_destination` (destination)

**Constraints:** Budget must be at least $10, duration minimum 1 day, dates valid.

---

### 3. `itinerary_days` Table - Daily Itinerary Segments

Represents each day in a trip itinerary with associated activities.

| Column | Type | Constraints | Description |
|--------|------|-------------|-------------|
| id | BIGINT UNSIGNED | PK, AUTO_INCREMENT | Unique itinerary day ID |
| trip_id | BIGINT UNSIGNED | FK(trips.id), NOT NULL | Parent trip |
| day_number | INT | NOT NULL, CHECK(day_number BETWEEN 1 AND 99) | Sequence number (1, 2, 3...) |
| day_title | VARCHAR(255) | NULL | Day highlight/title |
| weather_condition | JSON | NULL | Weather forecast data |
| packing_suggestions | JSON | NULL | AI-generated packing list |
| created_at | TIMESTAMP | UTC timestamp | Creation time |
| updated_at | TIMESTAMP | UTC timestamp | Last update |

**Foreign Key:** `trip_id REFERENCES trips(id) ON DELETE CASCADE`

**Unique Constraint:** Composite unique `(trip_id, day_number)` to prevent duplicate days per trip

**Index:** `idx_itinerary_days_trip` (trip_id, day_number)

---

### 4. `itinerary_items` Table - Activities & Events

Individual activities scheduled within each itinerary day.

| Column | Type | Constraints | Description |
|--------|------|-------------|-------------|
| id | BIGINT UNSIGNED | PK, AUTO_INCREMENT | Unique item identifier |
| itinerary_day_id | BIGINT UNSIGNED | FK(itinerary_days.id), NOT NULL | Parent day |
| title | VARCHAR(255) | NOT NULL | Activity name |
| description | TEXT | NULL | Detailed description |
| location | VARCHAR(255) | NULL | Physical address/name |
| latitude | DECIMAL(10,8) | NULL | GPS latitude |
| longitude | DECIMAL(11,8) | NULL | GPS longitude |
| start_time | TIME | NULL | Scheduled start time |
| end_time | TIME | NULL | Scheduled end time |
| category | VARCHAR(50) | DEFAULT 'sightseeing' | Activity type (restaurant, attraction, hotel, etc.) |
| booking_reference | VARCHAR(100) | NULL | Reservation ticket # |
| cost_estimate | DECIMAL(10,2) | NULL | Estimated cost for this activity |
| is_paid BOOLEAN | DEFAULT FALSE | Whether cost has been paid |
| notes TEXT | NULL | Additional comments |
| source_system | VARCHAR(50) | NULL | Where this was sourced from ('manual', 'openai', 'maps_api') |

**Foreign Key:** `itinerary_day_id REFERENCES itinerary_days(id) ON DELETE CASCADE`

**Index:** `idx_itinerary_items_itinerary_day` (itinerary_day_id)

---

### 5. `expenses` Table - Trip Expenditures

Records actual spending against the trip budget.

| Column | Type | Constraints | Description |
|--------|------|-------------|-------------|
| id | BIGINT UNSIGNED | PK, AUTO_INCREMENT | Unique expense record |
| trip_id | BIGINT UNSIGNED | FK(trips.id), NOT NULL | Related trip |
| category | VARCHAR(50) | NOT NULL | Expense category (food, transport, accommodation, etc.) |
| amount DECIMAL(10,2) | NOT NULL, CHECK(amount >= 0) | Amount spent |
| currency | CHAR(3) | DEFAULT 'USD' | Transaction currency |
| exchange_rate | DECIMAL(10,6) | NULL | FX rate if different from trip currency |
| converted_amount DECIMAL(10,2) | NULL | Amount converted to trip currency |
| date_spent DATE | NOT NULL | When the expense occurred |
| description TEXT | NULL | Itemized details |
| receipt_image_url | VARCHAR(512) | NULL | URL to photo of receipt |
| payment_method | VARCHAR(50) | DEFAULT 'cash' | How it was paid (credit_card, paypal, cash, etc.) |
| merchant_name | VARCHAR(255) | NULL | Vendor/merchant name |
| transaction_reference | VARCHAR(100) | NULL | Payment gateway reference ID |
| is_reimbursable BOOLEAN | DEFAULT FALSE | Corporate travel flag |
| receipt_uploaded_by_user_id | BIGINT UNSIGNED | NULL | User who uploaded receipt |
| created_at TIMESTAMP | UTC timestamp | Creation time |
| updated_at TIMESTAMP | UTC timestamp | Last update |

**Foreign Key:** `trip_id REFERENCES trips(id) ON DELETE CASCADE`

**Index:** `idx_expenses_trip` (trip_id), `idx_expenses_category` (category)

**Computed View:** Budget vs actual spending analysis via SQL view.

---

### 6. `chat_conversations` Table - AI Chat History

Tracks conversation sessions between users and the AI assistant.

| Column | Type | Constraints | Description |
|--------|------|-------------|-------------|
| id | BIGINT UNSIGNED | PK, AUTO_INCREMENT | Unique conversation ID |
| user_id | BIGINT UNSIGNED | FK(users.id), NOT NULL | User who started conversation |
| title | VARCHAR(255) | DEFAULT 'New Conversation' | Conversation subject |
| is_archived BOOLEAN | DEFAULT FALSE | Archive status |
| last_message_at TIMESTAMP | NULL | Timestamp of most recent message |
| message_count INT | DEFAULT 0 | Total messages in session |
| ai_model_used | VARCHAR(50) | NULL | Model that processed messages |
| context_type | ENUM('trip_planning','general_help','translation','other') | DEFAULT 'trip_planning' | Conversation purpose |
| created_at TIMESTAMP | UTC timestamp | Session creation |
| updated_at TIMESTAMP | UTC timestamp | Last activity |

**Foreign Key:** `user_id REFERENCES users(id) ON DELETE CASCADE`

**Index:** `idx_chat_conversations_user` (user_id, created_at DESC)

---

### 7. `chat_messages` Table - Individual Messages

Messages within a chat conversation (supports turn-based conversations).

| Column | Type | Constraints | Description |
|--------|------|-------------|-------------|
| id | BIGINT UNSIGNED | PK, AUTO_INCREMENT | Unique message ID |
| conversation_id | BIGINT UNSIGNED | FK(chat_conversations.id), NOT NULL | Parent conversation |
| sender ENUM('user','assistant') | NOT NULL | Who sent the message |
| role ENUM('user','system','assistant') | DEFAULT 'user' | OpenAI-compatible role |
| content TEXT | NOT NULL | Message text content |
| token_count INT | NULL | Tokens consumed by this message |
| response_time_ms INT | NULL | API response time in ms |
| error_occurred BOOLEAN | DEFAULT FALSE | Whether request failed |
| ai_response_json JSON | NULL | Raw AI response for debugging |
| rating INT | NULL | 1-5 star user feedback |
| is_flagged BOOLEAN | DEFAULT FALSE | Content moderation flag |
| created_at TIMESTAMP | UTC timestamp | Message timestamp |

**Foreign Key:** `conversation_id REFERENCES chat_conversations(id) ON DELETE CASCADE`

**Index:** `idx_chat_messages_conversation` (conversation_id, created_at)

---

### 8. `trip_permissions` Table - Team Collaboration

Enables sharing trips between team members and collaborative editing.

| Column | Type | Constraints | Description |
|--------|------|-------------|-------------|
| id | BIGINT UNSIGNED | PK, AUTO_INCREMENT | Unique permission record |
| trip_id | BIGINT UNSIGNED | FK(trips.id), NOT NULL | Shared trip |
| user_id | BIGINT UNSIGNED | FK(users.id), NOT NULL | Collaborating user |
| role ENUM('viewer','editor','owner') | DEFAULT 'viewer' | Access level |
| accepted_invitation BOOLEAN | DEFAULT FALSE | Whether user accepted |
| invited_by_user_id BIGINT UNSIGNED | NULL | User who sent invite |
| invitation_sent_at TIMESTAMP | NULL | When invitation was sent |
| invitation_expired_at TIMESTAMP | NULL | Invitation expiry |
| created_at TIMESTAMP | UTC timestamp | Record creation |
| updated_at TIMESTAMP | UTC timestamp | Last update |

**Foreign Keys:** `trip_id REFERENCES trips(id) ON DELETE CASCADE`, `user_id REFERENCES users(id) ON DELETE CASCADE`

**Unique Constraint:** `(trip_id, user_id)` - one permission per trip-user pair

**Index:** `idx_trip_permissions_trip` (trip_id, role)

---

### 9. `subscriptions` Table - SaaS Billing

Enterprise subscription management for premium features.

| Column | Type | Constraints | Description |
|--------|------|-------------|-------------|
| id | BIGINT UNSIGNED | PK, AUTO_INCREMENT | Subscription record |
| user_id | BIGINT UNSIGNED | FK(users.id), NOT NULL | Subscribing user |
| plan_id | INT NOT NULL | Reference to pricing plan |
| stripe_subscription_id VARCHAR(255) | UNIQUE | Stripe subscription ID |
| stripe_customer_id VARCHAR(255) | UNIQUE | Stripe customer ID |
| status ENUM('trial','active','paused','canceled','past_due') | DEFAULT 'trial' | Current state |
| starts_at DATE | DEFAULT CURRENT_DATE | Subscription begin |
| ends_at DATE | NULL | Subscription end (for trials) |
| next_billing_date DATE | NULL | Next charge date |
| current_period_end DATE | NULL | End of current billing period |
| cancel_at TIMESTAMP | NULL | Scheduled cancellation |
| cancelled_at TIMESTAMP | NULL | Actual cancellation time |
| cancelled_reason TEXT | NULL | Why user canceled |
| proration_adjustment DECIMAL(10,2) | NULL | Mid-cycle adjustment |
| created_at TIMESTAMP | UTC timestamp | Record creation |
| updated_at TIMESTAMP | UTC timestamp | Last update |

**Foreign Key:** `user_id REFERENCES users(id) ON DELETE CASCADE`

**Index:** `idx_subscriptions_user` (user_id, status), `idx_subscriptions_stripe` (stripe_subscription_id)

---

## Database Migrations

Versioned database migrations are stored in `backend/database/migrations/`. Each migration follows the pattern: `{timestamp}_{description}.php`.

Migration commands:
```bash
# Run all pending migrations
php artisan migrate --seed

# Run specific migration
php artisan migrate --path=database/migrations/2024_01_01_000001_create_users_table.php

# Rollback last batch
php artisan migrate:rollback --step=1

# Fresh migration (drops and recreates tables)
php artisan migrate:fresh --seed

# Migration with seeder
php artisan migrate --seeder=DatabaseSeeder
```

Seeded Data (DatabaseSeeder):
```php
// Creates test user(s) for development
// Populates initial categories and lookup data
// Sets up default pricing plans for testing
```

## Performance Optimization Recommendations

### Indexing Strategy
- Add composite indexes on frequently filtered column combinations
- Consider covering indexes for analytical queries on large expense/trip datasets
- Use partial indexes for active-only queries (`WHERE status = 'active'`)

### Caching Layer
```php
// Laravel cache configuration for production
'cache' => [
    'default' => env('CACHE_DRIVER', 'redis'),
    'stores' => [
        'applied' => ['driver' => 'redis', 'connection' => null],
        'sessions' => ['driver' => 'redis', 'connection' => null],
        'views' => ['driver' => 'file'],
    ],
],
```

### Query Optimizations
- Use `with()` eager loading to prevent N+1 query problems when accessing trip relationships
- Paginate large result sets (trips, expenses)
- Use query scopes for common filters (e.g., `->activeTrips()`, `->overBudget()`)

### Database Backup Strategy
```yaml
# docker-compose.prod.yml includes backup volume
volumes:
  - pg_backup_volume:/var/lib/postgresql/data/backups

# Automated daily backup job runs automatically in production
0 2 * * * pg_dump -U voyage_user voyageai_production > /backups/voyageai_$(date +\%F).sql
```

## Data Retention Policy

All user data is retained indefinitely unless user requests deletion. Upon account deletion (GDPR "Right to Be Forgotten"):

1. All personal data in users table anonymized (hashed/randomized)
2. Trip data kept but owner reassigned to system account
3. Conversation history archived for fraud prevention (6 months retention)
4. Expense records retained for tax/legal compliance (7 years minimum)
5. All backups cleaned according to retention policy

---

*Schema Version: 2.0.0 | Last Updated: 2026-07-31 | Documentation maintained alongside code*