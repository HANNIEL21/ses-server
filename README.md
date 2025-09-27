# SES Server – API Backend for the Staff Evaluation System

**SES Server** is a lightweight and modular PHP-based **API backend** for the **Staff Evaluation System (SES)**. It powers all backend operations such as lecturer evaluations, user management, session handling, and data processing, using a clean MVC and middleware architecture.

---

## 🌐 About the Project

This backend exposes RESTful API endpoints consumed by the SES frontend (web/mobile). It handles:

- Authentication & authorization
- Student and staff data management
- Evaluation submissions
- Logging and error handling
- Secure environment-based configuration
- Database migrations and models

---

## 📁 Project Structure

server/
├── .env # Environment variables (DB credentials, secrets, etc.)
├── bootstrap.php # Initializes app: loads config, router, env
├── config/ # App and database configuration
│ ├── database.php # Database connection setup
│ └── migrate.php # Script to run DB migrations
├── core/ # Core framework classes
│ ├── Logger.php # Custom logger for system messages
│ └── Router.php # Basic routing system for HTTP requests
├── public/ # Public directory exposed to the server
│ └── index.php # Entry point for all HTTP requests
├── src/ # Application source code
│ ├── controller/ # API controllers for handling routes
│ ├── middleware/ # Middleware (auth, CORS, etc.)
│ ├── migrations/ # SQL migration scripts for DB versioning
│ ├── models/ # Data models (represent DB tables/entities)
│ └── utils/ # Helper functions and classes
├── storage/ # Writable directory for logs, cache, etc.
│ └── logs/ # Log output directory

---

## 🧠 Architecture Overview

The SES Server uses a simplified MVC architecture with middleware and core services.

### 1. **Request Flow**

Incoming Request → public/index.php → bootstrap.php → Router → Middleware → Controller → Response


### 2. **Components**

- **Router (`core/Router.php`)**: Registers and resolves API routes.
- **Middleware (`src/middleware/`)**: Filters requests (e.g., auth, logging).
- **Controllers (`src/controller/`)**: Handle request logic and return JSON responses.
- **Models (`src/models/`)**: Represent and interact with database entities.
- **Logger (`core/Logger.php`)**: Logs application events and errors to `storage/logs/`.

---

## 🛠 Setup & Usage

### 1. Clone the Repository
```bash
git clone https://github.com/your-username/ses_server.git
cd ses_server
