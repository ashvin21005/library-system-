# Architecture

## Main entities

```mermaid
erDiagram
  USERS ||--o| BORROWERS : "optionally owns"
  CATEGORIES ||--o{ BOOKS : contains
  SHELVES o{--o{ BOOK_COPIES : "may locate"
  BOOKS ||--o{ BOOK_COPIES : has
  BORROWERS ||--o{ BORROW_TRANSACTIONS : borrows
  BOOK_COPIES ||--o{ BORROW_TRANSACTIONS : "is borrowed in"
  USERS ||--o{ ACTIVITY_LOGS : creates
  USERS ||--o{ ANNOUNCEMENTS : creates

  USERS {
    bigint id
    string name
    string username
    string role
    boolean is_active
  }
  CATEGORIES {
    bigint id
    string name
  }
  SHELVES {
    bigint id
    string code
  }
  BOOKS {
    bigint id
    string title
    string author
    string grade_band
  }
  BOOK_COPIES {
    bigint id
    string accession_number
    string status
  }
  BORROWERS {
    bigint id
    string borrower_no
    string type
  }
  BORROW_TRANSACTIONS {
    bigint id
    date due_date
    date return_date
    string status
  }
  ANNOUNCEMENTS {
    bigint id
    string title
    datetime published_at
  }
  INQUIRIES {
    bigint id
    datetime read_at
  }
  SETTINGS {
    bigint id
    string key
  }
  ACTIVITY_LOGS {
    bigint id
    string action
  }
```

## Public pages

- Home
- Catalog
- Book details
- Announcements and events
- Rules and borrowing policies
- About
- Contact
- Login

## Dashboard pages

- Overview
- Books and copies
- Categories and shelves
- Borrowers
- Circulation desk
- Current loans and overdue loans
- Announcements and inquiries
- Reports
- Settings
- Staff accounts
- Activity log
- Borrower portal

## Permission summary

| Area | Admin | Staff | Borrower |
|---|---|---|---|
| Public catalog | Yes | Yes | Yes |
| Inventory changes | Yes | No | No |
| Circulation | Yes | Yes | No |
| Lost loans and fine overrides | Yes | No | No |
| Borrower management | Yes | Yes | No |
| Settings and announcements | Yes | No | No |
| Reports | Yes | Yes | No |
| Own portal records | No | No | Yes |
