# Leave Application Q3

Laravel leave application CRUD system built for the interview Question 3 requirement:

- PHP Laravel Framework
- jQuery DataTables in server-side mode
- Listing, add, update, and delete workflows
- 10,000 seeded leave application records
- Search, pagination, sorting, and advanced filters
- MySQL runtime isolated inside WSL on port `3309`

## Quick Start

Recommended environment: WSL2 Ubuntu.

Required tools inside WSL:

- PHP 8.3+
- Composer
- Node.js/npm
- MySQL Server

From PowerShell:

```powershell
wsl.exe
```

Inside WSL:

```bash
git clone https://github.com/dark9TLight/leave-application-q3.git
cd leave-application-q3
bash scripts/setup-and-run-fast.sh
```

Open this URL in the browser:

```text
http://127.0.0.1:8001/leave-applications
```

Important: do not open `http://0.0.0.0:8001`. `0.0.0.0` is only the server bind address. Browser access should use `127.0.0.1`.

## Manual Start

Use this after dependencies are already installed:

```bash
bash scripts/run-fast.sh
```

The script will:

- Start the isolated MySQL instance on `127.0.0.1:3309`
- Create the database `leave_application_q3_fast`
- Run migrations
- Seed up to 10,000 leave application records
- Build Laravel caches
- Start Laravel on port `8001`

## System Architecture

```mermaid
flowchart LR
    Browser["Browser<br/>127.0.0.1:8001"]
    Laravel["Laravel App<br/>Routes + Controllers + Blade"]
    DataTables["jQuery DataTables<br/>Server-side AJAX"]
    MySQL["MySQL 8<br/>leave_application_q3_fast<br/>Port 3309"]
    Storage["Laravel Storage<br/>supporting documents"]

    Browser --> Laravel
    Laravel --> DataTables
    DataTables --> Laravel
    Laravel --> MySQL
    Laravel --> Storage
```

## Request Flow

```mermaid
sequenceDiagram
    participant User
    participant Browser
    participant Laravel
    participant MySQL

    User->>Browser: Open leave application listing
    Browser->>Laravel: GET /leave-applications
    Laravel-->>Browser: Blade page with DataTables shell
    Browser->>Laravel: GET /leave-applications/datatable
    Laravel->>MySQL: Filter, sort, paginate query
    MySQL-->>Laravel: Current page rows + counts
    Laravel-->>Browser: JSON response
    Browser-->>User: Render 10-row page from 10,000 records
```

## Database Model

```mermaid
erDiagram
    DESIGNATIONS ||--o{ EMPLOYEES : has
    EMPLOYEES ||--o{ LEAVE_APPLICATIONS : submits
    LEAVE_TYPES ||--o{ LEAVE_APPLICATIONS : classifies
    LEAVE_APPLICATIONS ||--o{ LEAVE_APPLICATION_DETAILS : contains
    LEAVE_APPLICATIONS ||--o| APPROVALS : receives
    EMPLOYEES ||--o{ APPROVALS : approves
    LEAVE_APPLICATIONS ||--o{ SUPPORTING_DOCUMENTS : has
    EMPLOYEES ||--o{ LEAVE_BALANCES : owns
    LEAVE_TYPES ||--o{ LEAVE_BALANCES : tracks

    DESIGNATIONS {
        bigint id PK
        string name UK
    }

    EMPLOYEES {
        bigint id PK
        string staff_no UK
        string full_name
        string phone_no
        bigint designation_id FK
    }

    LEAVE_TYPES {
        bigint id PK
        string code UK
        string name
        boolean requires_document
    }

    LEAVE_APPLICATIONS {
        bigint id PK
        bigint employee_id FK
        bigint leave_type_id FK
        date application_date
        string status
        decimal total_days
    }

    LEAVE_APPLICATION_DETAILS {
        bigint id PK
        bigint leave_application_id FK
        date leave_start_date
        date leave_end_date
        decimal number_of_days_taken
        string reason_for_application
    }

    APPROVALS {
        bigint id PK
        bigint leave_application_id FK
        bigint approver_employee_id FK
        string decision
        date decision_date
    }

    SUPPORTING_DOCUMENTS {
        bigint id PK
        bigint leave_application_id FK
        string document_name
        string document_type
        string file_path
    }

    LEAVE_BALANCES {
        bigint id PK
        bigint employee_id FK
        bigint leave_type_id FK
        int leave_year
        decimal entitlement_days
        decimal days_taken_to_date
        decimal balance_days
    }
```

## Main Features

- Leave application listing with server-side DataTables
- Filters by No, Staff No, Name/Designation, Leave Type, Status, Date Range, Days Range, and Approved By
- Add, update, and delete leave applications
- Multiple leave date rows per application
- Approval and remarks fields
- Supporting document upload
- Seeded dummy dataset for 10,000-record performance testing

## Useful Commands

Install dependencies:

```bash
composer install
npm install
```

Build frontend assets:

```bash
npm run build
```

Run tests:

```bash
php artisan test
```

Format check:

```bash
vendor/bin/pint --test
```

Stop the app:

```text
Press Ctrl+C in the terminal running scripts/run-fast.sh
```

## Screenshot

![Leave application listing](qa-q3-server-side-listing.png)
