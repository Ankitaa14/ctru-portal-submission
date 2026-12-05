# CTRU Portal – FHIR Facade

## Overview
This project provides a FHIR R4 facade for the Clinical Trial Research Unit (CTRU) Portal using CodeIgniter 3, PHP, and MySQL.

## Features
- Retrieve ResearchStudy resources.
- Retrieve ResearchSubject resources.
- Retrieve AdverseEvent resources.
- Export clinical trial data in a FHIR transaction Bundle.
- Process CDSCO SAE reports and identify reports delayed by more than 24 hours.
- Mask hospital patient identifiers using subject screening codes.
- Maintain audit logs with calling identity, action, timestamp, and SHA-256 payload hash.

## Technology Stack
- PHP
- CodeIgniter 3
- MySQL
- FHIR R4
- PHPUnit

## API Endpoints

| Method | Endpoint | Description |
|---|---|---|
| GET | `/fhir/ResearchStudy/{id}` | Get research study |
| GET | `/fhir/ResearchSubject?study={id}` | Get study subjects |
| GET | `/fhir/AdverseEvent/{id}` | Get adverse event |
| GET | `/fhir/ResearchStudy/{id}/$export-ctri` | Export CTRI data |
| POST | `/fhir/AdverseEvent/$report-cdsco` | Process SAE report |

## Database Setup
1. Create a MySQL database named `ctru_portal`.
2. Import `database/schema.sql`.
3. Configure database credentials in `application/config/database.php`.

## Running the Project
Start the PHP development server from the project directory:

```bash
php -S localhost:8000
```

Open `http://localhost:8000`.

## Running Tests

```bash
vendor/bin/phpunit tests
```

## Privacy and Compliance
Hospital patient identifiers are not exposed in external FHIR responses. Regulatory exports are recorded in the audit log.