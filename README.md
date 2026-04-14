# 🏢 SmartSeat — Hybrid Workplace Booking System

A complete seat booking system for hybrid workplaces with batch scheduling, floating/fixed seat support, booking windows, holiday management, and a polished dark-theme UI.

---

## 📁 Project Structure

```
smart-seat-booking/
├── index.html                  ← Main frontend (works standalone in demo mode)
├── assets/
│   └── js/
│       └── app.js              ← All frontend logic
├── api/
│   ├── seats.php               ← GET seat availability
│   ├── book.php                ← POST book a seat
│   ├── block.php               ← POST temporarily block a seat
│   ├── cancel.php              ← POST cancel a booking
│   ├── my_bookings.php         ← GET employee's bookings
│   └── admin/
│       └── stats.php           ← GET utilization dashboard
├── includes/
│   ├── config.php              ← DB credentials + helpers
│   └── helpers.php             ← Core business logic
└── sql/
    └── schema.sql              ← Database schema + seed data
```

---

## ⚡ Quick Start

### 1. Database Setup
```sql
-- In MySQL:
SOURCE smart-seat-booking/sql/schema.sql;
```

### 2. Configure Database
Edit `includes/config.php`:
```php
define('DB_HOST', 'localhost');
define('DB_USER', 'your_user');
define('DB_PASS', 'your_password');
define('DB_NAME', 'smart_seat_booking');
```

### 3. Deploy to PHP Server
```bash
# Copy to web root (Apache/Nginx)
cp -r smart-seat-booking/ /var/www/html/smart-seat-booking/

# Or use PHP built-in server for dev:
cd smart-seat-booking/
php -S localhost:8080
```

### 4. Open in Browser
```
http://localhost:8080/
```

> **Demo Mode**: `index.html` works standalone without PHP — it uses mock data so you can preview the UI immediately.

---

## 🗄️ Database Tables

| Table       | Purpose                              |
|-------------|--------------------------------------|
| `employees` | Staff with batch assignment (1 or 2) |
| `seats`     | Fixed (batch-assigned) + floating    |
| `bookings`  | Reservations with expiry for blocks  |
| `holidays`  | Public holidays (no booking)         |

---

## ⚙️ Batch Schedule Logic

| Batch | Week A (odd ISO week) | Week B (even ISO week) |
|-------|-----------------------|------------------------|
| 1     | Mon · Tue · Wed       | Thu · Fri              |
| 2     | Thu · Fri             | Mon · Tue · Wed        |

Employees can **only book fixed seats on their allowed days**.
Floating seats are available to **any employee on any working day**.

---

## 🔌 API Reference

### `GET /api/seats.php`
```
?date=YYYY-MM-DD&employee_id=INT
```
Returns all seats with status for the given date.

### `POST /api/book.php`
```json
{ "employee_id": 1, "seat_id": 5, "date": "2025-07-14" }
```

### `POST /api/block.php`
```json
{ "employee_id": 1, "seat_id": 5, "date": "2025-07-14", "duration_minutes": 10 }
```

### `POST /api/cancel.php`
```json
{ "booking_id": 42, "employee_id": 1 }
```

### `GET /api/my_bookings.php`
```
?employee_id=INT&from=YYYY-MM-DD&to=YYYY-MM-DD
```

### `GET /api/admin/stats.php`
```
?date=YYYY-MM-DD
```

---

## 🛡️ Business Rules

1. **Booking window** — Must book before 4 PM the previous working day
2. **Weekly limit** — Max 3 bookings per employee per week
3. **Batch enforcement** — Fixed seats only accessible on batch-allowed days
4. **Holiday check** — No bookings on public holidays or weekends
5. **Conflict prevention** — DB transaction with `FOR UPDATE` row lock
6. **Block expiry** — Temporary holds auto-expire (default 10 min)
7. **Duplicate prevention** — One booking per employee per date

---

## 🔒 Security Checklist

- [ ] Add authentication (JWT / session)
- [ ] Validate `employee_id` ownership server-side
- [ ] Rate limit booking API
- [ ] Add CSRF protection for POST endpoints
- [ ] Use HTTPS in production
- [ ] Hash/encrypt any PII

---

## 🚀 Tech Stack

| Layer    | Technology                    |
|----------|-------------------------------|
| Frontend | HTML5 · CSS3 · Vanilla JS     |
| Backend  | PHP 8+ (PDO)                  |
| Database | MySQL 8+                      |
| Fonts    | Syne + DM Mono (Google Fonts) |
