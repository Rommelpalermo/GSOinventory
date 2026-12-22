# Web-Based General Services Inventory with E-Notification and Decision Support System for Trimex Colleges Inc.

<div align="center">

**PAMANTASAN NG LUNGSOD NG MUNTINLUPA**  
University Road, NBP Reservations  
Poblacion, Muntinlupa City  
National Capital Region, Philippines, 1776

---

**A CAPSTONE PROJECT**  
Presented to the Faculty of Graduate School  
Pamantasan ng Lungsod ng Muntinlupa  
University Road, NBP Reservations  
Poblacion, Muntinlupa

In Partial Fulfillment of the Requirements for the Degree  
**MASTER IN INFORMATION TECHNOLOGY**

**ROMMEL B. PALERMO**  
June 2023

</div>

---

## TABLE OF CONTENTS

- [CHAPTER 1: INTRODUCTION](#chapter-1-introduction)
  - [Project Context](#project-context)
  - [Purpose and Description](#purpose-and-description)
  - [Objectives of the Study](#objectives-of-the-study)
  - [Scope and Delimitation](#scope-and-delimitation)
  - [Significance of the Study](#significance-of-the-study)
  - [Definition of Terms](#definition-of-terms)
- [CHAPTER 2: REVIEW OF RELATED LITERATURE AND STUDIES](#chapter-2-review-of-related-literature-and-studies)
  - [Conceptual Literature](#conceptual-literature)
  - [Foreign Studies](#foreign-studies)
  - [Local Studies](#local-studies)
  - [Synthesis and Relevance to the Present Study](#synthesis-and-relevance-to-the-present-study)
  - [Conceptual Framework](#conceptual-framework)
- [CHAPTER 3: METHODOLOGY](#chapter-3-methodology)
  - [Research Design](#research-design)
  - [Locale and Respondents of the Study](#locale-and-respondents-of-the-study)
  - [Software Development Methodology](#software-development-methodology)
  - [System Analysis and Design](#system-analysis-and-design)
  - [Database Design and Data Dictionary](#database-design-and-data-dictionary)
  - [Decision Support and E-Notification Workflows](#decision-support-and-e-notification-workflows)
  - [Hardware and Software Requirements](#hardware-and-software-requirements)
  - [Testing and Evaluation Plan](#testing-and-evaluation-plan)
  - [Statistical Treatment of Data](#statistical-treatment-of-data)
- [REFERENCES](#references)

---

# CHAPTER 1
## INTRODUCTION

### Project Context

Inventory and asset management systems play a vital role in maintaining operational efficiency within educational institutions, ensuring that equipment, supplies, and facilities are properly accounted for and readily available when needed. Transitioning from traditional paper-based tracking to automated web-based solutions minimizes human error, prevents asset loss, and provides administrators with timely insights for resource allocation.

The beneficiary and research locale of this study is **Trimex Colleges Inc.**, an educational institution located in Biñan, Laguna. Founded in February 1994 as Datamex PC under the leadership of Ms. Fleurdeliz A. Constantino and Ms. Rachel L. Cruz, the institution initially served as a specialized professional instructional hub in the CALABARZON region offering two-year technical-vocational and secretarial courses. In 2014, it expanded its academic offerings through the Weekend Education Program (WEP) with four-year degree courses and has since grown into a prominent institution offering diverse academic and technical disciplines. Currently, the General Services Office (GSO) of Trimex Colleges Inc. manages its equipment monitoring and stock inventory manually using paper forms and physical logbooks. This manual process has resulted in misplaced item records, unrecorded transactions, equipment loss, delayed inventory audits, and time-consuming borrowing and returning procedures for both staff and students.

To address these operational challenges, the researcher from the **Pamantasan ng Lungsod ng Muntinlupa (PLMun)** proposes the development of a **Web-Based General Services Inventory with E-Notification and Decision Support System for Trimex Colleges Inc.** The primary objective of this study is to automate inventory tracking, streamline equipment borrowing and returning workflows, send automated electronic notifications for borrowing updates and due or overdue items, and provide data-driven decision support for restocking, disposal, and maintenance planning.

The scope of this study encompasses the digitalization of the GSO's inventory records, online borrowing requests, automated email and in-app notifications, role-based user management, and analytical reporting for Trimex Colleges Inc., while excluding financial accounting, payroll, third-party vendor e-commerce integration, and standalone native mobile application development outside of web browsers.

---

### Purpose and Description

The main purpose of this project is to modernize and streamline the daily inventory operations of the General Services Office (GSO) at Trimex Colleges Inc. by replacing its manual, paper-based tracking system with a centralized web-based platform. Through this proposed system, the beneficiary—Trimex Colleges Inc., specifically its GSO personnel, administrators, faculty, and students—will benefit from faster transaction processing, heightened accountability, and real-time visibility of available equipment. GSO staff will no longer suffer from the tedious task of manually writing down and searching through physical logbooks, thereby reducing the risk of lost items and missing records. Borrowers will also benefit from transparent availability checks, clear return schedules, and timely email reminders that help prevent unintended overdue penalties.

The proposed project consists of an integrated web application built around five core functional modules:

1. **Inventory Management Module** – Enables GSO administrators and staff to catalog, update, search, filter, import/export via CSV, monitor stock levels (beginning inventory, total stock, borrowed units, and available units), flag obsolete equipment, and permanently remove unused obsolete items from active circulation.
2. **Borrowing and Return Management Module** – Streamlines the end-to-end borrowing lifecycle, allowing students and faculty to submit online borrowing requests with reference codes, and enabling GSO staff/administrators to approve, release, reject, monitor overdue returns, and record equipment returns with post-return condition logging and atomic stock restoration.
3. **E-Notification Module** – Automatically dispatches formatted HTML email notifications via a configurable Simple Mail Transfer Protocol (SMTP) client (supporting STARTTLS/SSL authentication) alongside in-app alerts for account registration, request submission, approval/release, rejection, return confirmation, and due/overdue return reminders, while retaining a persistent Email Outbox Log for auditability.
4. **Decision Support System (DSS) and Reporting Module** – Provides real-time analytical dashboards and formal reports that evaluate equipment condition distributions, automatically flag active items at or below their reorder thresholds, isolate obsolete equipment slated for disposal, track overdue borrowing patterns, and support printable reports and CSV exports to guide procurement and maintenance decisions.
5. **User Management and Role-Based Access Control (RBAC) Module** – Supports public web self-registration for students and faculty as well as full administrative account management across four distinct user roles: **Administrator**, **GSO Staff**, **Faculty**, and **Student**.

---

### Objectives of the Study

#### General Objective

The main objective of this study is to design, develop, and evaluate a **Web-Based General Services Inventory with E-Notification and Decision Support System for Trimex Colleges Inc.** to automate inventory tracking, streamline equipment borrowing and return transactions, and support data-driven inventory management decisions for the General Services Office.

#### Specific Objectives

Specifically, the study aims to achieve the following objectives:

1. To develop an **Inventory Management Module** that can easily add, update, categorize, bulk import/export via CSV, mark as obsolete, and delete obsolete inventory items while automatically tracking beginning inventory, reorder thresholds, borrowed quantities, and available stock.
2. To develop a **Search and Filtering Engine** that organizes inventory records, borrowing transactions, and user accounts for rapid real-time retrieval across multiple attributes (item code, name, category, location, condition, and transaction status).
3. To develop a **User Management Module** with Role-Based Access Control (RBAC) that enables administrators to create, view, update, activate/deactivate, and manage Administrator, GSO Staff, Faculty, and Student accounts securely.
4. To develop a **Borrowing and Return Monitoring Module** that tracks online borrowing requests, approval and release workflows, real-time stock deductions, overdue detection, return condition inspection, and automatic stock restoration.
5. To develop an **E-Notification Module** that automatically notifies borrowers and GSO personnel through configurable SMTP email notifications and in-app alerts, backed by a searchable Email Outbox Log.
6. To develop a **Public Web Registration and Authentication Portal** that allows Trimex Colleges Inc. students and faculty members to register online and sign in securely using their registered email address or institutional ID number.
7. To develop a **Decision Support System (DSS) and Reporting Module** that flags low-stock items reaching reorder levels, summarizes equipment conditions and obsolete assets, tracks borrowing and overdue trends, and generates formal printable and CSV-exportable inventory reports.
8. To evaluate the developed system's software quality and acceptability among GSO personnel, IT experts, faculty, and students using the **ISO/IEC 25010 Software Quality Model**.

---

### Scope and Delimitation

#### Scope

This study covers the design, development, deployment, and evaluation of the Web-Based General Services Inventory with E-Notification and Decision Support System for the General Services Office of Trimex Colleges Inc. The system includes the following capabilities:

- **User Management and Role-Based Access Control:** Provides an Administrator account with full administrative control over the entire system, including managing inventory records, creating and updating user accounts (Admin, Staff, Faculty, Student), configuring SMTP mail settings, viewing email outbox logs, and generating reports. GSO Staff accounts can manage inventory, process borrowing requests and returns, send overdue reminders, and access reports.
- **Self-Service Web Registration and Authentication:** Allows students and faculty members to register accounts directly on the GSO web portal and log in securely using either their email address or Student/Faculty ID number.
- **Equipment Cataloging and Lifecycle Management:** Supports adding, editing, categorizing, bulk importing/exporting (CSV), flagging obsolete equipment, and permanently deleting obsolete items that have no active borrowed units.
- **Live Search and Multi-Criteria Filtering:** Enables users to locate equipment, borrowing records, and accounts quickly through keyword search and dropdown filters (category, condition, status, and date range).
- **Online Borrowing and Return Workflow:** Simplifies borrowing and returning for students and faculty through online request forms, automated reference code generation, approval/release tracking, return condition assessment, and automatic inventory stock synchronization.
- **Automated Email and In-App Notifications:** Delivers HTML email notifications via SMTP (with a persistent Email Outbox Log and previewer) and in-app alerts for registration, request submission, approval/release, rejection, return confirmation, and overdue return reminders.
- **Decision Support Dashboard and Report Generation:** Displays real-time KPIs, low-stock reorder alerts, equipment condition breakdowns, obsolete equipment lists, and borrowing/overdue summaries, with formal print layouts and CSV report downloads.
- **Online Web Accessibility:** Accessible through standard desktop and mobile web browsers over a network or internet connection.

#### Delimitation

On the other hand, the system has specific delimitations that define its operational boundaries:

- **Network Dependency:** Since the system is web-based, it requires an active local network or internet connection to operate and cannot function in an offline mode.
- **Email-Only External Messaging:** While the system sends automated email notifications and in-app alerts regarding user transactions, it does not support SMS or cellular text messaging; users must maintain a valid and active email address to receive external alerts.
- **Exclusion of Financial and Accounting Transactions:** The system is strictly limited to managing General Services Office equipment inventory and borrowing workflows for Trimex Colleges Inc.; it does not cover financial accounting, online payment processing for lost or damaged items, payroll, or budget disbursement.
- **No External Supplier E-Commerce Integration:** The system flags items requiring restocking based on reorder thresholds, but it does not integrate directly with external suppliers for automated purchase order execution or e-commerce procurement.
- **Departmental Boundary:** The system does not cover specialized inventories managed independently by other units—such as the school library collection or clinic medical supplies—unless explicitly placed under the direct custody of the General Services Office.
- **Browser-Only Platform:** The system is accessible exclusively via modern web browsers using responsive design and does not include a standalone native mobile application (Android APK or iOS IPA).

---

### Significance of the Study

The successful completion and implementation of this study will be beneficial to the following stakeholders:

- **General Services Office (GSO) Personnel and Administrators:** Automates repetitive record-keeping, eliminates physical logbook searches, reduces clerical errors, enforces stock accountability, and streamlines borrowing approvals, returns, and overdue follow-ups.
- **Trimex Colleges Inc. Administration:** Provides accurate, real-time inventory visibility and decision-support analytics—such as low-stock reorder lists, equipment condition breakdowns, and obsolete item registers—enabling evidence-based budgeting, procurement, and maintenance planning.
- **Faculty Members and Students:** Offers a convenient online portal to check real-time equipment availability, submit borrowing requests without physical queueing, track approval statuses, and receive timely return reminders via email.
- **The Researcher:** Serves as a practical application of graduate-level competencies in web engineering, relational database design, security, automated messaging, and decision support systems under the Master in Information Technology program.
- **Future Researchers:** Provides a documented architectural reference and empirical baseline for future capstone studies seeking to extend institutional asset management with barcode/QR scanning, predictive maintenance, or mobile applications.

---

### Definition of Terms

To establish a common frame of reference throughout this study, the following terms are defined operationally and conceptually:

- **Beginning Inventory:** The initial stock count recorded for an equipment item upon entry into the GSO inventory database prior to subsequent restocking or borrowing deductions.
- **Borrowing Lifecycle:** The complete sequence of states a borrowing transaction undergoes in the system: *Pending*, *Approved*, *Borrowed (Released)*, *Overdue*, *Returned*, *Rejected*, or *Cancelled*.
- **Decision Support System (DSS):** An interactive software module that aggregates live operational data—such as stock availability, reorder levels, item conditions, and borrowing histories—to produce alerts, summaries, and actionable reports that aid administrative decision-making.
- **E-Notification:** Automated electronic alerts transmitted by the system via SMTP email and in-app notification banners to inform users of registration, borrowing approvals, rejections, return confirmations, and overdue notices.
- **General Services Office (GSO):** The administrative support department of Trimex Colleges Inc. responsible for the custody, issuance, monitoring, and upkeep of institutional equipment and general-use facilities.
- **ISO/IEC 25010:** An international software engineering standard that defines a product quality model comprising eight characteristics: functional suitability, performance efficiency, compatibility, usability, reliability, security, maintainability, and portability.
- **Obsolete Equipment:** Inventory assets that are no longer serviceable, outdated, or scheduled for disposal, which are excluded from active borrowing circulation while preserved in administrative reports until permanent deletion.
- **Reorder Level (Reorder Point):** A predefined minimum stock threshold assigned to an inventory item; when available units fall at or below this value, the DSS flags the item for replenishment.
- **Role-Based Access Control (RBAC):** A security mechanism that restricts system menus, pages, and API endpoints according to a user's assigned institutional role (*Admin*, *Staff*, *Faculty*, or *Student*).

---

# CHAPTER 2
## REVIEW OF RELATED LITERATURE AND STUDIES

This chapter presents a comprehensive review of conceptual literature, foreign studies, and local studies relevant to web-based inventory management systems, electronic notification mechanisms, decision support systems for stock control, role-based access control, and software quality evaluation. The synthesis of these works establishes the theoretical and empirical foundation for the proposed system for Trimex Colleges Inc.

---

### Conceptual Literature

#### Web-Based Inventory and Asset Management in Educational Institutions

Inventory management within academic institutions encompasses the systematic recording, custody, allocation, monitoring, and retirement of physical equipment and supplies required for instruction and campus operations. Traditional manual methods—relying on paper requisition slips, handwritten logbooks, and disconnected spreadsheets—suffer from data redundancy, delayed stock reconciliation, transcription errors, and heightened vulnerability to unaccounted asset losses. Transitioning to centralized web-based inventory platforms allows educational offices to maintain a single source of truth accessible across campus departments through standard web browsers without specialized client installations.

Modern web architectures pairing relational database management systems (such as MySQL with InnoDB transactional support) and server-side scripting (such as PHP) enable real-time concurrency control. When equipment is requested, approved, released, or returned, database transactions atomically adjust available and borrowed counts, preventing double-booking and ensuring that administrators, faculty, and students always view accurate stock availability.

#### Automated Electronic Notification Systems

Timely communication is a critical determinant of compliance in institutional borrowing workflows. In manual environments, borrowers frequently forget scheduled return dates, while property custodians spend considerable administrative effort manually tracking down overdue equipment. Automated electronic notification (e-notification) systems resolve this bottleneck by coupling transactional state changes with immediate event-driven alerts.

By utilizing the Simple Mail Transfer Protocol (SMTP) secured with Transport Layer Security (STARTTLS/SSL), web applications can dispatch structured HTML email notices directly to institutional or personal email addresses whenever a request is submitted, approved, released, declined, returned, or flagged as overdue. Complementing external email delivery with persistent in-app notification feeds and an administrative Email Outbox Log further enhances transparency, accountability, and delivery auditing.

#### Decision Support Systems (DSS) for Inventory Control and Planning

A Decision Support System (DSS) transforms raw operational records into structured analytical outputs that assist managers in semi-structured and unstructured decision-making. Within general services inventory management, administrative decisions revolve around three recurring questions: *which items require immediate replenishment*, *which assets are deteriorating or obsolete and require maintenance or disposal*, and *which equipment categories experience high utilization or frequent overdue returns*.

Threshold-based decision rules—particularly **Reorder Level (Reorder Point)** monitoring—continuously compare real-time available stock against minimum safety thresholds ($Q_{\text{available}} \le R_{\text{level}}$). Coupled with condition breakdowns (*excellent*, *good*, *fair*, *damaged*, *obsolete*) and historical transaction summaries, a web-based DSS equips school administrators with timely, evidence-based reports for budget allocation and equipment maintenance without requiring complex manual audits.

#### Role-Based Access Control (RBAC) and Web Security

Institutional web applications serving diverse user groups require strict access boundaries to safeguard data integrity and user privacy. Role-Based Access Control (RBAC) assigns permissions to roles rather than individual accounts, ensuring that students and faculty can browse active equipment and manage their own requests, GSO staff can process operational inventory and borrowing workflows, and system administrators retain exclusive authority over user lifecycle management, permanent item deletion, and SMTP server configuration. Secure session management (`HttpOnly` and `SameSite` cookies, session ID regeneration on login), cryptographic password hashing (`bcrypt`/`Argon2` via PHP `password_hash`), and parameterized SQL queries via PHP Data Objects (PDO) further protect the application against unauthorized privilege escalation, credential compromise, and SQL injection attacks.

#### Software Quality Evaluation Using ISO/IEC 25010

To objectively validate whether a developed web system meets both technical engineering standards and end-user expectations, software engineering literature widely adopts the **ISO/IEC 25010** Systems and Software Quality Requirements and Evaluation (SQuaRE) product quality model. ISO/IEC 25010 decomposes software quality into eight dimensions: *Functional Suitability*, *Performance Efficiency*, *Compatibility*, *Usability*, *Reliability*, *Security*, *Maintainability*, and *Portability*. Utilizing this standardized framework ensures that evaluation instruments capture both technical soundness (assessed by IT experts) and operational usefulness (assessed by GSO personnel, faculty, and students).

---

### Foreign Studies

Several international studies from 2019 to 2022 demonstrate the effectiveness of web-based inventory tracking, reorder-point decision support, automated notifications, and ISO/IEC 25010 quality assessment.

**Pasaribu (2021)**, in his study *"Development of a Web Based Inventory Information System"* published in the *International Journal of Engineering, Science and Information Technology (IJESTY)*, designed and implemented a web-based inventory tracking system structured on a modular web architecture. The study demonstrated that replacing manual paper-based recording of incoming and outgoing items with a centralized web database substantially reduced stock discrepancies, accelerated report preparation, and provided management with accurate, real-time visibility into inventory movements. Pasaribu's work supports the architectural choice of a modular server-side web backend integrated with a relational database for Trimex Colleges Inc.'s GSO operations.

**Erameh and Odoh (2021)**, in *"Design and Implementation of a Web-Based Inventory Control System Using a Small Medium Enterprise (SME) as a Case Study"* published in the *NIPES Journal of Science and Technology Research*, developed a browser-accessible inventory control platform featuring real-time stock monitoring and automated low-stock alerts when quantities dropped to predefined reorder thresholds. Their findings revealed that automated threshold alerting eliminated unexpected stockouts and dramatically shortened managerial response times for replenishment—directly mirroring the low-stock reorder alert mechanism implemented in the proposed Trimex GSO DSS module.

**Wanti, Maharrani, Adi Prasetya, Tripustikasari, and Ikhtiagung (2020)**, in *"Optimation Economic Order Quantity Method for a Support System Reorder Point Stock"* published in the *International Journal of Electrical and Computer Engineering (IJECE)*, investigated embedding reorder-point (ROP) computation inside a computerized decision support framework. The authors established that systematically tracking reorder levels and reorder quantities within an inventory database prevents both overstocking and critical stock shortages, providing administrators with objective triggers for timely procurement decisions.

**Umry and Singgih (2019)**, in *"Inventory Management and Reorder Point (ROP) Strategy Using ABC Analysis Methods"* published in the *IPTEK Journal of Proceedings Series*, further affirmed the operational value of integrating formal reorder point policies into computerized inventory control. Their study highlighted that setting structured minimum stock boundaries and monitoring stock-out trends significantly strengthens resource availability and inventory control discipline.

**Teerasoponpong and Sopadang (2022)**, in *"Decision Support System for Adaptive Sourcing and Inventory Management in Small- and Medium-Sized Enterprises"* published in *Robotics and Computer-Integrated Manufacturing*, emphasized that resource-constrained organizations often lack dedicated analytics teams and therefore benefit immensely from lightweight, accessible decision support tools that ingest everyday operational records and output clear replenishment and resource-planning insights. This principle directly informs the lightweight, zero-external-dependency DSS dashboard built for Trimex Colleges Inc.'s GSO.

Regarding software quality validation, **Fadhel, Idrus, Abdullah, Ibrahim, Omar, and Khred (2019, 2020)** published studies in the *Independent Journal of Management & Production* and the *Journal of Physics: Conference Series* examining web-based systems evaluation in higher education using the ISO/IEC 25010 software quality engineering model. Their empirical findings confirmed that ISO/IEC 25010—particularly its security, usability, reliability, and functional suitability dimensions—is a statistically robust framework for measuring web system quality and user satisfaction in university environments.

---

### Local Studies

Research conducted across Philippine higher education institutions and organizations from 2019 to 2022 closely parallels the operational realities of Trimex Colleges Inc.'s General Services Office.

**Ella and Padillo (2021)**, in their institutional study *"Web-Based Inventory Management System for Physical Plant and Facilities of SLSU Lucena"* at Southern Luzon State University, addressed the challenges of manual property and facility inventory tracking using PHP and MySQL. Their system digitized item cataloging, streamlined inventory monitoring, generated structured reports, and minimized asset misplacement. Evaluated under ISO/IEC 25010 software quality standards, the system achieved high ratings across functionality, usability, and reliability, validating the suitability of the PHP/MySQL stack for Philippine campus facilities offices.

**German, Barzaga, Bucao, and Ibe (2021)**, in *"Quickip: Equipment Borrowing System for Laboratory Facilities"* presented at the 11th Annual International Conference on Industrial Engineering and Operations Management (IEOM Society International), analyzed equipment reservation and borrowing bottlenecks in a Philippine Higher Education Institution (HEI). Finding that manual paper forms caused excessive waiting times and non-value-adding clerical delays for students and custodians, the authors built a PHP and MySQL web-based borrowing and inventory system. Their results showed marked reductions in transaction turnaround time and improved visibility of equipment availability for students, faculty advisers, and custodians.

**Hortizuela (2019)**, in *"Asset Guard: A Multi-Platform Asset Management System Using QR Code and Geolocation"* published in *ACTA ILOCANDIA: The DMMMSU International Science and Innovative Technology Journal*, developed an institutional asset management system for Don Mariano Marcos Memorial State University to automate property issuance, status tracking, and compliance reporting. Hortizuela highlighted that shifting from manual property logs to a centralized digital register significantly improves institutional accountability and simplifies periodic physical inventory audits.

**Decena (2022)**, in *"Assessing the Adoption and Usefulness of a Web Inventory System among Warehouse Personnel: Basis for Recommendation of Training Program"* published in the *IOER International Multidisciplinary Research Journal*, evaluated personnel acceptance of a web-based inventory system in the Philippines using the Technology Acceptance Model (TAM). The study concluded that intuitive user interfaces, clear search capabilities, and role-appropriate workflows are essential for achieving strong staff adoption and sustained operational benefits.

**Sison, Oreiro, Camalit, and Ng (2019)**, in *"A Problem-Oriented Approach to Implementing an Inventory and Point-of-Sale System for Company KCP"* published in *Innovatus*, demonstrated that iterative, problem-oriented development grounded in actual daily workflows helps local Philippine institutions overcome resistance to digital transition while immediately resolving data accuracy and reporting delays.

Finally, **Canlas, Piad, and Lagman (2021)**, in *"An ISO/IEC 25010 Based Software Quality Assessment of a Faculty Research Productivity Monitoring and Prediction System"*, demonstrated the effective application of the ISO/IEC 25010 evaluation instrument to a Philippine university web-based monitoring and analytical platform, confirming its appropriateness for evaluating both IT technical experts and academic end-users.

---

### Synthesis and Relevance to the Present Study

The reviewed foreign and local studies consistently confirm that manual, paper-based inventory and borrowing processes in educational institutions lead to misplaced records, slow transaction processing, poor equipment visibility, and reactive rather than proactive resource management. Both international research (Pasaribu, 2021; Erameh & Odoh, 2021; Wanti et al., 2020; Teerasoponpong & Sopadang, 2022) and Philippine HEI studies (Ella & Padillo, 2021; German et al., 2021; Hortizuela, 2019) validate the effectiveness of PHP/MySQL web-based platforms paired with RBAC, real-time stock tracking, reorder thresholds, and ISO/IEC 25010 evaluation.

However, a critical gap observed across many existing campus implementations is the fragmentation of capabilities: borrowing systems often lack integrated decision support for reorder points and obsolete equipment tracking, while basic inventory registers lack automated SMTP email notifications with audit logs and self-service borrower portals. The proposed **Web-Based General Services Inventory with E-Notification and Decision Support System for Trimex Colleges Inc.** bridges these gaps by unifying inventory CRUD and CSV bulk management, atomic borrowing/return tracking, configurable SMTP e-notifications with an outbox audit log, and a real-time DSS reporting dashboard inside a single cohesive web platform.

#### Table 2.1: Comparative Feature Matrix of Related Systems and the Proposed System

| Feature / Capability | Pasaribu (2021) | Erameh & Odoh (2021) | Ella & Padillo (2021) | German et al. (2021) | Hortizuela (2019) | **Proposed Trimex GSO System** |
| :--- | :---: | :---: | :---: | :---: | :---: | :---: |
| Web-Based Centralized Inventory CRUD | ✔ | ✔ | ✔ | ✔ | ✔ | **✔** |
| Online Equipment Borrowing & Return Workflow | ✘ | ✘ | Limited | ✔ | ✔ | **✔** |
| Multi-Role RBAC (Admin, Staff, Faculty, Student) | Limited | Limited | ✔ | ✔ | ✔ | **✔** |
| Self-Service Web Registration Portal | ✘ | ✘ | ✘ | ✔ | ✘ | **✔** |
| Automated SMTP E-Notification + Email Outbox Log | ✘ | Alerts Only | ✘ | Limited | ✘ | **✔** |
| DSS Low-Stock / Reorder Level Alerting | ✘ | ✔ | ✘ | ✘ | ✘ | **✔** |
| Equipment Condition & Obsolete Asset Tracking | ✘ | ✘ | ✔ | ✘ | ✔ | **✔** |
| Bulk CSV Import/Export & Printable Formal Reports | Partial | Partial | ✔ | Partial | ✔ | **✔** |

---

### Conceptual Framework

The conceptual framework of the study follows the **Input–Process–Output (IPO)** model, illustrating how institutional requirements, user profiles, and software engineering resources are transformed through an Agile development and evaluation process into a fully functional web-based inventory, e-notification, and decision support system.

```mermaid
flowchart LR
    subgraph INPUT["INPUT"]
        I1["Knowledge Requirements:<br/>- GSO Inventory & Borrowing Policies<br/>- Reorder Point & DSS Concepts<br/>- SMTP Email & RBAC Standards<br/>- ISO/IEC 25010 Quality Model"]
        I2["Operational Data:<br/>- Trimex Equipment Catalog<br/>- User Records (Admin, Staff, Faculty, Student)<br/>- Borrowing & Return Transactions"]
        I3["Hardware & Software:<br/>- XAMPP (Apache, PHP 8, MySQL)<br/>- HTML5, CSS3, ES6 JavaScript<br/>- SMTP Mail Relay & Web Browsers"]
    end

    subgraph PROCESS["PROCESS"]
        P1["Agile SDLC Execution:<br/>1. Requirements Analysis<br/>2. System & Database Design<br/>3. Modular Coding & Integration<br/>4. Unit, Integration & UAT Testing<br/>5. Deployment & SMTP Configuration"]
        P2["System Evaluation:<br/>- ISO/IEC 25010 Assessment<br/>- Statistical Analysis (Weighted Mean)"]
    end

    subgraph OUTPUT["OUTPUT"]
        O1["Web-Based General Services Inventory<br/>with E-Notification and Decision Support<br/>System for Trimex Colleges Inc."]
        O2["Key Deliverables:<br/>- Real-Time Inventory & Borrowing Control<br/>- Automated Email & In-App Alerts<br/>- Low-Stock, Condition & Obsolete DSS<br/>- Printable & CSV Inventory Reports"]
    end

    INPUT --> PROCESS --> OUTPUT
    OUTPUT -.->|"Feedback & Continuous Improvement"| INPUT
```

**Figure 2.1: Conceptual Framework of the Study (IPO Model)**

- **Input:** Encompasses the operational workflows and pain points of Trimex Colleges Inc.'s General Services Office, domain knowledge in inventory control, reorder thresholds, SMTP notifications, RBAC security, and the technological stack (Apache, PHP 8, MySQL, HTML5, CSS3, and ES6 JavaScript).
- **Process:** Represents the iterative Agile Software Development Life Cycle—from requirements analysis and relational database modeling to backend API development, responsive frontend construction, multi-stage testing, and quality evaluation anchored on ISO/IEC 25010.
- **Output:** The deployed **Web-Based General Services Inventory with E-Notification and Decision Support System for Trimex Colleges Inc.**, providing accurate stock monitoring, automated borrowing/return accountability, timely email notifications, and data-driven decision support reports, with user evaluation feedback guiding continuous refinement.

---

# CHAPTER 3
## METHODOLOGY

This chapter details the research design, locale and respondents, software development methodology, system architecture, functional and database designs, hardware and software requirements, testing procedures, and statistical evaluation plan utilized to build and validate the proposed system.

---

### Research Design

This study employs a **Descriptive and Developmental Research Design**. The *developmental* component involves the systematic analysis, architectural design, coding, integration, and testing of the Web-Based General Services Inventory with E-Notification and Decision Support System for Trimex Colleges Inc. The *descriptive* component involves gathering structured quantitative and qualitative feedback from institutional stakeholders and IT professionals to describe current operational issues and evaluate the completed software's quality and acceptability based on the ISO/IEC 25010 standard.

---

### Locale and Respondents of the Study

The study is conducted at **Trimex Colleges Inc.**, located in Biñan, Laguna, focusing specifically on the operations of its **General Services Office (GSO)** and the academic stakeholders who regularly borrow institutional equipment.

Using **purposive sampling**, respondents are selected based on their direct involvement in equipment inventory management, borrowing transactions, or technical software evaluation. The target sample comprises **50 respondents**, distributed across four stakeholder groups as presented in Table 3.1.

#### Table 3.1: Distribution of Study Respondents

| Respondent Group | Role in Evaluation | Target Sample Size ($n$) | Percentage (%) |
| :--- | :--- | :---: | :---: |
| GSO Administrators & Staff | Operational custodians evaluating inventory, borrowing approvals, DSS, and reporting workflows | 5 | 10.0% |
| IT Experts / Practitioners | Technical evaluators assessing architecture, security, maintainability, and portability | 5 | 10.0% |
| Faculty Members | Regular institutional borrowers evaluating catalog browsing, borrowing requests, and email alerts | 15 | 30.0% |
| Students | High-volume campus borrowers evaluating self-registration, request tracking, and usability | 25 | 50.0% |
| **Total** | | **50** | **100.0%** |

---

### Software Development Methodology

To accommodate evolving institutional feedback from the General Services Office while delivering working modules incrementally, the researcher adopted the **Agile Software Development Life Cycle (SDLC)** model. Agile emphasizes iterative sprints, continuous validation with end-users, and early defect detection.

```mermaid
flowchart LR
    A["1. Requirements<br/>Gathering & Analysis"] --> B["2. System &<br/>Database Design"]
    B --> C["3. Iterative<br/>Development (Sprints)"]
    C --> D["4. Testing &<br/>Quality Assurance"]
    D --> E["5. Deployment &<br/>Configuration"]
    E --> F["6. Evaluation &<br/>Feedback"]
    F -.->|"Next Iteration / Refinement"| A
```

**Figure 3.1: Agile Software Development Life Cycle (SDLC) Model**

The six Agile phases are executed as follows:

1. **Requirements Gathering and Analysis:** Conducted workflow reviews of Trimex Colleges Inc.'s manual GSO inventory logbooks, borrowing slips, and reporting templates to formalize functional requirements, user roles, reorder thresholds, and delimitations.
2. **System and Database Design:** Designed the three-tier web architecture, normalized MySQL relational schema (six core tables), RBAC permission matrix, API endpoint contracts, and responsive user interface wireframes.
3. **Iterative Development (Sprints):** Built the application across focused modular sprints:
   - *Sprint 1:* Database auto-migration/seeding (`backend/database.php`), session-based authentication, public registration, and RBAC (`auth.php`, `users.php`).
   - *Sprint 2:* Equipment catalog CRUD, live search/filtering, obsolete flagging, and CSV bulk import/export (`items.php`, `catalog.js`).
   - *Sprint 3:* Transactional borrowing lifecycle—request, approval, release, overdue detection, return condition logging, and atomic stock updates (`borrowings.php`, `borrowings.js`).
   - *Sprint 4:* Built-in SMTP email client (TLS/SSL/AUTH LOGIN), HTML templates, in-app notifications, and Email Outbox Logs (`mailer.php`, `notifications.php`, `notifications.js`).
   - *Sprint 5:* Decision Support System dashboard, low-stock reorder alerts, condition breakdown, obsolete list, formal print reports, and CSV exports (`reports.php`, `reports.js`, `app.js`).
4. **Testing and Quality Assurance:** Performed unit testing, API integration testing, concurrency testing on stock deductions, RBAC security verification, SMTP delivery testing, and User Acceptance Testing (UAT).
5. **Deployment and Configuration:** Deployed the system on an Apache/PHP 8/MySQL (XAMPP) environment with automated schema initialization, default seed accounts, and configurable live SMTP settings through the Admin interface.
6. **Evaluation and Feedback:** Administered the ISO/IEC 25010 evaluation instrument to GSO staff, IT experts, faculty, and students, incorporating actionable refinements into the final release.

---

### System Analysis and Design

#### System Architecture

The system follows a clean **Three-Tier Web Architecture** separating presentation, business logic, and persistent storage, ensuring maintainability, modularity, and cross-device browser compatibility.

```mermaid
flowchart TB
    subgraph CLIENT["Presentation Tier (Client Web Browser)"]
        UI["Responsive SPA Interface (index.html, styles.css)<br/>ES6 Modules: auth.js, catalog.js, borrowings.js,<br/>users.js, reports.js, notifications.js, app.js"]
    end

    subgraph APP["Application Tier (Apache + PHP 8)"]
        FC["JSON API Front Controller (api.php)<br/>Session & RBAC Middleware (helpers.php)"]
        H1["Auth & Users Handlers<br/>(auth.php, users.php)"]
        H2["Inventory & CSV Handler<br/>(items.php)"]
        H3["Borrowings & Dashboard Handler<br/>(borrowings.php)"]
        H4["DSS Reports & CSV Handler<br/>(reports.php)"]
        H5["Notifications & Mailer<br/>(notifications.php, mailer.php)"]
    end

    subgraph DATA["Data & External Services Tier"]
        DB[("MySQL Database (InnoDB)<br/>gsoinventory via PDO")]
        SMTP["External SMTP Mail Server<br/>(STARTTLS / SSL)"]
    end

    UI <-->|"HTTPS / JSON Fetch API & CSV Downloads"| FC
    FC --> H1 & H2 & H3 & H4 & H5
    H1 & H2 & H3 & H4 & H5 <-->|"Prepared SQL Statements & Row Locks"| DB
    H5 -->|"Socket SMTP (TLS/SSL)"| SMTP
```

**Figure 3.2: Three-Tier System Architecture**

- **Presentation Tier:** Built with semantic HTML5, responsive CSS3 (including formal `@media print` report stylesheets), Lucide vector icons, and modular vanilla ES6 JavaScript communicating asynchronously via `fetch()` (`assets/js/api.js`).
- **Application Tier:** Powered by PHP 8 running on Apache, routed through a centralized front controller (`api.php`) that dispatches requests to six domain handlers (`auth`, `users`, `items`, `borrowings`, `reports`, `notifications`), enforced by server-side session and RBAC checks (`requireAuth()`).
- **Data and External Services Tier:** Uses MySQL (InnoDB engine, `utf8mb4` character set) accessed strictly via PDO prepared statements with database transactions (`BEGIN`/`COMMIT`/`ROLLBACK` and `FOR UPDATE` row locks) for stock consistency, paired with a native PHP socket SMTP client (`backend/mailer.php`) that gracefully logs all emails to `email_logs`.

---

#### Use Case Diagram

Figure 3.3 illustrates the functional interactions between the four institutional user roles and the system modules.

```mermaid
flowchart LR
    Admin(["Administrator"])
    Staff(["GSO Staff"])
    Faculty(["Faculty"])
    Student(["Student"])
    SMTP(["SMTP Mail Server"])

    subgraph SYS["Trimex Colleges Inc. — GSO Inventory, E-Notification & DSS"]
        UC1["Register & Authenticate Account"]
        UC2["Manage User Accounts & Roles"]
        UC3["Manage Inventory, Obsolete Flag & CSV"]
        UC4["Delete Obsolete Inventory Items"]
        UC5["Search & Browse Available Equipment"]
        UC6["Submit & Cancel Borrowing Requests"]
        UC7["Approve, Release, Reject & Record Returns"]
        UC8["Send Due / Overdue Email Reminders"]
        UC9["View DSS Dashboard, Low-Stock & Reports"]
        UC10["Configure SMTP & Inspect Email Outbox"]
        UC11["Receive In-App & Email Notifications"]
    end

    Student --> UC1 & UC5 & UC6 & UC11
    Faculty --> UC1 & UC5 & UC6 & UC11
    Staff --> UC1 & UC3 & UC5 & UC7 & UC8 & UC9 & UC11
    Admin --> UC1 & UC2 & UC3 & UC4 & UC5 & UC7 & UC8 & UC9 & UC10 & UC11
    UC8 --> SMTP
    UC11 -.-> SMTP
```

**Figure 3.3: System Use Case Diagram**

---

#### Data Flow Diagrams (Context and Level 1 DFD)

Figure 3.4 presents the Context Diagram (Level 0 DFD) defining the boundary between external entities and the GSO system, while Figure 3.5 decomposes the core internal processes and data stores in the Level 1 DFD.

```mermaid
flowchart LR
    BF["Students & Faculty<br/>(Borrowers)"]
    GS["GSO Staff"]
    AD["GSO Administrator"]
    MS["SMTP Mail Server"]

    SYS(("0.0<br/>Trimex GSO Inventory,<br/>E-Notification & DSS"))

    BF -->|"Registration, Login,<br/>Borrowing Requests, Searches"| SYS
    SYS -->|"Equipment Availability,<br/>Request Status, Email/In-App Alerts"| BF

    GS -->|"Inventory Updates, CSV Import,<br/>Approvals, Returns, Reminders"| SYS
    SYS -->|"DSS Dashboard, Low-Stock Alerts,<br/>Printable & CSV Reports"| GS

    AD -->|"User Management, Item Deletion,<br/>SMTP Configuration"| SYS
    SYS -->|"Audit Logs, Email Outbox,<br/>Full Analytical Reports"| AD

    SYS -->|"Formatted HTML Emails<br/>(STARTTLS/SSL)"| MS
    MS -->|"Delivery Status / Response"| SYS
```

**Figure 3.4: Context Diagram (Level 0 DFD)**

```mermaid
flowchart TB
    EXT_U["Borrowers (Faculty / Students)"]
    EXT_M["GSO Admin & Staff"]
    EXT_S["SMTP Mail Server"]

    P1(("1.0<br/>Authentication &<br/>User Management"))
    P2(("2.0<br/>Inventory & CSV<br/>Management"))
    P3(("3.0<br/>Borrowing & Return<br/>Processing"))
    P4(("4.0<br/>E-Notification &<br/>Email Engine"))
    P5(("5.0<br/>DSS Analytics &<br/>Report Generation"))

    D1[("D1: users")]
    D2[("D2: inventory_items")]
    D3[("D3: borrowing_requests")]
    D4[("D4: notifications & email_logs")]
    D5[("D5: app_settings")]

    EXT_U -->|"Credentials / Registration"| P1
    EXT_M -->|"Account CRUD"| P1
    P1 <--> D1
    P1 -->|"Welcome / Account Email Trigger"| P4

    EXT_M -->|"Add/Edit/Obsolete/Delete/CSV"| P2
    EXT_U -->|"Search & Browse Catalog"| P2
    P2 <--> D2

    EXT_U -->|"Borrowing Request / Cancel"| P3
    EXT_M -->|"Approve / Release / Return / Reject"| P3
    P3 <--> D2
    P3 <--> D3
    P3 -->|"Status & Reminder Events"| P4

    EXT_M -->|"SMTP Config & Outbox Review"| P4
    P4 <--> D4
    P4 <--> D5
    P4 -->|"SMTP Transmission"| EXT_S
    P4 -->|"In-App Alerts"| EXT_U
    P4 -->|"New Request Alerts"| EXT_M

    EXT_M -->|"Filter Criteria / Export Request"| P5
    D2 --> P5
    D3 --> P5
    D1 --> P5
    P5 -->|"DSS Alerts, Print & CSV Reports"| EXT_M
```

**Figure 3.5: Level 1 Data Flow Diagram**

---

### Database Design and Data Dictionary

The system's relational database (`gsoinventory`) is implemented in MySQL using the InnoDB storage engine with `utf8mb4` Unicode support. On initial deployment, `backend/database.php` automatically creates and migrates six normalized tables: `users`, `inventory_items`, `borrowing_requests`, `notifications`, `email_logs`, and `app_settings`.

#### Entity-Relationship Diagram (ERD)

```mermaid
erDiagram
    users ||--o{ borrowing_requests : "submits (user_id)"
    users ||--o{ borrowing_requests : "approves (approved_by)"
    inventory_items ||--o{ borrowing_requests : "is borrowed in (item_id)"
    users ||--o{ notifications : "receives (user_id)"

    users {
        INT id PK
        VARCHAR name
        VARCHAR employee_id UK
        VARCHAR email UK
        VARCHAR password_hash
        ENUM role
        VARCHAR department
        VARCHAR contact_number
        ENUM status
        TIMESTAMP created_at
        TIMESTAMP updated_at
    }

    inventory_items {
        INT id PK
        VARCHAR item_name
        VARCHAR item_code UK
        VARCHAR category
        VARCHAR unit_name
        VARCHAR location_name
        ENUM item_condition
        INT beginning_inventory
        INT reorder_level
        INT reorder_quantity
        DATE reorder_date
        INT quantity_total
        INT quantity_available
        INT quantity_out
        TINYINT is_obsolete
        TEXT notes
        TIMESTAMP created_at
        TIMESTAMP updated_at
    }

    borrowing_requests {
        INT id PK
        VARCHAR reference_code UK
        INT user_id FK
        VARCHAR borrower_name
        VARCHAR borrower_role
        VARCHAR borrower_email
        INT item_id FK
        VARCHAR item_name
        VARCHAR item_code
        INT quantity
        TEXT purpose
        DATETIME borrow_at
        DATETIME return_at
        DATETIME actual_return_at
        ENUM status
        TEXT admin_remarks
        VARCHAR return_condition
        INT approved_by FK
        TIMESTAMP created_at
        TIMESTAMP updated_at
    }

    notifications {
        INT id PK
        INT user_id FK
        VARCHAR target_role
        VARCHAR title
        TEXT message
        ENUM type
        TINYINT is_read
        TIMESTAMP created_at
    }

    email_logs {
        INT id PK
        VARCHAR recipient_email
        VARCHAR recipient_name
        VARCHAR subject
        MEDIUMTEXT body_html
        ENUM delivery_method
        ENUM status
        TEXT error_message
        TIMESTAMP created_at
    }

    app_settings {
        VARCHAR setting_key PK
        TEXT setting_value
        TIMESTAMP updated_at
    }
```

**Figure 3.6: Entity-Relationship Diagram (`gsoinventory` Database)**

---

#### Data Dictionary

##### Table 3.2: `users` Table

| Column Name | Data Type | Constraints | Description |
| :--- | :--- | :--- | :--- |
| `id` | `INT UNSIGNED` | `PRIMARY KEY, AUTO_INCREMENT` | Unique internal identifier for each user |
| `name` | `VARCHAR(120)` | `NOT NULL` | Full name of the user |
| `employee_id` | `VARCHAR(50)` | `NULL, UNIQUE` | Institutional Student, Faculty, or Employee ID |
| `email` | `VARCHAR(150)` | `NOT NULL, UNIQUE` | Registered email address used for login and e-notifications |
| `password_hash` | `VARCHAR(255)` | `NOT NULL` | Secure one-way hash generated via PHP `password_hash()` |
| `role` | `ENUM('admin','staff','faculty','student')` | `NOT NULL, DEFAULT 'student'` | Role governing RBAC permissions |
| `department` | `VARCHAR(120)` | `NULL` | Academic program, college, or office affiliation |
| `contact_number` | `VARCHAR(40)` | `NULL` | Contact telephone or mobile number |
| `status` | `ENUM('active','inactive')` | `NOT NULL, DEFAULT 'active'` | Account activation state |
| `created_at` | `TIMESTAMP` | `DEFAULT CURRENT_TIMESTAMP` | Record creation timestamp |
| `updated_at` | `TIMESTAMP` | `ON UPDATE CURRENT_TIMESTAMP` | Last modification timestamp |

##### Table 3.3: `inventory_items` Table

| Column Name | Data Type | Constraints | Description |
| :--- | :--- | :--- | :--- |
| `id` | `INT UNSIGNED` | `PRIMARY KEY, AUTO_INCREMENT` | Unique equipment item identifier |
| `item_name` | `VARCHAR(150)` | `NOT NULL` | Descriptive name of the equipment |
| `item_code` | `VARCHAR(50)` | `NOT NULL, UNIQUE` | Institutional asset/property code (e.g., `PRJ-0045`) |
| `category` | `VARCHAR(80)` | `NOT NULL, DEFAULT 'General Equipment'` | Classification group (e.g., Audio-Visual, Electrical, Furniture) |
| `unit_name` | `VARCHAR(50)` | `NOT NULL, DEFAULT 'piece'` | Unit of measure (unit, set, piece) |
| `location_name` | `VARCHAR(150)` | `NOT NULL` | Physical GSO storage location |
| `item_condition` | `ENUM('excellent','good','fair','damaged','obsolete')` | `NOT NULL, DEFAULT 'good'` | Current physical serviceability status |
| `beginning_inventory` | `INT UNSIGNED` | `NOT NULL, DEFAULT 0` | Initial recorded stock quantity |
| `reorder_level` | `INT UNSIGNED` | `NOT NULL, DEFAULT 0` | Minimum available threshold triggering DSS low-stock alerts |
| `reorder_quantity` | `INT UNSIGNED` | `NOT NULL, DEFAULT 0` | Restocked/reordered quantity added to stock |
| `reorder_date` | `DATE` | `NULL` | Date of last restock or scheduled reorder |
| `quantity_total` | `INT UNSIGNED` | `NOT NULL, DEFAULT 0` | Total stock (`beginning_inventory + reorder_quantity`) |
| `quantity_available` | `INT UNSIGNED` | `NOT NULL, DEFAULT 0` | Units currently on hand and borrowable |
| `quantity_out` | `INT UNSIGNED` | `NOT NULL, DEFAULT 0` | Units currently reserved/borrowed out |
| `is_obsolete` | `TINYINT(1)` | `NOT NULL, DEFAULT 0` | Boolean flag (`1` = obsolete and excluded from borrowing) |
| `notes` | `TEXT` | `NULL` | Additional specifications, accessories, or remarks |

##### Table 3.4: `borrowing_requests` Table

| Column Name | Data Type | Constraints | Description |
| :--- | :--- | :--- | :--- |
| `id` | `INT UNSIGNED` | `PRIMARY KEY, AUTO_INCREMENT` | Unique transaction identifier |
| `reference_code` | `VARCHAR(30)` | `NULL, UNIQUE` | Auto-generated tracking code (e.g., `BRW-2023-XXXXXX`) |
| `user_id` | `INT UNSIGNED` | `NULL, INDEX` | Reference to the borrowing user (`users.id`) |
| `borrower_name` | `VARCHAR(120)` | `NOT NULL` | Snapshot of borrower's full name |
| `borrower_role` | `VARCHAR(30)` | `NOT NULL, DEFAULT 'student'` | Snapshot of borrower's institutional role |
| `borrower_email` | `VARCHAR(150)` | `NOT NULL` | Target email address for transaction notifications |
| `item_id` | `INT UNSIGNED` | `NULL, INDEX` | Reference to the requested equipment (`inventory_items.id`) |
| `item_name` | `VARCHAR(150)` | `NOT NULL` | Snapshot of equipment name at request time |
| `item_code` | `VARCHAR(50)` | `NOT NULL` | Snapshot of equipment code at request time |
| `quantity` | `INT UNSIGNED` | `NOT NULL, DEFAULT 1` | Number of units requested/borrowed |
| `purpose` | `TEXT` | `NOT NULL` | Academic or institutional purpose for borrowing |
| `borrow_at` | `DATETIME` | `NOT NULL` | Scheduled date and time of equipment pickup |
| `return_at` | `DATETIME` | `NOT NULL` | Scheduled due date and time of return |
| `actual_return_at` | `DATETIME` | `NULL` | Actual timestamp when item was checked back in |
| `status` | `ENUM('pending','approved','borrowed','returned','rejected','cancelled')` | `NOT NULL, DEFAULT 'pending', INDEX` | Current lifecycle state of the borrowing request |
| `admin_remarks` | `TEXT` | `NULL` | Notes entered by GSO personnel during approval, rejection, or return |
| `return_condition` | `VARCHAR(50)` | `NULL` | Inspected condition of equipment upon return |
| `approved_by` | `INT UNSIGNED` | `NULL` | Reference to the GSO Admin/Staff user who processed the request |

##### Table 3.5: `notifications`, `email_logs`, and `app_settings` Tables

| Table Name | Key Columns | Purpose |
| :--- | :--- | :--- |
| `notifications` | `id` (PK), `user_id` (INDEX), `target_role` (INDEX), `title`, `message`, `type` (`info`/`success`/`warning`/`danger`), `is_read`, `created_at` | Stores personal and role-targeted in-app notification alerts and unread badge states |
| `email_logs` | `id` (PK), `recipient_email` (INDEX), `recipient_name`, `subject`, `body_html`, `delivery_method` (`smtp`/`php_mail`/`logged_only`), `status` (`sent`/`logged`/`failed`), `error_message`, `created_at` | Maintains a complete auditable outbox of all HTML emails dispatched or queued by the system |
| `app_settings` | `setting_key` (PK), `setting_value`, `updated_at` | Persists runtime administrative configuration, including SMTP host, port, TLS/SSL mode, credentials, and sender identity |

---

### Decision Support and E-Notification Workflows

#### Decision Support System (DSS) Rules

The DSS component embedded across the Dashboard (`dashboard`) and Inventory Reports (`reports`) modules continuously computes actionable operational indicators directly from live database records:

1. **Low-Stock and Reorder Threshold Alerting:** Active, non-obsolete equipment items with a configured reorder level greater than zero are automatically evaluated against the condition:
   $$\text{Low Stock Flag} \iff (\text{is\_obsolete} = 0) \land (\text{reorder\_level} > 0) \land (\text{quantity\_available} \le \text{reorder\_level})$$
   Flagged items are surfaced prominently on the manager dashboard and isolated in the Low-Stock/Reorder table of the Inventory Report to guide procurement prioritization.
2. **Equipment Condition and Lifecycle Health Distribution:** Aggregates inventory counts across five serviceability tiers (*excellent*, *good*, *fair*, *damaged*, and *obsolete*), enabling GSO leadership to spot deteriorating assets needing preventative maintenance or replacement.
3. **Obsolete Asset Isolation and Disposal Tracking:** Marks non-serviceable assets (`is_obsolete = 1`), automatically removes them from student/faculty borrowing catalogs (`quantity_available = 0`), blocks deletion if any unit remains checked out, and compiles a dedicated Obsolete Equipment Register for disposal clearance.
4. **Overdue Detection and Borrowing Utilization Monitoring:** Evaluates active loans in real time (`status = 'borrowed' AND return_at < NOW()`), highlighting overdue records on dashboards and reports while allowing filtered analysis by category, status, and date range, complete with formal print layouts and CSV export.

#### Automated E-Notification and Atomic Stock Workflow

Whenever a borrowing request is approved, the backend initiates a MySQL transaction using pessimistic row-level locks (`SELECT ... FOR UPDATE`) on both the borrowing record and the target equipment record to verify stock availability before deducting `quantity_available` and incrementing `quantity_out`. Upon return, another atomic transaction restores `quantity_available`, decrements `quantity_out`, logs `actual_return_at`, and records `return_condition`.

Every key lifecycle event—*(1) Public Account Registration, (2) Admin User Creation, (3) Borrowing Request Submission, (4) Request Approval/Release, (5) Request Rejection, (6) Return Confirmation, and (7) Manual Due/Overdue Return Reminder*—invokes `sendSystemEmail()` in `backend/mailer.php`. When live SMTP delivery is enabled, the client opens a TLS/SSL socket connection with `AUTH LOGIN` credentials to deliver the HTML email; regardless of SMTP status, every email is permanently archived in `email_logs` for administrative inspection and HTML preview.

---

### Hardware and Software Requirements

#### Table 3.6: Development and Deployment Hardware Requirements

| Component | Development Environment | Minimum Server Deployment | Minimum Client Workstation |
| :--- | :--- | :--- | :--- |
| Processor | Dual-Core 2.0 GHz or higher | Quad-Core 2.4 GHz or higher | Dual-Core 1.6 GHz or mobile equivalent |
| Memory (RAM) | 8 GB RAM | 8 GB RAM (16 GB recommended) | 4 GB RAM |
| Storage | 20 GB free SSD space | 50 GB free SSD space (for DB & logs) | Minimal (browser cache only) |
| Network | Localhost / Broadband Internet | Stable LAN / Broadband with SMTP outbound access (Ports 587/465) | Active LAN / Wi-Fi / Internet connection |

#### Table 3.7: Software Stack Requirements

| Software Layer | Technology / Specification | Purpose |
| :--- | :--- | :--- |
| Operating System | Windows 10/11 or Linux Server | Host environment for web and database services |
| Web Server Stack | XAMPP (Apache 2.4+, PHP 8.1+ with PDO MySQL & OpenSSL extensions) | Serves frontend assets, executes JSON API handlers, and handles TLS/SSL SMTP sockets |
| Database Management System | MySQL 8.0 / MariaDB 10.4+ (InnoDB, `utf8mb4`) | Persistent relational storage with transaction support |
| Frontend Technologies | HTML5, CSS3, Vanilla ES6 JavaScript, Lucide Icons | Responsive role-based user interface and formal print reports |
| Client Web Browser | Google Chrome, Microsoft Edge, Mozilla Firefox, or Safari (latest versions) | Cross-platform end-user access |

---

### Testing and Evaluation Plan

#### Software Testing Procedures

Before institutional deployment, the system undergoes five structured testing stages:

1. **Unit Testing:** Verifies individual PHP API endpoints and helper functions (password hashing, datetime normalization, stock boundary validation, CSV header aliasing, and SMTP response parsing).
2. **Integration Testing:** Validates seamless end-to-end data flow between the ES6 frontend modules, `api.php` handlers, MySQL transactions, in-app notification feeds, and SMTP email delivery/logging.
3. **Functional and Regression Testing:** Executes structured test cases verifying every specific objective—including preventing negative stock, blocking borrowing of obsolete items, preventing deletion of items with active loans, and validating CSV import error handling.
4. **Security and RBAC Testing:** Confirms that unauthenticated requests return HTTP `401`, unauthorized role escalations (e.g., Student attempting Admin endpoints) return HTTP `403`, and inputs are sanitized against SQL injection (via PDO prepared statements) and Cross-Site Scripting (XSS via `htmlspecialchars` / `escapeHtml`).
5. **User Acceptance Testing (UAT):** Conducted directly with Trimex Colleges Inc. GSO staff, faculty, and students using realistic campus borrowing scenarios to verify operational readiness.

#### Table 3.8: Sample System Functional Test Case Matrix

| Test ID | Module | Test Scenario | Expected Result |
| :--- | :--- | :--- | :--- |
| TC-01 | Authentication & RBAC | Student registers via web portal and attempts to access `/api.php?action=users` | Registration succeeds (`201`), welcome email logged; Admin endpoint blocked with HTTP `403` |
| TC-02 | Inventory CRUD & Obsolete | Staff marks an item with `quantity_out > 0` as obsolete | System blocks action with HTTP `409` requiring borrowed units to be returned first |
| TC-03 | Borrowing Lifecycle | Admin approves and releases a request for 2 units of an item with 4 available | Stock atomically updates to 2 available / 2 borrowed; status becomes `borrowed`; approval email sent |
| TC-04 | Return & Condition | Staff records return of borrowed units in `good` condition | Stock restores to 4 available / 0 borrowed; `actual_return_at` saved; return email sent |
| TC-05 | E-Notification & SMTP | Admin triggers overdue reminder on an overdue borrowed item | Overdue HTML email dispatched via SMTP (or recorded in `email_logs`) and danger alert created |
| TC-06 | DSS & Reports | Item available stock drops to or below `reorder_level` | Item automatically appears in Dashboard Low-Stock panel and Reports Low-Stock register |

#### Research Instrument (ISO/IEC 25010)

To evaluate software quality and user acceptability, the study utilizes a structured survey questionnaire adapted from the **ISO/IEC 25010 Software Product Quality Model**. All respondents evaluate *Functional Suitability*, *Performance Efficiency*, *Compatibility*, *Usability*, *Reliability*, and *Security*, while IT Expert respondents additionally evaluate *Maintainability* and *Portability*. Each criterion is rated on a 5-point Likert scale.

---

### Statistical Treatment of Data

Responses gathered from the ISO/IEC 25010 evaluation instrument will be tallied, tabulated, and analyzed using the following descriptive statistical tools:

1. **Frequency and Percentage Distribution:** Used to profile the demographic distribution of respondents across stakeholder groups:
   $$P = \frac{f}{N} \times 100$$
   where $P$ is the percentage, $f$ is the frequency of responses in a category, and $N$ is the total number of respondents.

2. **Weighted Arithmetic Mean:** Used to determine the central tendency of respondent ratings for each ISO/IEC 25010 quality characteristic and overall system acceptability:
   $$\bar{x} = \frac{\sum_{i=1}^{k} (f_i \cdot w_i)}{N}$$
   where $\bar{x}$ is the weighted mean, $f_i$ is the frequency of respondents selecting scale option $i$, $w_i$ is the numerical weight assigned to option $i$ (1 to 5), and $N$ is the total number of respondents.

3. **Likert Scale Verbal Interpretation:** Computed weighted means are interpreted using the five-point range shown in Table 3.9.

#### Table 3.9: Five-Point Likert Scale Rating and Verbal Interpretation

| Scale Weight | Mean Range | Verbal Interpretation (Agreement) | Verbal Interpretation (Quality / Acceptability) |
| :---: | :---: | :--- | :--- |
| 5 | 4.51 – 5.00 | Strongly Agree | Highly Acceptable / Excellent |
| 4 | 3.51 – 4.50 | Agree | Acceptable / Very Good |
| 3 | 2.51 – 3.50 | Moderately Agree | Moderately Acceptable / Good |
| 2 | 1.51 – 2.50 | Disagree | Slightly Acceptable / Fair |
| 1 | 1.00 – 1.50 | Strongly Disagree | Not Acceptable / Poor |

---

# REFERENCES

Canlas, R. B., Piad, K. C., & Lagman, A. C. (2021). An ISO/IEC 25010 based software quality assessment of a faculty research productivity monitoring and prediction system. *Journal of Information Technology Education / Philippine Computing Studies*.

Decena, R., Jr. (2022). Assessing the adoption and usefulness of a web inventory system among warehouse personnel: Basis for recommendation of training program. *IOER International Multidisciplinary Research Journal*. https://doi.org/10.54476/ioer-imrj/997498

Ella, R. V., & Padillo, J. V. (2021). *Web-based inventory management system for Physical Plant and Facilities of SLSU Lucena* [Undergraduate capstone study]. Southern Luzon State University, Lucena Campus, Philippines.

Erameh, M. E., & Odoh, C. I. (2021). Design and implementation of a web-based inventory control system using a small medium enterprise (SME) as a case study. *NIPES Journal of Science and Technology Research*, 3(2), 52–60.

Fadhel, I. E. I., Idrus, S. Z. B. S., Abdullah, M. S. Y., Ibrahim, A. A. E. A., Omar, M., & Khred, A. (2019). Nias-Mukalla web based systems success measurement and students satisfaction evaluation based on security factor of Systems Quality Engineering Theory (ISO 25010) and other factors. *Independent Journal of Management & Production*, 10(6), 1923–1944.

Fadhel, I. E. I., Idrus, S. Z. B. S., Abdullah, M. S. Y., & Ibrahim, A. A. E. A. (2020). A new perspective of web-based systems quality engineering measure by using software engineering theory (ISO 25010): An initial study. *Journal of Physics: Conference Series*, 1529(3), 032070.

German, J. D., Barzaga, P. C. A., Bucao, S. D. C., & Ibe, S. C. R. (2021). Quickip: Equipment borrowing system for laboratory facilities. *Proceedings of the 11th Annual International Conference on Industrial Engineering and Operations Management (IEOM)*, Singapore, March 7–11, 2021. IEOM Society International.

Hortizuela, M. R. (2019). Asset Guard: A multi-platform asset management system using QR code and geolocation. *ACTA ILOCANDIA: The DMMMSU International Science and Innovative Technology Journal*, 2(1). Don Mariano Marcos Memorial State University.

International Organization for Standardization. (2011). *Systems and software engineering — Systems and software Quality Requirements and Evaluation (SQuaRE) — System and software quality models* (ISO/IEC Standard No. 25010:2011).

Pasaribu, J. S. (2021). Development of a web based inventory information system. *International Journal of Engineering, Science and Information Technology (IJESTY)*, 1(2), 24–31.

Sison, P., Oreiro, K., Camalit, J., & Ng, G. (2019). A problem-oriented approach to implementing an inventory and point-of-sale system for Company KCP. *Innovatus*, 2(1), 95–100.

Teerasoponpong, S., & Sopadang, A. (2022). Decision support system for adaptive sourcing and inventory management in small- and medium-sized enterprises. *Robotics and Computer-Integrated Manufacturing*, 73, 102226.

Umry, T. F., & Singgih, M. L. (2019). Inventory management and reorder point (ROP) strategy using ABC analysis methods in textile manufacture. *IPTEK Journal of Proceedings Series*, (5), 1–7.

Wanti, L. P., Maharrani, R. H., Adi Prasetya, N. W., Tripustikasari, E., & Ikhtiagung, G. N. (2020). Optimation economic order quantity method for a support system reorder point stock. *International Journal of Electrical and Computer Engineering (IJECE)*, 10(5), 4992–5000.
