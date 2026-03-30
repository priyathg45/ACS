CREATE DATABASE IF NOT EXISTS TSS;
USE TSS;

SET FOREIGN_KEY_CHECKS = 0;

TRUNCATE TABLE payslip_lines;
TRUNCATE TABLE payslips;
TRUNCATE TABLE pay_runs;
TRUNCATE TABLE purchase_order_items;
TRUNCATE TABLE purchase_orders;
TRUNCATE TABLE invoice_items;
TRUNCATE TABLE invoices;
TRUNCATE TABLE job_expenses;
TRUNCATE TABLE timesheet_items;
TRUNCATE TABLE timesheets;
TRUNCATE TABLE messages;
TRUNCATE TABLE message_read_status;
TRUNCATE TABLE chatgroup_members;
TRUNCATE TABLE chatgroups;
TRUNCATE TABLE job_assignments;
TRUNCATE TABLE leave_assignments;
TRUNCATE TABLE safety_sheets;
TRUNCATE TABLE jobs;
TRUNCATE TABLE projects;

TRUNCATE TABLE company_employees;
TRUNCATE TABLE company_labour_employees;
TRUNCATE TABLE companies;
TRUNCATE TABLE certificates;
TRUNCATE TABLE user_documents;
TRUNCATE TABLE password_resets;
TRUNCATE TABLE token_storage;
TRUNCATE TABLE payrates;

TRUNCATE TABLE systemlog;
TRUNCATE TABLE notifications;
Truncate Table po_timesheet_link;

SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE users
(
    userID          INT                                                                                                         NOT NULL AUTO_INCREMENT PRIMARY KEY,
    first_name      VARCHAR(100)                                                                                                NOT NULL,
    last_name       VARCHAR(100)                                                                                                NOT NULL,
    email           VARCHAR(100)                                                                                                NOT NULL UNIQUE,
    phone           VARCHAR(20),
    role            ENUM ('Admin', 'DirectEmployee', 'SubEmployee', 'Manager', 'Subcontractor', 'Accountant', 'LabourEmployee') NOT NULL,
    password        VARCHAR(255)                                                                                                NOT NULL,
    status          VARCHAR(20)  DEFAULT 'Active',
    profile_picture VARCHAR(255) DEFAULT NULL,
    last_login      DATETIME     DEFAULT NULL,
    createdAt       DATETIME     DEFAULT CURRENT_TIMESTAMP,
    updatedAt       DATETIME     DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

ALTER TABLE users
ADD COLUMN super BOOLEAN DEFAULT NULL;

ALTER TABLE users
ADD COLUMN vehicle_compliance BOOLEAN DEFAULT 0;

CREATE TABLE companies
(
    companyID           INT                                                                            NOT NULL AUTO_INCREMENT PRIMARY KEY,
    name                VARCHAR(100)                                                                   NOT NULL,
    address_street      VARCHAR(255),
    address_city        VARCHAR(100),
    address_state       VARCHAR(50),
    address_postal_code VARCHAR(20),
    address_country     VARCHAR(50),
    email               VARCHAR(100) UNIQUE,
    phone               VARCHAR(20),
    company_type        ENUM ('Client', 'Subcontractor', 'LabourHireAgency', 'Supplier', 'OwnCompany') NOT NULL,
    abn_acn             VARCHAR(50) UNIQUE,
    status              ENUM ('Active', 'Inactive') DEFAULT 'Active',
    subcontractorID     INT,
    xero_contact_id     VARCHAR(255),
    createdAt           DATETIME                    DEFAULT CURRENT_TIMESTAMP,
    updatedAt           DATETIME                    DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (subcontractorID) REFERENCES users (userID) ON DELETE SET NULL ON UPDATE CASCADE
);

CREATE TABLE company_employees
(
    companyID INT NOT NULL,
    userID    INT NOT NULL,
    PRIMARY KEY (companyID, userID),
    FOREIGN KEY (companyID) REFERENCES companies (companyID) ON DELETE CASCADE,
    FOREIGN KEY (userID) REFERENCES users (userID) ON DELETE CASCADE
);

CREATE TABLE company_labour_employees
(
    companyID INT NOT NULL,
    userID    INT NOT NULL,
    PRIMARY KEY (companyID, userID),
    FOREIGN KEY (companyID) REFERENCES companies (companyID) ON DELETE CASCADE ON UPDATE CASCADE,
    FOREIGN KEY (userID) REFERENCES users (userID) ON DELETE CASCADE ON UPDATE CASCADE
);

CREATE TABLE certificates
(
    certificateID       INT                             NOT NULL AUTO_INCREMENT PRIMARY KEY,
    userID              INT                             NOT NULL,
    name                VARCHAR(100)                    NOT NULL,
    certificateCategory VARCHAR(50),
    certificateType     ENUM ('Permanent', 'Renewable') NOT NULL,
    issueDate           DATE                            NOT NULL,
    expiryDate          DATE                            NULL,
    certificateImage    VARCHAR(255),
    FOREIGN KEY (userID) REFERENCES users (userID) ON DELETE CASCADE
);

create table projects
(
    projectID         int auto_increment
        primary key,
    name              varchar(100)                                                                                 not null,
    description       text                                                                                         null,
    client_company_id int                                                                                          null,
    clientName        varchar(100)                                                                                 null,
    startDate         date                                                                                         null,
    endDate           date                                                                                         null,
    status            enum ('Pending', 'InProgress', 'Completed', 'OnHold', 'Cancelled') default 'Pending'         null,
    budget            double                                                                                       null,
    billing_rate      decimal(10, 2)                                                     default 0.00              not null,
    totalCost         double                                                                                       null,
    totalProfit       double                                                                                       null,
    createdAt         datetime                                                           default CURRENT_TIMESTAMP null,
    updatedAt         datetime                                                           default CURRENT_TIMESTAMP null on update CURRENT_TIMESTAMP,
    constraint projects_ibfk_1
        foreign key (client_company_id) references companies (companyID)
            on delete set null
);

CREATE TABLE jobs
(
    jobID         INT          NOT NULL AUTO_INCREMENT PRIMARY KEY,
    title         VARCHAR(100) NOT NULL,
    description   TEXT,
    address       VARCHAR(255),
    projectID     INT,
    date          DATE,
    jobStatus     VARCHAR(20),
    safetySheet   VARCHAR(255),
    plan          VARCHAR(255),
    is_approved   TINYINT(1),
    latitude      DECIMAL(10, 6),
    longitude     DECIMAL(10, 6),
    dates         JSON,
    startTime     TIME         NULL,
    siteAllowance DECIMAL(10, 2),
    createdAt     DATETIME DEFAULT CURRENT_TIMESTAMP,
    updatedAt     DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (projectID) REFERENCES projects (projectID) ON DELETE SET NULL
);

CREATE TABLE safety_sheets
(
    safetySheetID INT          NOT NULL AUTO_INCREMENT PRIMARY KEY,
    jobID         INT          NOT NULL,
    userID        INT          NOT NULL,
    fileName      VARCHAR(255) NOT NULL,
    filePath      VARCHAR(255) NOT NULL,
    uploadDate    DATETIME     NOT NULL,
    createdAt     DATETIME DEFAULT CURRENT_TIMESTAMP,
    updatedAt     DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (jobID) REFERENCES jobs (jobID) ON DELETE CASCADE,
    FOREIGN KEY (userID) REFERENCES users (userID) ON DELETE CASCADE
);

CREATE TABLE chatgroups
(
    groupID INT          NOT NULL AUTO_INCREMENT PRIMARY KEY,
    jobID   INT          NOT NULL,
    name    VARCHAR(100) NOT NULL,
    FOREIGN KEY (jobID) REFERENCES jobs (jobID) ON DELETE CASCADE
);

CREATE TABLE messages
(
    messageID INT          NOT NULL AUTO_INCREMENT PRIMARY KEY,
    groupID   INT          NOT NULL,
    senderID  INT          NOT NULL,
    content   TEXT         NOT NULL,
    image_url VARCHAR(255) NULL,
    location  VARCHAR(255) NULL DEFAULT NULL,
    timestamp DATETIME          DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (groupID) REFERENCES chatgroups (groupID) ON DELETE CASCADE,
    FOREIGN KEY (senderID) REFERENCES users (userID) ON DELETE CASCADE
);

CREATE TABLE message_read_status
(
    readStatusID INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    messageID    INT NOT NULL,
    userID       INT NOT NULL,
    readAt       DATETIME DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_read (messageID, userID),
    FOREIGN KEY (messageID) REFERENCES messages (messageID) ON DELETE CASCADE,
    FOREIGN KEY (userID) REFERENCES users (userID) ON DELETE CASCADE
);

CREATE TABLE notifications
(
    notificationID INT  NOT NULL AUTO_INCREMENT PRIMARY KEY,
    userID         INT  NOT NULL,
    message        TEXT NOT NULL,
    type           VARCHAR(50),
    targetPage     VARCHAR(255),
    isRead         TINYINT(1) DEFAULT 0,
    createdAt      DATETIME   DEFAULT CURRENT_TIMESTAMP,
    updatedAt      DATETIME   DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (userID) REFERENCES users (userID) ON DELETE CASCADE
);

CREATE TABLE timesheets
(
    timesheetID                       INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    userID                            INT NOT NULL,
    jobID                             INT NULL,
    total_regular_hours               DECIMAL(5, 2),
    total_overtime_1_5_hours          DECIMAL(5, 2),
    total_overtime_2_0_hours          DECIMAL(5, 2),
    total_travel_time_hours           DECIMAL(5, 2),
    total_parking_cost                DECIMAL(7, 2),
    status                            ENUM ('Draft','Submitted','Approved','Rejected','ProcessedForPayroll','ProcessedForPO') DEFAULT 'Draft',
    approved_by_userID                INT,
    approved_at                       DATETIME,
    rejection_reason                  TEXT,
    total_other_reimbursable_expenses DECIMAL(7, 2),
    roster_dayoff                     DECIMAL(5, 2),
    annual_leave                      DECIMAL(5, 2),
    sick_leave                        DECIMAL(5, 2),
    school                            DECIMAL(5, 2),
    public_holiday                    DECIMAL(5, 2),
    total_shift_allowance_30_hours    DECIMAL(7, 2),
    total_shift_allowance_100_hours   DECIMAL(7, 2),
    total_daily_travel_allowance      DECIMAL(7, 2),
    total_meal_allowance              DECIMAL(7, 2),
    total_travel_kilometers           DECIMAL(7, 2),
    total_site_allowance_1            DECIMAL(7, 2),
    total_site_allowance_2            DECIMAL(7, 2),
    createdAt                         DATETIME                                                                                DEFAULT CURRENT_TIMESTAMP,
    updatedAt                         DATETIME                                                                                DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (userID) REFERENCES users (userID) ON DELETE CASCADE,
    FOREIGN KEY (jobID) REFERENCES jobs (jobID) ON DELETE SET NULL,
    FOREIGN KEY (approved_by_userID) REFERENCES users (userID) ON DELETE SET NULL
);

CREATE TABLE timesheet_items
(
    itemID                      INT  NOT NULL AUTO_INCREMENT PRIMARY KEY,
    timesheetID                 INT  NOT NULL,
    jobID                       INT  NULL,
    work_date                   DATE NOT NULL,
    duplicate_id                VARCHAR(50),
    regular_hours               DECIMAL(5, 2),
    overtime_1_5_hours          DECIMAL(5, 2),
    overtime_2_0_hours          DECIMAL(5, 2),
    travel_time_hours           DECIMAL(5, 2),
    parking_cost                DECIMAL(7, 2),
    other_reimbursable_expenses DECIMAL(10, 2),
    parking_receipt_path        VARCHAR(255) DEFAULT NULL,
    other_expense_receipt_path  VARCHAR(255) DEFAULT NULL,
    roster_dayoff               DECIMAL(5, 2),
    annual_leave                DECIMAL(5, 2),
    sick_leave                  DECIMAL(5, 2),
    school                      DECIMAL(5, 2),
    public_holiday              DECIMAL(5, 2),
    shift_allowance_30_hours    DECIMAL(7, 2),
    shift_allowance_100_hours   DECIMAL(7, 2),
    daily_travel_allowance      DECIMAL(7, 2),
    meal_allowance              DECIMAL(7, 2),
    travel_kilometers           DECIMAL(7, 2),
    site_allowance_1            DECIMAL(7, 2),
    site_allowance_2            DECIMAL(7, 2),
    createdAt                   DATETIME DEFAULT CURRENT_TIMESTAMP,
    updatedAt                   DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (timesheetID) REFERENCES timesheets (timesheetID) ON DELETE CASCADE,
    FOREIGN KEY (jobID) REFERENCES jobs (jobID) ON DELETE SET NULL
);

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS job_assignments;
CREATE TABLE job_assignments
(
    assignmentID INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    jobID  INT NOT NULL,
    userID INT NOT NULL,
    startTime DATETIME NOT NULL,
    endTime   DATETIME NOT NULL,
    PRIMARY KEY (jobID, userID),
    FOREIGN KEY (jobID) REFERENCES jobs (jobID) ON DELETE CASCADE,
    FOREIGN KEY (userID) REFERENCES users (userID) ON DELETE CASCADE
);
SET FOREIGN_KEY_CHECKS = 1;



ALTER TABLE job_assignments
    DROP PRIMARY KEY,
    ADD COLUMN assignmentID INT AUTO_INCREMENT PRIMARY KEY,
    ADD UNIQUE (jobID, userID, startTime);


CREATE TABLE user_documents
(
    documentID                               INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    userID                                   INT NOT NULL,
    odometer_image                           VARCHAR(255),
    license_front_image                      VARCHAR(255),
    license_back_image                       VARCHAR(255),
    service_sticker_image                    VARCHAR(255),
    front_external_image                     VARCHAR(255),
    rear_external_image                      VARCHAR(255),
    drivers_side_external_image              VARCHAR(255),
    passenger_side_external_image            VARCHAR(255),
    cabin_internal_image                     VARCHAR(255),
    cargo_area_rear_internal_image           VARCHAR(255),
    cargo_area_driver_side_internal_image    VARCHAR(255),
    cargo_area_passenger_side_internal_image VARCHAR(255),
    notes                                    TEXT,
    expiry_date                              DATE,
    is_visible                               TINYINT(1) DEFAULT 1,
    uploaded_at                              DATETIME   DEFAULT CURRENT_TIMESTAMP,
    updated_at                               DATETIME   DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (userID) REFERENCES users (userID) ON DELETE CASCADE
);

CREATE TABLE systemlog
(
    LogID          BIGINT       NOT NULL AUTO_INCREMENT PRIMARY KEY,
    TableName      VARCHAR(128) NOT NULL,
    Operation      VARCHAR(20)  NOT NULL,
    RecordID       VARCHAR(255) NOT NULL,
    OldData        TEXT,
    NewData        TEXT,
    UserName       VARCHAR(128) NOT NULL,
    UserFullName   VARCHAR(512) DEFAULT NULL,
    LogDateTime    DATETIME     DEFAULT CURRENT_TIMESTAMP,
    AdditionalInfo VARCHAR(255) DEFAULT NULL
);

CREATE TABLE password_resets
(
    id         INT          NOT NULL AUTO_INCREMENT PRIMARY KEY,
    user_id    INT          NOT NULL,
    token      VARCHAR(255) NOT NULL UNIQUE,
    expires_at DATETIME     NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users (userID) ON DELETE CASCADE
);

CREATE TABLE client_data
(
    id            INT AUTO_INCREMENT PRIMARY KEY,
    client_id     VARCHAR(255) NOT NULL,
    client_secret VARCHAR(255) NOT NULL,
    created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE token_storage
(
    id                 INT AUTO_INCREMENT PRIMARY KEY,
    id_token           TEXT,
    access_token       TEXT         NULL,
    refresh_token      TEXT,
    expires_in_seconds INT,
    xero_tenant_id     VARCHAR(255) NULL,
    state              TEXT,
    csrf_token         VARCHAR(255),
    created_at         TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE invoices
(
    invoice_id        INT            NOT NULL AUTO_INCREMENT PRIMARY KEY,
    client_company_id INT            NOT NULL,
    invoice_number    VARCHAR(50)    NOT NULL UNIQUE,
    invoice_date      DATE           NOT NULL,
    due_date          DATE           NOT NULL,
    reference         TEXT           NULL,
    status            ENUM ('DRAFT', 'ISSUED', 'SENT_TO_XERO', 'PAID') DEFAULT 'DRAFT',
    subtotal          DECIMAL(10, 2) NOT NULL                          DEFAULT 0.00,
    gst_amount        DECIMAL(10, 2) NOT NULL                          DEFAULT 0.00,
    total_amount      DECIMAL(10, 2) NOT NULL                          DEFAULT 0.00,
    xero_invoice_id   VARCHAR(255)   NULL,
    created_at        DATETIME                                         DEFAULT CURRENT_TIMESTAMP,
    updated_at        DATETIME                                         DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (client_company_id) REFERENCES companies (companyID) ON DELETE CASCADE
);

CREATE TABLE invoice_items
(
    invoice_item_id INT            NOT NULL AUTO_INCREMENT PRIMARY KEY,
    invoice_id      INT            NOT NULL,
    job_id          INT            NULL,
    job_expense_id  INT            NULL,
    description     TEXT           NOT NULL,
    quantity        DECIMAL(10, 2) NOT NULL,
    unit_price      DECIMAL(10, 2) NOT NULL,
    amount          DECIMAL(10, 2) NOT NULL,
    is_xero_linked  BOOLEAN DEFAULT FALSE,
    FOREIGN KEY (invoice_id) REFERENCES invoices (invoice_id) ON DELETE CASCADE,
    FOREIGN KEY (job_id) REFERENCES jobs (jobID) ON DELETE SET NULL
    -- FOREIGN KEY (job_expense_id) REFERENCES job_expenses (job_expense_id) ON DELETE SET NULL -- This FK will be added after job_expenses is defined
);

CREATE TABLE payrates
(
    rateID             INT            NOT NULL AUTO_INCREMENT PRIMARY KEY,
    userID             INT            NOT NULL,
    rateType           ENUM (
        'BaseHourly',
        'Overtime1.5x',
        'Overtime2.0x',
        'Travel',
        'Allowance',
        'Shift'
        )                             NOT NULL,
    rateAmount         DECIMAL(10, 2) NOT NULL,
    effectiveStartDate DATE           NOT NULL,
    effectiveEndDate   DATE     DEFAULT NULL,
    createdAt          DATETIME DEFAULT CURRENT_TIMESTAMP,
    updatedAt          DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (userID) REFERENCES users (userID) ON DELETE CASCADE,
    INDEX idx_user_rate_lookup (userID, rateType, effectiveStartDate, effectiveEndDate)
);

ALTER TABLE payrates
    MODIFY COLUMN rateType ENUM(
        'BaseHourly',
        'Overtime1.5x',
        'Overtime2.0x',
        'Travel',
        'Allowance',
        'Shift',
        'ShiftAllowance30',
        'ShiftAllowance100'
        ) NOT NULL;

UPDATE payrates
SET effectiveEndDate = CURDATE()
WHERE userID = 1
  AND rateType = 'ShiftAllowance'
  AND effectiveStartDate <= CURDATE()
  AND (effectiveEndDate IS NULL OR effectiveEndDate >= CURDATE());

ALTER TABLE payrates
    MODIFY COLUMN rateType ENUM(
        'BaseHourly',
        'Overtime1.5x',
        'Overtime2.0x',
        'Travel',
        'Allowance',
        'Shift',
        'ShiftAllowance30',
        'ShiftAllowance100',
        'ShiftAllowance'
        ) NOT NULL;

CREATE TABLE fixed_rates
(
    rateID          INT            NOT NULL AUTO_INCREMENT PRIMARY KEY,
    rateType        ENUM ('MealAllowance', 'TravelKilometres') NOT NULL,
    rateAmount      DECIMAL(10, 2) NOT NULL,
    effectiveStartDate DATE       NOT NULL,
    effectiveEndDate   DATE     DEFAULT NULL,
    createdAt       DATETIME DEFAULT CURRENT_TIMESTAMP,
    updatedAt       DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY unique_rate (rateType, effectiveStartDate, effectiveEndDate)
);

CREATE TABLE pay_runs
(
    pay_run_id        INT AUTO_INCREMENT PRIMARY KEY,
    period_start_date DATE         NOT NULL,
    period_end_date   DATE         NOT NULL,
    payment_date      DATE         NOT NULL,
    status            ENUM ('DRAFT', 'PROCESSED_LOCALLY', 'SENT_TO_XERO', 'COMPLETED', 'ERROR') DEFAULT 'DRAFT',
    processed_at      DATETIME                                                                  DEFAULT CURRENT_TIMESTAMP,
    xero_pay_run_id   VARCHAR(255) NULL
);

CREATE TABLE payslips
(
    payslip_id      INT AUTO_INCREMENT PRIMARY KEY,
    pay_run_id      INT          NOT NULL,
    timesheetID     INT          NOT NULL UNIQUE,
    employee_id     INT          NOT NULL,
    gross_amount    DECIMAL(10, 2)              DEFAULT 0.00,
    status          ENUM ('GENERATED', 'ERROR') DEFAULT 'GENERATED',
    xero_payslip_id VARCHAR(255) NULL,
    FOREIGN KEY (pay_run_id) REFERENCES pay_runs (pay_run_id) ON DELETE CASCADE,
    FOREIGN KEY (timesheetID) REFERENCES timesheets (timesheetID),
    FOREIGN KEY (employee_id) REFERENCES users (userID)
);

CREATE TABLE payslip_lines
(
    payslip_line_id  INT AUTO_INCREMENT PRIMARY KEY,
    payslip_id       INT            NOT NULL,
    line_description VARCHAR(100)   NOT NULL,
    hours            DECIMAL(10, 2) NOT NULL,
    rate_applied     DECIMAL(10, 2) NOT NULL,
    amount           DECIMAL(10, 2) NOT NULL,
    is_deleted       TINYINT(1)     NOT NULL DEFAULT 0,
    deleted_by       INT                     NULL,
    deleted_at       DATETIME                NULL,
    FOREIGN KEY (payslip_id) REFERENCES payslips (payslip_id) ON DELETE CASCADE
);

CREATE TABLE purchase_orders
(
    purchase_order_id      INT AUTO_INCREMENT PRIMARY KEY,
    company_id             INT            NOT NULL,
    po_number              VARCHAR(50)    NOT NULL UNIQUE,
    po_date                DATE           NOT NULL,
    status                 ENUM ('DRAFT', 'ISSUED', 'SENT_TO_XERO', 'PAID') DEFAULT 'DRAFT',
    subtotal               DECIMAL(10, 2) NOT NULL                          DEFAULT 0.00,
    gst_amount             DECIMAL(10, 2) NOT NULL                          DEFAULT 0.00,
    total_amount           DECIMAL(10, 2) NOT NULL                          DEFAULT 0.00,
    xero_purchase_order_id VARCHAR(255)   NULL,
    created_at             DATETIME                                         DEFAULT CURRENT_TIMESTAMP,
    updated_at             DATETIME                                         DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (company_id) REFERENCES companies (companyID) ON DELETE CASCADE
);

CREATE TABLE purchase_order_items
(
    po_item_id        INT AUTO_INCREMENT PRIMARY KEY,
    purchase_order_id INT            NOT NULL,
    timesheet_id      INT            NULL,
    item_code         VARCHAR(100)   NULL,
    description       TEXT           NOT NULL,
    quantity          DECIMAL(10, 2) NOT NULL,
    unit_price        DECIMAL(10, 2) NOT NULL,
    gst_rate          DECIMAL(5, 2)  NOT NULL DEFAULT 10.00,
    amount            DECIMAL(10, 2) NOT NULL,
    FOREIGN KEY (purchase_order_id) REFERENCES purchase_orders (purchase_order_id) ON DELETE CASCADE,
    FOREIGN KEY (timesheet_id) REFERENCES timesheets (timesheetID) ON DELETE SET NULL
);

CREATE TABLE job_expenses
(
    job_expense_id         INT AUTO_INCREMENT PRIMARY KEY,
    job_id                 INT            NOT NULL,
    description            VARCHAR(255)   NOT NULL,
    amount                 DECIMAL(10, 2) NOT NULL,
    expense_date           DATE           NOT NULL,
    user_id                INT,
    linked_invoice_item_id INT            NULL,
    linked_file_path       VARCHAR(255)   NULL,
    created_at             TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at             TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (job_id) REFERENCES jobs (jobID) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users (userID) ON DELETE SET NULL
    -- FOREIGN KEY (linked_invoice_item_id) REFERENCES invoice_items (invoice_item_id) ON DELETE SET NULL -- This FK will be added after invoice_items is fully defined.
);

ALTER TABLE invoice_items
    ADD CONSTRAINT fk_invoice_items_job_expenses
        FOREIGN KEY (job_expense_id) REFERENCES job_expenses (job_expense_id) ON DELETE SET NULL;

ALTER TABLE job_expenses
    ADD CONSTRAINT fk_job_expenses_invoice_items
        FOREIGN KEY (linked_invoice_item_id) REFERENCES invoice_items (invoice_item_id) ON DELETE SET NULL;

CREATE TABLE email_settings
(
    id                      INT AUTO_INCREMENT PRIMARY KEY,
    smtp_username           VARCHAR(255) NOT NULL,
    smtp_password           VARCHAR(255) NOT NULL,
    from_email              VARCHAR(255) NOT NULL,
    client_compliance_email VARCHAR(255) NOT NULL,
    smtp_host               VARCHAR(255) NOT NULL DEFAULT 'smtp.gmail.com',
    smtp_port               INT          NOT NULL DEFAULT 587,
    smtp_from_name          VARCHAR(255) NOT NULL DEFAULT 'Tech Smart Systems',
    updated_at              TIMESTAMP             DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);


-- --- DEMO USERS ---
-- Password for all users: $2y$10$bH/1iuJodUZMrPqO0GjVYOqsih6XKzsEz5J6loyyEzQshtVxen/IG

SET FOREIGN_KEY_CHECKS = 0;
TRUNCATE TABLE users;
INSERT INTO users (first_name, last_name, email, phone, role, password, status, last_login, createdAt, updatedAt)
VALUES ('Admin', 'One', 'pavithrahatsin@gmail.com', '0400111222', 'Admin',
        '$2y$10$bH/1iuJodUZMrPqO0GjVYOqsih6XKzsEz5J6loyyEzQshtVxen/IG', 'Active', NOW(), NOW(), NOW()),
       ('Jessica', 'Green', 'jessica.green@example.com', '0411111222', 'DirectEmployee',
        '$2y$10$bH/1iuJodUZMrPqO0GjVYOqsih6XKzsEz5J6loyyEzQshtVxen/IG', 'Active', NOW(), NOW(), NOW()),
       ('Michael', 'Brown', 'michael.brown@example.com', '0411333444', 'DirectEmployee',
        '$2y$10$bH/1iuJodUZMrPqO0GjVYOqsih6XKzsEz5J6loyyEzQshtVxen/IG', 'Active', NOW(), NOW(), NOW()),
       ('Chloe', 'Davis', 'chloe.davis@example.com', '0411555666', 'DirectEmployee',
        '$2y$10$bH/1iuJodUZMrPqO0GjVYOqsih6XKzsEz5J6loyyEzQshtVxen/IG', 'Active', NOW(), NOW(), NOW()),
       ('Ryan', 'Wilson', 'ryan.wilson@example.com', '0411777888', 'DirectEmployee',
        '$2y$10$bH/1iuJodUZMrPqO0GjVYOqsih6XKzsEz5J6loyyEzQshtVxen/IG', 'Active', NOW(), NOW(), NOW()),
       ('Olivia', 'Taylor', 'olivia.taylor@example.com', '0411999000', 'DirectEmployee',
        '$2y$10$bH/1iuJodUZMrPqO0GjVYOqsih6XKzsEz5J6loyyEzQshtVxen/IG', 'Active', NOW(), NOW(), NOW()),
       ('Mia', 'Lewis', 'mia.lewis@example.com', '0422111222', 'SubEmployee',
        '$2y$10$bH/1iuJodUZMrPqO0GjVYOqsih6XKzsEz5J6loyyEzQshtVxen/IG', 'Active', NOW(), NOW(), NOW()),
       ('Daniel', 'Wright', 'daniel.wright@example.com', '0422333444', 'SubEmployee',
        '$2y$10$bH/1iuJodUZMrPqO0GjVYOqsih6XKzsEz5J6loyyEzQshtVxen/IG', 'Active', NOW(), NOW(), NOW()),
       ('Ruby', 'Jones', 'ruby.jones@example.com', '0422555666', 'SubEmployee',
        '$2y$10$bH/1iuJodUZMrPqO0GjVYOqsih6XKzsEz5J6loyyEzQshtVxen/IG', 'Active', NOW(), NOW(), NOW()),
       ('Harry', 'Smith', 'harry.smith@example.com', '0422777888', 'SubEmployee',
        '$2y$10$bH/1iuJodUZMrPqO0GjVYOqsih6XKzsEz5J6loyyEzQshtVxen/IG', 'Active', NOW(), NOW(), NOW()),
       ('Isla', 'Williams', 'isla.williams@example.com', '0422999000', 'SubEmployee',
        '$2y$10$bH/1iuJodUZMrPqO0GjVYOqsih6XKzsEz5J6loyyEzQshtVxen/IG', 'Active', NOW(), NOW(), NOW()),
       ('Ben', 'Carter', 'ben.carter@example.com', '0433111222', 'Subcontractor',
        '$2y$10$bH/1iuJodUZMrPqO0GjVYOqsih6XKzsEz5J6loyyEzQshtVxen/IG', 'Active', NOW(), NOW(), NOW()),
       ('Amy', 'Roberts', 'amy.roberts@example.com', '0433333444', 'Subcontractor',
        '$2y$10$bH/1iuJodUZMrPqO0GjVYOqsih6XKzsEz5J6loyyEzQshtVxen/IG', 'Active', NOW(), NOW(), NOW()),
       ('Chris', 'Evans', 'chris.evans@example.com', '0433555666', 'Subcontractor',
        '$2y$10$bH/1iuJodUZMrPqO0GjVYOqsih6XKzsEz5J6loyyEzQshtVxen/IG', 'Active', NOW(), NOW(), NOW()),
       ('Sam', 'Johnson', 'sam.johnson@example.com', '0444111222', 'LabourEmployee',
        '$2y$10$bH/1iuJodUZMrPqO0GjVYOqsih6XKzsEz5J6loyyEzQshtVxen/IG', 'Active', NOW(), NOW(), NOW()),
       ('Lily', 'Walker', 'lily.walker@example.com', '0444333444', 'LabourEmployee',
        '$2y$10$bH/1iuJodUZMrPqO0GjVYOqsih6XKzsEz5J6loyyEzQshtVxen/IG', 'Active', NOW(), NOW(), NOW()),
       ('Tom', 'Green', 'tom.green@example.com', '0444555666', 'LabourEmployee',
        '$2y$10$bH/1iuJodUZMrPqO0GjVYOqsih6XKzsEz5J6loyyEzQshtVxen/IG', 'Active', NOW(), NOW(), NOW()),
       ('Ava', 'White', 'ava.white@example.com', '0444777888', 'LabourEmployee',
        '$2y$10$bH/1iuJodUZMrPqO0GjVYOqsih6XKzsEz5J6loyyEzQshtVxen/IG', 'Active', NOW(), NOW(), NOW()),
       ('Max', 'Brown', 'max.brown@example.com', '0444999000', 'LabourEmployee',
        '$2y$10$bH/1iuJodUZMrPqO0GjVYOqsih6XKzsEz5J6loyyEzQshtVxen/IG', 'Active', NOW(), NOW(), NOW());

SET FOREIGN_KEY_CHECKS = 1;



USE TSS;

-- --- INSERT CLIENT COMPANIES ---
INSERT INTO companies (name, address_street, address_city, address_state, address_postal_code, address_country, email,
                       phone, company_type, abn_acn, status, subcontractorID, xero_contact_id, createdAt, updatedAt)
VALUES ('Tech Smart Systems Australia', '123 Tech Drive', 'Sydney', 'NSW', '2000', 'Australia', 'info@techsmart.com.au',
        '0280001111', 'Client', '12345678901', 'Active', NULL, NULL, NOW(), NOW()),
       ('Coastal Developments Pty Ltd', '45 Beach Road', 'Gold Coast', 'QLD', '4217', 'Australia',
        'contact@coastaldev.com.au', '0755001122', 'Client', '98765432109', 'Active', NULL, NULL, NOW(), NOW()),
       ('Outback Resources Group', '78 Desert Way', 'Alice Springs', 'NT', '0870', 'Australia',
        'admin@outbackres.com.au', '0889003344', 'Client', '11223344556', 'Active', NULL, NULL, NOW(), NOW()),
       ('Harbourfront Logistics', '90 Dockside Cres', 'Fremantle', 'WA', '6160', 'Australia',
        'logistics@harbourfront.com.au', '0894005566', 'Client', '66778899001', 'Active', NULL, NULL, NOW(), NOW());

-- --- INSERT SUBCONTRACTOR COMPANIES ---

INSERT INTO companies (name, address_street, address_city, address_state, address_postal_code, address_country, email,
                       phone, company_type, abn_acn, status, subcontractorID, xero_contact_id, createdAt, updatedAt)
VALUES ('Blue Gum Electrical Services', '1 Gumtree Lane', 'Brisbane', 'QLD', '4000', 'Australia',
        'admin@bluegumelec.com.au', '0730001010', 'Subcontractor', '22334455667', 'Active', 12, NULL, NOW(), NOW()),
       ('Red Earth Plumbing Solutions', '88 Red Rock Rd', 'Perth', 'WA', '6000', 'Australia',
        'info@redearthplumb.com.au', '0860002020', 'Subcontractor', '33445566778', 'Active', 13, NULL, NOW(), NOW());

-- --- INSERT LABOUR HIRE COMPANIES ---
INSERT INTO companies (name, address_street, address_city, address_state, address_postal_code, address_country, email,
                       phone, company_type, abn_acn, status, subcontractorID, xero_contact_id, createdAt, updatedAt)
VALUES ('Oz Workforce Solutions', '55 Labour St', 'Melbourne', 'VIC', '3000', 'Australia', 'hire@ozworkforce.com.au',
        '0390003030', 'LabourHireAgency', '44556677889', 'Active', NULL, NULL, NOW(), NOW()),
       ('Southern Cross Labour Hire', '22 Star Ave', 'Adelaide', 'SA', '5000', 'Australia', 'contact@sclh.com.au',
        '0882004040', 'LabourHireAgency', '55667788990', 'Active', NULL, NULL, NOW(), NOW());


INSERT INTO projects (name, description, client_company_id, clientName, startDate, endDate, budget, billing_rate, totalCost, totalProfit, status, createdAt, updatedAt) VALUE
                        ('Gold Coast Residential Tower CCTV System Upgrade', 'Comprehensive upgrade and installation of a new IP-based CCTV surveillance system across all levels and common areas of a residential tower, including network integration and cloud monitoring setup.', 2, 'Coastal Developments Pty Ltd', '2024-03-15', '2025-02-28', 185000.00, 120.00, 0.00, 0.00, 'Pending', NOW(), NOW());



INSERT INTO jobs (title, description, address, projectID, date, jobStatus, safetySheet, plan, is_approved, latitude, longitude, dates, startTime, siteAllowance, createdAt, updatedAt) VALUES
('Initial Site Survey & System Design', 'Detailed site assessment, camera placement planning, cable routing, and final system architecture design for optimal coverage.', '123 Main Beach Rd, Surfers Paradise, QLD 4217, Australia', 1, '2025-08-01', 'Pending', 'safety_sheets/cctv_survey_safety.pdf', 'plans/cctv_design_plan.pdf', 1, -28.000000, 153.431000, JSON_ARRAY('2025-08-01', '2025-08-02'), '09:00:00', 30.00, NOW(), NOW()),
('Camera Install & Cabling - Levels 1-5', 'Physical installation of CCTV cameras and running network cabling on levels 1 to 5, including conduit work.', '123 Main Beach Rd, Surfers Paradise, QLD 4217, Australia', 1, '2025-08-05', 'Pending', 'safety_sheets/cctv_install_safety.pdf', 'plans/cctv_install_plan.pdf', 1, -28.000100, 153.431100, JSON_ARRAY('2025-08-05', '2025-08-06', '2025-08-07'), '07:30:00', 40.00, NOW(), NOW()),
('NVR/Server Room Setup & Configuration', 'Installation of Network Video Recorders (NVRs), server racks, power distribution, and initial network configuration.', '123 Main Beach Rd, Surfers Paradise, QLD 4217, Australia', 1, '2025-08-08', 'Pending', 'safety_sheets/nvr_setup_safety.pdf', 'plans/nvr_rack_diagram.pdf', 1, -28.000200, 153.431200, JSON_ARRAY('2025-08-08', '2025-08-09'), '08:00:00', 50.00, NOW(), NOW()),
('CCTV Software Integration & System Testing', 'Integration of all cameras with the NVRs, software configuration, motion detection setup, and comprehensive system testing.', '123 Main Beach Rd, Surfers Paradise, QLD 4217, Australia', 1, '2025-08-12', 'Pending', 'safety_sheets/software_test_safety.pdf', 'plans/cctv_testing_protocol.pdf', 0, -28.000300, 153.431300, JSON_ARRAY('2025-08-12', '2025-08-13'), '09:00:00', 30.00, NOW(), NOW()),
('Client Training & System Handover', 'Training for client staff on system operation, monitoring, footage retrieval, and final documentation handover.', '123 Main Beach Rd, Surfers Paradise, QLD 4217, Australia', 1, '2025-08-15', 'Pending', 'safety_sheets/training_safety.pdf', 'plans/cctv_user_manual.pdf', 1, -28.000400, 153.431400, JSON_ARRAY('2025-08-15'), '10:00:00', 20.00, NOW(), NOW());



SET FOREIGN_KEY_CHECKS = 0;
UPDATE  timesheets set status = 'Submitted' where status = 'ProcessedForPO' OR status = 'ProcessedForPayroll' or status = 'Approved' or status='rejected';
TRUNCATE TABLE purchase_order_items;
TRUNCATE TABLE purchase_orders;
TRUNCATE TABLE pay_runs;
TRUNCATE TABLE payslips;
TRUNCATE TABLE payslip_lines;



SET  FOREIGN_KEY_CHECKS = 1;

CREATE TABLE jobs
(
    jobID            INT          NOT NULL AUTO_INCREMENT PRIMARY KEY,
    title            VARCHAR(100) NOT NULL,
    description      TEXT,
    address          VARCHAR(255),
    projectID        INT,
    date             DATE,
    jobStatus        VARCHAR(20),
    expectedJobHours DECIMAL(5,2),   -- 👈 new column
    safetySheet      VARCHAR(255),
    plan             VARCHAR(255),
    is_approved      TINYINT(1),
    latitude         DECIMAL(10, 6),
    longitude        DECIMAL(10, 6),
    dates            JSON,
    startTime        TIME         NULL,
    siteAllowance    DECIMAL(10, 2),
    createdAt        DATETIME DEFAULT CURRENT_TIMESTAMP,
    updatedAt        DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (projectID) REFERENCES projects (projectID) ON DELETE SET NULL
);

ALTER TABLE jobs
    ADD COLUMN expectedJobHours DECIMAL(5,2) AFTER jobStatus;

CREATE TABLE IF NOT EXISTS external_settings (
                                                 id INT AUTO_INCREMENT PRIMARY KEY,
                                                 google_maps_api_key VARCHAR(255) NOT NULL,
                                                 updated_at DATETIME NOT NULL,
                                                 UNIQUE KEY unique_settings (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

ALTER TABLE payslips MODIFY timesheetID INT NULL;

CREATE TABLE IF NOT EXISTS external_settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    google_maps_api_key VARCHAR(255) NOT NULL,
    updated_at DATETIME NOT NULL,
    UNIQUE KEY unique_settings (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


CREATE TABLE settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    type ENUM('email_settings', 'client_data', 'external_settings') NOT NULL,
    `values` JSON NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY unique_type (type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;



ALTER TABLE jobs
ADD COLUMN expectedJobHours DECIMAL(5,2) AFTER jobStatus;


CREATE TABLE po_timesheet_link (
                                   link_id INT AUTO_INCREMENT PRIMARY KEY,
                                   purchase_order_id INT NOT NULL,
                                   timesheet_id INT NOT NULL,
                                   FOREIGN KEY (purchase_order_id) REFERENCES purchase_orders (purchase_order_id) ON DELETE CASCADE,
                                   FOREIGN KEY (timesheet_id) REFERENCES timesheets (timesheetID) ON DELETE CASCADE,
                                   UNIQUE KEY unique_po_timesheet (purchase_order_id, timesheet_id)
);

ALTER TABLE users
    ADD COLUMN vehicle_compliance BOOLEAN DEFAULT 0;


ALTER TABLE `timesheets` ADD `week_start_date` DATE NULL AFTER `jobID`;

ALTER TABLE jobs
    ADD COLUMN dynamic_attachments JSON DEFAULT NULL;

ALTER TABLE jobs
    ADD COLUMN attachments JSON DEFAULT NULL;


CREATE TABLE payrun_timesheet_link (
                                       link_id INT AUTO_INCREMENT PRIMARY KEY,
                                       pay_run_id INT NOT NULL,
                                       timesheet_id INT NOT NULL,
                                       FOREIGN KEY (pay_run_id) REFERENCES pay_runs (pay_run_id) ON DELETE CASCADE,
                                       FOREIGN KEY (timesheet_id) REFERENCES timesheets (timesheetID) ON DELETE CASCADE,
                                       UNIQUE KEY unique_payrun_timesheet (pay_run_id, timesheet_id)
);

ALTER TABLE payslips DROP FOREIGN KEY `payslips_ibfk_2`;
ALTER TABLE payslips DROP COLUMN timesheetID;
ALTER TABLE jobs DROP COLUMN expectedJobHours;



CREATE TABLE required_certificates
(
    requiredCertificateID INT          NOT NULL AUTO_INCREMENT PRIMARY KEY,
    name                  VARCHAR(100) NOT NULL UNIQUE,
    isActive              BOOLEAN      DEFAULT TRUE,
    createdAt             DATETIME     DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE user_required_certificates
(
    userID                INT NOT NULL,
    requiredCertificateID INT NOT NULL,
    assignedAt            DATETIME DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (userID, requiredCertificateID),
    FOREIGN KEY (userID) REFERENCES users (userID) ON DELETE CASCADE,
    FOREIGN KEY (requiredCertificateID) REFERENCES required_certificates (requiredCertificateID) ON DELETE CASCADE
);

CREATE TABLE user_required_certificate_uploads
(
    uploadID              INT          NOT NULL AUTO_INCREMENT PRIMARY KEY,
    userID                INT          NOT NULL,
    requiredCertificateID INT          NOT NULL,
    issueDate             DATE         NOT NULL,
    expiryDate            DATE         NULL,
    certificateImage      VARCHAR(255) NOT NULL,
    uploadedAt            DATETIME     DEFAULT CURRENT_TIMESTAMP,
    updatedAt             DATETIME     DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (userID) REFERENCES users (userID) ON DELETE CASCADE,
    FOREIGN KEY (requiredCertificateID) REFERENCES required_certificates (requiredCertificateID) ON DELETE CASCADE,
    UNIQUE KEY unique_user_certificate (userID, requiredCertificateID)
);

ALTER TABLE messages
    ADD COLUMN replyToMessageID INT NULL,
    ADD CONSTRAINT fk_reply_to_message
        FOREIGN KEY (replyToMessageID)
            REFERENCES messages(messageID)
            ON DELETE SET NULL;


INSERT INTO required_certificates (name) VALUES
                                             ('Construction Card - Work Safe'),
                                             ('Licence to Perform High Risk Work'),
                                             ('Working At Heights'),
                                             ('Yellow Card EWP'),
                                             ('Cabling Registration'),
                                             ('Security Licence'),
                                             ('Vic Drivers Licence'),
                                             ('Working With Children Check'),
                                             ('CBUS'),
                                             ('Protect'),
                                             ('Co Invest'),
                                             ('Vic Pol Contractor'),
                                             ('Public Liability'),
                                             ('Workcover'),
                                             ('Police Check'),
                                             ('Woolworths'),
                                             ('WPCG Accreditation'),
                                             ('Electricians Licence A Class'),
                                             ('REC Registered Electrical Contractor');

ALTER TABLE `users`
    ADD COLUMN `super_admin` VARCHAR(100) NULL DEFAULT NULL AFTER `super`;

ALTER TABLE `projects`
    ADD COLUMN `super_admin` VARCHAR(100) NULL AFTER `client_company_id`;


CREATE TABLE leave_assignments
(
    assignmentID   INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    assignmentType VARCHAR(100) NOT NULL,
    userID         INT NOT NULL,
    startTime      DATETIME NOT NULL,
    endTime        DATETIME NOT NULL,
    FOREIGN KEY (userID) REFERENCES users (userID) ON DELETE CASCADE
);
INSERT INTO required_certificates (name) VALUES
                                             ('Construction Card - Work Safe'),
                                             ('Licence to Perform High Risk Work'),
                                             ('Working At Heights'),
                                             ('Yellow Card EWP'),
                                             ('Cabling Registration'),
                                             ('Security Licence'),
                                             ('Vic Drivers Licence'),
                                             ('Working With Children Check'),
                                             ('CBUS'),
                                             ('Protect'),
                                             ('Co Invest'),
                                             ('Vic Pol Contractor'),
                                             ('Public Liability'),
                                             ('Workcover'),
                                             ('Police Check'),
                                             ('Woolworths'),
                                             ('WPCG Accreditation'),
                                             ('Electricians Licence A Class'),
                                             ('REC Registered Electrical Contractor');



ALTER TABLE `users`
    ADD COLUMN `super_admin` VARCHAR(100) NULL DEFAULT NULL AFTER `super`;

ALTER TABLE `projects`
    ADD COLUMN `super_admin` VARCHAR(100) NULL AFTER `client_company_id`;


CREATE TABLE leave_assignments
(
    assignmentID   INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    assignmentType VARCHAR(100) NOT NULL,
    userID         INT NOT NULL,
    startTime      DATETIME NOT NULL,
    endTime        DATETIME NOT NULL,
    FOREIGN KEY (userID) REFERENCES users (userID) ON DELETE CASCADE
);


-- Migration: extend ENUM to include new Xero* rate types
ALTER TABLE payrates
    MODIFY rateType ENUM(
        'BaseHourly',
        'Overtime1.5x',
        'Overtime2.0x',
        'Travel',
        'Allowance',
        'Shift',
        'ShiftAllowance',
        'ShiftAllowance30',
        'ShiftAllowance100',
        'XeroBaseHourly',
        'XeroOvertime1.5x',
        'XeroTravel',
        'XeroShiftAllowance',
        'XeroOvertime2.0x',
        'XeroShiftAllowance30',
        'XeroShiftAllowance100'
        ) NOT NULL;

ALTER TABLE settings MODIFY COLUMN type ENUM('email_settings', 'client_data', 'external_settings', 'xero_mapping') NOT NULL;

-- Add certificateImageBack column to certificates table
ALTER TABLE certificates
ADD COLUMN certificateImageBack VARCHAR(255);

-- Add certificateImageBack column to user_required_certificate_uploads table
ALTER TABLE user_required_certificate_uploads
ADD COLUMN certificateImageBack VARCHAR(255);

-- Remove 'license_back_image' column from user_documents
ALTER TABLE user_documents
DROP COLUMN license_back_image;

-- Add 'License Back Image' as a required certificate
INSERT INTO required_certificates (name)
VALUES ('License Back Image');

ALTER TABLE timesheet_items
    ADD COLUMN parking_receipt_path VARCHAR(255) NULL AFTER other_reimbursable_expenses,
    ADD COLUMN other_expense_receipt_path VARCHAR(255) NULL AFTER parking_receipt_path;




    ALTER TABLE timesheet_items
    ADD COLUMN job_note TEXT NULL AFTER other_expense_receipt_path;

ALTER TABLE job_assignments
    ADD COLUMN self_assigned TINYINT(1) NOT NULL DEFAULT 0 AFTER endTime;


-- Fix: Data truncated for column 'rateType' when modifying ENUM
-- Assuming the original ENUM was ('MealAllowance', 'TravelAllowance')

SET foreign_key_checks = 0;

-- Step 1: Temporarily add the new value ('TravelKilometres') to the ENUM list.
ALTER TABLE fixed_rates
    MODIFY COLUMN rateType ENUM('MealAllowance', 'TravelAllowance', 'TravelKilometres') NOT NULL;

-- Step 2: Migrate all existing data from the old value to the new value.
SET foreign_key_checks = 0;
UPDATE fixed_rates
SET rateType = 'TravelKilometres'
WHERE rateType = 'TravelAllowance';
SET foreign_key_checks = 1;

-- Step 3: Remove the old value ('TravelAllowance') from the ENUM list.
ALTER TABLE fixed_rates
    MODIFY COLUMN rateType ENUM('MealAllowance', 'TravelKilometres') NOT NULL;

ALTER TABLE invoices
    ADD COLUMN reference VARCHAR(255) NULL AFTER invoice_number;

-- Add new enum value for the settings.type column
ALTER TABLE settings
    MODIFY COLUMN type ENUM(
        'email_settings',
        'client_data',
        'external_settings',
        'xero_mapping',
        'xero_invoice_items'
        ) NOT NULL;

-- Add the Xero Invoice Item name column to store the selected item for each invoice line
ALTER TABLE invoice_items
    ADD COLUMN item_name VARCHAR(255) NULL AFTER description;


#delete allpayruns related to a given timesheet
DELETE prtl
FROM payrun_timesheet_link prtl
JOIN pay_runs pr ON prtl.pay_run_id = pr.pay_run_id
WHERE pr.status IN ('DRAFT', 'PROCESSED_LOCALLY', 'SENT_TO_XERO');



ALTER TABLE purchase_order_items
    ADD COLUMN item_code VARCHAR(100) NULL AFTER timesheet_id;

ALTER TABLE purchase_orders ADD COLUMN po_reference VARCHAR(255) DEFAULT NULL;


ALTER TABLE payslip_lines
    ADD COLUMN is_deleted TINYINT(1) NOT NULL DEFAULT 0 AFTER amount,
    ADD COLUMN deleted_by INT NULL AFTER is_deleted,
    ADD COLUMN deleted_at DATETIME NULL AFTER deleted_by;


ALTER TABLE job_expenses
    ADD COLUMN credit_or_debit ENUM('credit','debit') NOT NULL DEFAULT 'debit' AFTER amount;

SET FOREIGN_KEY_CHECKS = 0;
UPDATE  timesheets set status = 'Submitted' where status = 'ProcessedForPO' OR status = 'ProcessedForPayroll' or status = 'Approved' or status = 'Rejected' or status ='Draft';
TRUNCATE TABLE purchase_order_items;
TRUNCATE TABLE purchase_orders;
TRUNCATE TABLE pay_runs;
TRUNCATE TABLE payslips;
TRUNCATE TABLE payslip_lines;
Truncate Table po_timesheet_link;
TRUNCATE TABLE payrun_timesheet_link;
TRUNCATE TABLE timesheets;
TRUNCATE TABLE timesheet_items;

SET  FOREIGN_KEY_CHECKS = 1;
