# System Architecture

```mermaid
flowchart LR
    people["Residents and visitors"]
    staff["Barangay staff"]
    browser["Web browser<br/>HTML, CSS, JavaScript"]

    subgraph app["Barangay Bagumbayan Management System"]
        direction LR
        routes["Laravel routes<br/>Public, admin, and verification"]
        middleware["Admin inactivity middleware<br/>Session authentication"]
        controllers["HTTP controllers"]

        subgraph modules["Application modules"]
            direction TB
            public["Public pages and submissions<br/>Incidents, document requests, event registration"]
            residents["Resident and household profiles"]
            documents["Document issuance<br/>QR code and hash verification"]
            incidents["Incident and blotter case management"]
            events["Event scheduling and registration"]
            dashboard["Admin dashboard and authentication"]
        end

        subgraph domain["Domain and persistence code"]
            direction TB
            services["Services<br/>ResidentService, EventService"]
            repositories["Repositories<br/>ResidentRepository, EventRepository"]
            models["Eloquent models"]
        end

        views["Blade views<br/>Public pages and admin dashboards"]
    end

    subgraph data["Persistent data"]
        database[("Relational database<br/>SQLite by default; MySQL/MariaDB configurable")]
        records["Resident, household, and user records<br/>Document requests and audit logs<br/>Incidents, events, and registrations"]
        localmedia["Local public/resource photos"]
    end

    subgraph external["External services"]
        cloudinary["Cloudinary<br/>Event image upload and delivery"]
    end

    people --> browser
    staff --> browser
    browser <-->|"HTTP requests and responses"| routes
    routes --> middleware
    middleware --> controllers
    controllers --> modules
    modules --> services
    modules --> repositories
    services --> repositories
    repositories --> models
    controllers --> views
    views -->|"Rendered HTML"| browser
    models <--> database
    database --- records
    controllers -->|"Photo fallback route"| localmedia
    events <-->|"Upload/delete event images"| cloudinary
    documents -->|"Generate QR for verification URL"| browser
    browser -->|"Scan/open verification URL"| routes
```

## Request and data flow

- Residents and visitors use public pages to submit incident reports, request documents, register for events, and verify issued documents.
- Staff sign in to the admin area. Admin routes apply the inactivity middleware before controller actions.
- Controllers coordinate module behavior and return Blade-rendered pages. Services and repositories handle resident/event operations, while Eloquent models persist application records in the configured relational database.
- Document issuance creates a verification hash and QR code. The public verification route checks the hash against stored document-request data.
- Event images are uploaded to Cloudinary. The `/photos/{filename}` route can also serve uploaded local event photos or static photos under `resources/photos`.

The configured database connection is selected through `DB_CONNECTION`; Laravel currently defaults to SQLite when it is unset. MySQL and MariaDB connections are also defined in the project configuration.
