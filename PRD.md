# Product Requirements Document - Hospital Patient Registration System

Version 1.0 | December 5, 2026

## 1. Overview

This document outlines the product requirements for a hospital patient registration system. This system helps patients register for treatment (either online or in person at the hospital), create a medical record number, select a clinic and doctor, and receive a queue number. The goal is to speed up registration, organize patient data more efficiently, and prevent long lines at the registration desk.

## 2. Problem Statement

Common issues with manual registration:

- Patients must arrive early in the morning and wait in long lines just to register.
- Patient data is handwritten, making it prone to errors and difficult to retrieve.
- Long-term patients may be assigned a new medical record number (duplicate data).
- Staff have difficulty knowing doctor’s schedules and available slots.
- Patients do not know the estimated time they will be called.
- Visit reports must be calculated manually by staff.

## 3. Goals

| Goal                      | Success Metric                                                                              |
| ------------------------- | ------------------------------------------------------------------------------------------- |
| Faster registration       | Average registration time at the counter decreases from about 10 minutes to under 3 minutes |
| No duplicate patient data | Duplicate data less than 1%                                                                 |
| Patients register online  | At least 40% of registrations are done online within the first 6 months                     |
| More organized queues     | Patients receive a queue number and an estimated call time                                  |
| Automated reports         | Daily visit reports are generated automatically without manual counting                     |

## 4. Target Users

| User                    | Primary Needs                                                                                 |
| ----------------------- | --------------------------------------------------------------------------------------------- |
| New patients            | Register easily and receive a medical record number                                           |
| Existing patients       | Schedule follow-up visits without re-entering data                                            |
| Registration staff      | Register walk-in patients, search for patient data, and print cards and registration receipts |
| Nurses/clinic staff     | View the list of registered patients and call them according to the queue                     |
| Hospital administrators | Manage clinic data, doctors, schedules, quotas, and staff accounts                            |
| Management              | View reports on visit counts and registration performance                                     |

## 5. Scope

### Functional

- Registration of new and existing patients (online and at the counter)
- Creation and lookup of medical record numbers
- Select clinic, doctor, date, and time of visit
- Payment options: general, BPJS, or other insurance
- Queue numbers and notifications
- Cancellations and schedule changes
- Printing registration receipts and treatment cards
- Master data management (clinics, doctors, schedules)
- Visit reports

### Non-Functional

- Doctor examinations and electronic medical record entry
- Payments and cashier services
- Pharmacy and laboratory
- Inpatient care

## 6. User Flow

### 6.1 Online Registration by Patients

1. The patient opens the hospital’s app or website, then logs in or creates an account.
2. The patient selects “Register for Treatment.”
3. The system asks: “New patient or returning patient?”
4. New patients fill out their personal information. Returning patients enter their medical record number or National ID number (NIK).
5. Patients select a clinic, doctor, date, and time slot that are still available.
6. Patients select a payment method (self-pay, BPJS, insurance).
7. Patients review the information, then click “Confirm.”
8. The system provides a booking code, queue number, and estimated time of service.
9. The patient arrives at the hospital, checks in (by scanning a QR code or using a kiosk), and waits to be called.

### 6.2 On-site registration at the ticket counter

1. A staff member searches for the patient’s information using their name, NIK, date of birth, or medical record number.
2. If the information is not yet available, the staff member creates a new patient record.
3. The staff member selects the clinic, doctor, and payment method.
4. The system generates a queue number.
5. The staff member prints a registration receipt (and a medical card for new patients).

### 6.3 Cancellation

Patients can cancel or reschedule their appointment no later than 2 hours before the scheduled visit time. The doctor’s quota automatically becomes available again.

## 7. Functional Requirements

Priority: **P1** = must be present at first release, **P2** = important, **P3** = can be added later.

| ID   | Requirement                                                                                             | Priority |
| ---- | ------------------------------------------------------------------------------------------------------- | -------- |
| F-01 | Patients can create an account using a cell phone number or email address and a verification code (OTP) | P1       |
| F-02 | New patients can fill out a personal information form                                                   | P1       |
| F-03 | The system automatically generates a unique medical record number                                       | P1       |
| F-04 | The system checks the National ID Number (NIK) to prevent duplicate entries                             | P1       |
| F-05 | Existing patients can register using their medical record number or NIK                                 | P1       |
| F-06 | Patients can select a clinic, doctor, date, and time based on the schedule and availability             | P1       |
| F-07 | The system rejects the registration if the doctor’s quota is full                                       | P1       |
| F-08 | Patients can select a payment method and enter their BPJS/insurance card number                         | P1       |
| F-09 | The system generates a queue number and booking code                                                    | P1       |
| F-10 | Staff can register walk-in patients                                                                     | P1       |
| F-11 | Staff can search for and edit patient data                                                              | P1       |
| F-12 | The system prints a registration receipt and medical treatment card                                     | P1       |
| F-13 | Patients can cancel or reschedule their appointment                                                     | P2       |
| F-14 | Notifications via WhatsApp/SMS/email: registration confirmation and a reminder one day before the visit | P2       |
| F-15 | Check-in with a QR code upon arrival at the hospital                                                    | P2       |
| F-16 | Queue display showing the number currently being called                                                 | P2       |
| F-17 | Administrators can manage clinic data, doctors, schedules, and quotas                                   | P1       |
| F-18 | Administrators can manage staff accounts and access rights                                              | P1       |
| F-19 | Daily, monthly, clinic-specific, doctor-specific, and payment-type-specific visit reports               | P2       |
| F-20 | Patients can view their visit history in their accounts                                                 | P3       |
| F-21 | Check BPJS card validity via a connection to the BPJS system                                            | P3       |
| F-22 | Activity log showing who changed what data and when                                                     | P2       |

## 8. Non-Functional Requirements

| Aspect       | Requirement                                                                                                                                  |
| ------------ | -------------------------------------------------------------------------------------------------------------------------------------------- |
| Speed        | The home page loads within 3 seconds; the registration save process takes less than 5 seconds                                                |
| Availability | The system is up at least 99% of the time each month; daily data backups are performed                                                       |
| Security     | Passwords are stored in encrypted form; connections use HTTPS; access rights are differentiated by role                                      |
| Data Privacy | Health data may only be viewed by authorized individuals, in accordance with the Personal Data Protection Act and medical record regulations |
| Usability    | Simple interface, accessible to seniors; compatible with smartphones and computers                                                           |
| Language     | Indonesian                                                                                                                                   |
| Capacity     | Capable of handling at least 500 registrations per day and 50 concurrent users                                                               |
| Maintenance  | User guides and training for staff are provided                                                                                              |

## 9. Managed Data

### Patient Data

- Medical record number, National ID Number (NIK), full name
- Place and date of birth, gender
- Address, cell phone number, email
- Blood type, religion, marital status, occupation
- Names and mobile phone numbers of family members who can be contacted
- BPJS or insurance number (if applicable)

### Other Data

- **Clinic:** code, clinic name
- **Doctor:** code, name, specialty, clinic
- **Doctor’s Schedule:** day, start time, end time, quota
- **Registration/visit:** booking code, date, clinic, doctor, payment type, queue number, status
- **System user:** name, role, password

### Registration status

Registered → Checked in → Called → Completed. Other statuses: Canceled, No-show.

## 10. Business Rules

1. Each patient has only one medical record number for life.
2. A National ID Number (NIK) may not be used for two different patients.
3. A patient may not have two appointments at the same clinic on the same day.
4. Online registration opens 30 days before the visit and closes 1 hour before the doctor’s office hours.
5. Patients who do not check in within 30 minutes of their appointment time are considered absent, and their place in line may be skipped.
6. BPJS patients must provide their card number and bring a referral letter if required by policy.
7. Only staff with specific access rights may modify patient identification data.
8. Emergency room (ER) patients may be treated first, and their data may be completed after they have been treated.

## 11. Screen Overview

- **For patients:** login/account registration page, personal information form, select clinic and doctor, select appointment time, summary and confirmation, registration receipt with QR code, registration history.
- **For staff:** patient search page, counter registration form, today’s waiting list, print registration receipt.
- **For administrators:** clinic data, doctor data, schedules and quotas, user management, reports.

## 12. Integration with Other Systems

- **SIMRS/medical records:** patient and visit data are forwarded to the doctor’s examination system.
- **BPJS (VClaim/Online Queue):** Check enrollment status and send queue data (P3).
- **Messaging services:** WhatsApp, SMS, or email for notifications.
- **Printer:** Print registration receipts, cards, and queue numbers.

## 13. Risks and How to Address Them

| Risk                                           | Mitigation                                                                                |
| ---------------------------------------------- | ----------------------------------------------------------------------------------------- |
| Elderly patients have difficulty using the app | Continue to provide a service counter and staff assistance; create a simplified interface |
| Staff are not yet familiar with the system     | Training and brief guidelines before launch                                               |
| Data breach                                    | Restrict access rights, use encryption, log activities, and conduct periodic audits       |
| Internet or power outage                       | Generator, data backup, and temporary manual procedures                                   |
| Legacy patient data is disorganized            | Clean up and merge duplicate data before migration                                        |
| Frequent disconnections from BPJS              | The system can continue to operate without BPJS verification; recheck later               |

## 14. Release Plan

| Phase                                                                                                                         | Content                                                                                                      | Estimated Time |
| ----------------------------------------------------------------------------------------------------------------------------- | ------------------------------------------------------------------------------------------------------------ | -------------- |
| Phase 1                                                                                                                       | All P1 features: registration at the counter, new and existing patients, queues, master data, print receipts | 3 months       |
| Phase 2                                                                                                                       | Online registration, notifications, QR check-in, queue display, reports, activity logs                       | 2 months       |
| Phase 3                                                                                                                       | Visit history, BPJS verification, improvements based on user feedback                                        | 2 months       |
| Before full implementation, the system will first be tested in one or two clinics (pilot test), then expanded to all clinics. |

## 15. Open Questions

- Does the hospital already have a hospital management system (SIMRS) that needs to be integrated?
- Are there self-service kiosks, or only service counters?
- Who provides the WhatsApp/SMS service, and who covers the costs?
- Can patients register family members under a single account?
- How long must patient data be retained?
