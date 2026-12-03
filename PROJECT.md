<!-- Document this section. -->
# AnunsyoTanaw: Ad Space Rental

<!-- Explain the project or usage. -->
**Developer:** Elton John Estoso (BSIT-3C) · **Users:** Sales staff, Advertiser
<!-- Explain the project or usage. -->
**Final pull request deadline:** Friday, December 4

<!-- Explain the project or usage. -->
---

<!-- Document this section. -->
## Problem statement

<!-- Explain the project or usage. -->
The municipality rents out ad spaces on waiting sheds and the public market wall. Bookings are kept in a calendar
<!-- Explain the project or usage. -->
notebook, and two advertisers have been given the same space for the same month.

<!-- Document this section. -->
## General objective

<!-- Explain the project or usage. -->
To develop a booking system for ad spaces with no overlapping bookings.

<!-- Document this section. -->
## Core modules (deliver all of them)

<!-- Explain a project requirement or step. -->
- Login for each role (Sales staff, Advertiser), with pages and API checks per role
<!-- Explain a project requirement or step. -->
- Ad spaces (location, size, monthly rate): full CRUD
<!-- Explain a project requirement or step. -->
- Bookings (start and end date): full CRUD
<!-- Explain a project requirement or step. -->
- Payments: full CRUD
<!-- Explain a project requirement or step. -->
- Key feature: a booking is refused if it overlaps another booking for the same space, and the fee is computed from the number of months
<!-- Explain a project requirement or step. -->
- Search or filter on the main list, with pagination once records pass 20

<!-- Explain the project or usage. -->
**Main CRUD resources (minimum):** Ad spaces, Bookings, Payments
<!-- Explain the project or usage. -->
**Key feature beyond CRUD:** A booking is refused if it overlaps another booking for the same space, and the fee is computed from the number of months

<!-- Document this section. -->
## Who can do what

<!-- Explain the project or usage. -->
Sales staff manage spaces, confirm bookings and record payments. Advertisers request bookings and see only their own.

<!-- Explain the project or usage. -->
---

<!-- Document this section. -->
## Requirements for every IT304 system

<!-- Display project information. -->
| Area | Requirement |
<!-- Display project information. -->
| --- | --- |
<!-- Display project information. -->
| Stack | React (Vite) frontend + PHP API in `api/` + MySQL in `database.sql`, on the IT304 template |
<!-- Display project information. -->
| Login and roles | Login with hashed passwords; every PHP endpoint checks the user's role on the server |
<!-- Display project information. -->
| CRUD | Full create, read, update, delete on at least 3 resources |
<!-- Display project information. -->
| Key feature | The feature above works and is enforced in PHP, not only in React |
<!-- Display project information. -->
| Security | Prepared statements only (`?` placeholders), no passwords in the code |
<!-- Display project information. -->
| Data | `database.sql` creates all tables and sample data, and can be imported twice. Your live site is public: sample data only |
<!-- Display project information. -->
| Design | Works on a phone and a laptop |
<!-- Display project information. -->
| Workflow | Work on `dev`; every release goes through a pull request to `main` |

<!-- Document this section. -->
## How to build it: **P**roblems **R**equire **D**ata, **A**PIs, **F**rontends, **T**ests

<!-- Display project information. -->
| Step | Do this | By |
<!-- Display project information. -->
| --- | --- | --- |
<!-- Display project information. -->
| 1. Problem | List the pain points above and what your system must guarantee | Nov 11 |
<!-- Display project information. -->
| 2. Requirements | Write your roles, resources and rules (who can do what) in your README | Nov 11 |
<!-- Display project information. -->
| 3. Database | `database.sql`: one table per resource, foreign keys, sample data | Nov 18 |
<!-- Display project information. -->
| 4. API | `api/*.php`: login, roles, CRUD, the key feature | Nov 25 |
<!-- Display project information. -->
| 5. Frontend | React pages, one per task, phone-friendly | Nov 25 |
<!-- Display project information. -->
| 6. Test and deploy | Try to break each rule, build, push to `dev`, open a pull request | Dec 4 |

<!-- Document this section. -->
## How you'll be graded (100 points)

<!-- Explain the project or usage. -->
Graded on your **live site**, released from `main`, against this file. Full rubric: ask your instructor for the IT304 Final Project Rubric.

<!-- Display project information. -->
| Criterion | Points |
<!-- Display project information. -->
| --- | --- |
<!-- Display project information. -->
| Core modules: every module above works | 25 |
<!-- Display project information. -->
| Key feature: works and is enforced in PHP | 20 |
<!-- Display project information. -->
| Login and roles: hashed passwords, roles checked in PHP | 15 |
<!-- Display project information. -->
| Database: `database.sql` with tables, foreign keys, sample data | 10 |
<!-- Display project information. -->
| Security: prepared statements, no secrets in the code | 10 |
<!-- Display project information. -->
| Design: usable on a phone and a laptop | 10 |
<!-- Display project information. -->
| Workflow: steady commits, pull request by Dec 4 | 10 |

<!-- Explain the project or usage. -->
AI tools are allowed, but you must be able to explain any part of your code during the demo.


