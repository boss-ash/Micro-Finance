# Micro Finance System — Process Flow & Diagrams

View these diagrams in VS Code (Mermaid extension), GitHub, or [Mermaid Live Editor](https://mermaid.live).

---

## 1. System Overview

```mermaid
flowchart TB
    subgraph Users
        A[User]
    end
    subgraph Auth
        B[Login]
        C[2FA Verify / Setup]
        D[Logout]
    end
    subgraph Core
        E[Dashboard]
        F[Clients]
        G[Loans]
        H[Payments]
        I[Reports]
    end
    subgraph Data
        J[(clients)]
        K[(loans)]
        L[(payments)]
        M[(activity_logs)]
        N[(users)]
    end
    A --> B
    B --> C
    C --> E
    E --> F & G & H & I
    F --> J
    G --> K
    H --> K & L
    I --> J & K & L & M
    C --> N
    E --> M
```

---

## 2. Login & Two-Factor Authentication (2FA)

```mermaid
flowchart TD
    Start([User opens Login]) --> Enter[Enter username + password]
    Enter --> Validate{Valid?}
    Validate -->|No| Error[Show error]
    Error --> Enter
    Validate -->|Yes| Check2FA{Has totp_secret?}
    Check2FA -->|No| Setup[Redirect to Setup 2FA]
    Check2FA -->|Yes| Verify[Redirect to Verify 2FA]
    Setup --> ShowQR[Show QR code + secret]
    ShowQR --> Scan[User scans with Google Authenticator]
    Scan --> EnterCode1[User enters 6-digit code]
    EnterCode1 --> Valid1{Code valid?}
    Valid1 -->|No| EnterCode1
    Valid1 -->|Yes| SaveSecret[Save totp_secret to user]
    SaveSecret --> SetSession1[Set session, log activity]
    SetSession1 --> Dashboard([Dashboard])
    Verify --> EnterCode2[User enters 6-digit code]
    EnterCode2 --> Valid2{Code valid?}
    Valid2 -->|No| ErrorCode[Show invalid code]
    ErrorCode --> EnterCode2
    Valid2 -->|Yes| SetSession2[Set session, log activity]
    SetSession2 --> Dashboard
```

---

## 3. Client Management Flow

```mermaid
flowchart LR
    subgraph List
        A[Client List]
        A --> B[View details]
        A --> C[Edit]
        A --> D[Archive]
        A --> E[Restore]
    end
    subgraph Actions
        B --> Modal[Details modal: info + ID images + Print]
        C --> Form[Edit form → Update DB]
        D --> ArchiveDB[Set archived = 1]
        E --> RestoreDB[Set archived = 0]
    end
    subgraph Add
        F[Add Client form]
        F --> Validate{Valid?}
        Validate -->|Yes| Insert[INSERT client + images]
        Validate -->|No| F
    end
    Insert --> A
    Form --> A
    ArchiveDB --> A
    RestoreDB --> A
```

---

## 4. Loan Flow (One Balance Per Client)

```mermaid
flowchart TD
    NewLoan[New Loan form] --> SelectClient[Select client + principal + rate + term]
    SelectClient --> CheckActive{Client has active loan?}
    CheckActive -->|Yes| AddBalance[UPDATE loan: principal += new, balance += new total]
    CheckActive -->|No| CreateLoan[INSERT new loan]
    AddBalance --> LogAdd[Log: Loan amount added]
    CreateLoan --> LogCreate[Log: Loan created]
    LogAdd --> List[All Loans list]
    LogCreate --> List
    List --> View[View → Loan detail by client_id]
    View --> ShowBalance[Show combined balance + payment history]
```

---

## 5. Payment Flow (OLRT)

```mermaid
flowchart TD
    Payments[Payments page] --> SelectLoan[Select client/loan from dropdown]
    SelectLoan --> EnterAmount[Enter amount + date]
    EnterAmount --> Post[Post Payment]
    Post --> BeginTx[BEGIN TRANSACTION]
    BeginTx --> Lock[SELECT loan FOR UPDATE]
    Lock --> CheckActive{Status = active?}
    CheckActive -->|No| Rollback1[ROLLBACK, show error]
    CheckActive -->|Yes| CheckAmount{Amount ≤ balance?}
    CheckAmount -->|No| Rollback2[ROLLBACK, show error]
    CheckAmount -->|Yes| Update[UPDATE loans SET balance -= amount, status]
    Update --> InsertPay[INSERT payments]
    InsertPay --> LogPay[Log activity]
    LogPay --> Commit[COMMIT]
    Commit --> Success[Show success, balance updated]
```

---

## 6. Reports Flow

```mermaid
flowchart TD
    Reports[Reports page] --> Cards[Summary cards]
    Cards --> Income[Income: SUM payments]
    Cards --> Outstanding[Outstanding: SUM balance where active]
    Cards --> Interest[Total interest: SUM principal × rate]
    Reports --> Table[Loans by Status table]
    Table --> Group[GROUP BY status, COUNT, SUM balance]
    Reports --> Recent[Recent Collections]
    Recent --> Query[Payments + client name, LIMIT 20]
    Recent --> Scroll[Scrollable list]
    Reports --> Print[Print button → window.print]
```

---

## 7. Activity Logging

```mermaid
flowchart LR
    subgraph Triggers
        T1[Login]
        T2[Logout]
        T3[Client add/update/archive/restore]
        T4[Loan create / add to balance]
        T5[Payment posted]
        T6[Loan defaulted]
    end
    subgraph Log
        T1 & T2 & T3 & T4 & T5 & T6 --> Insert[INSERT activity_logs]
    end
    Insert --> DB[(activity_logs)]
    DB --> Dashboard[Dashboard: Activity Logs section]
```

---

## 8. Data Model (Entity Relationship)

```mermaid
erDiagram
    users ||--o{ activity_logs : "triggers"
    users {
        int id PK
        string username
        string password_hash
        string totp_secret
    }
    clients ||--o{ client_id_images : "has"
    clients ||--o{ loans : "has"
    loans ||--o{ payments : "has"
    clients {
        int id PK
        string name
        text address
        string contact
        int archived
    }
    loans {
        int id PK
        int client_id FK
        decimal principal
        decimal balance
        string status
    }
    payments {
        int id PK
        int loan_id FK
        decimal amount_paid
        date payment_date
    }
    activity_logs {
        int id PK
        string action_type
        string message
        timestamp created_at
    }
```

---

## 9. Page Access Flow

```mermaid
flowchart TD
    Request[Any page request] --> Session{Session has user_id?}
    Session -->|No| Allowed{Page in allowlist?}
    Allowed -->|login, logout, setup_admin, verify_2fa, setup_2fa| Show[Show page]
    Allowed -->|No| RedirectLogin[Redirect to login.php]
    Session -->|Yes| Show
    Show --> Page[Render page]
```

---

*Generated for Micro Finance Management System.*
