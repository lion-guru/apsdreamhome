# APS Dream Home — User Manual
> **Version:** 2.0 (2026)  
> **Last Updated:** 2026-08-06  

---

## Table of Contents

1. [Getting Started](#getting-started)
2. [Admin Panel](#admin-panel)
3. [Associate Portal](#associate-portal)
4. [Customer Portal](#customer-portal)
5. [Mobile App](#mobile-app)
6. [Reports](#reports)
7. [Gamification](#gamification)
8. [Troubleshooting](#troubleshooting)

---

## Getting Started

### System Requirements
- **Web:** Modern browser (Chrome, Firefox, Safari, Edge)
- **Mobile:** Android 8+ or iOS 13+
- **Internet:** Required for real-time features

### Login Instructions
1. Navigate to `http://localhost/apsdreamhome/`
2. Click "Login" in the top right
3. Select your role (Admin, Associate, Agent, Customer)
4. Enter your email and password
5. Click "Sign In"

### Test Credentials
| Role | Email | Password |
|------|-------|----------|
| Admin | admin@apsdreamhome.com | Aps@2026 |
| Customer | customer1@apsdreamhome.com | Aps@2026 |
| Associate | agent1@apsdreamhome.com | Aps@2026 |
| Agent | agent@apsdreamhome.com | Aps@2026 |

> Full verified tester list (54 accounts, every portal): `docs/TESTER_LOGIN_DETAILS.md`.

---

## Admin Panel

### Access
- URL: `/admin/login?test_login=1` (bypass for testing)
- Default: `/admin/login`

### Dashboard
The admin dashboard provides:
- **Quick Stats:** Total bookings, revenue, leads, associates
- **Quick Actions:** Land Inventory, Sales Bookings, EMI Dunning, Finance Hub, MLM Network, Backoffice Ops
- **Recent Activity:** Latest actions across the system
- **Cash Flow Chart:** Last 7 days financial overview
- **Lead Pipeline:** Visual pipeline status

### Key Modules

#### Colony Development
- **Colonies:** Create and manage colonies
- **Plots:** Add plots with dimensions and pricing
- **Interactive Map:** Visual plot map with GeoJSON
- **Feasibility:** Colony feasibility analysis

#### Sales & Bookings
- **Bookings:** Create and manage customer bookings
- **EMI Schedule:** Generate and track EMI schedules
- **Demand Letters:** Generate demand notices
- **Refunds:** Process refund requests
- **Registry:** Manage property registration
- **NOC:** Generate NOC certificates

#### Finance & Accounting
- **Cash Book:** Daily cash management
- **Bank Reconciliation:** Reconcile bank statements
- **Cheque Register:** Track cheques
- **TDS Management:** TDS tracking and filing
- **GST Management:** GST entries and filing
- **Vendor Payments:** Manage vendor payments
- **Financial Reports:** P&L, Balance Sheet, Cash Flow

#### CRM
- **Leads:** Create and manage leads
- **Lead Scoring:** AI-powered lead scoring
- **Deals:** Manage deal pipeline
- **Campaigns:** Marketing campaigns
- **Segments:** Smart lead segments
- **Bulk Outreach:** Email/SMS campaigns

#### MLM Commission
- **Network Tree:** Binary and unilevel tree views
- **Commission Ledger:** Track all commissions
- **Payouts:** Batch payout processing
- **Rank Evaluation:** Rank progression tracking
- **Royalty Pool:** Royalty distribution

#### HR & Payroll
- **Employees:** Employee management
- **Attendance:** Track attendance
- **Leaves:** Leave management
- **Payslips:** Generate payslips
- **Departments:** Department management
- **Designations:** Designation management

#### AI & Technology
- **AI Dashboard:** AI system overview
- **Lead Qualifier:** AI lead scoring
- **Market Intelligence:** Market analysis
- **AI Calling:** Automated calling system
- **Document AI:** Document processing

---

## Associate Portal

### Dashboard
- **MLM Rank:** Current rank and progress
- **Total Leads:** Lead count and direct referrals
- **Total Commission:** Commission earned
- **Network Size:** Team size and level breakdown
- **Wallet Balance:** Available balance
- **Property Views:** Property inquiry count

### Features
- **My Leads:** Create and manage leads
- **My Team:** View downline network
- **Wallet:** View and withdraw earnings
- **Commissions:** Commission history
- **Network Tree:** Genealogy view
- **EMI Tracker:** EMI schedule tracking

---

## Customer Portal

### Dashboard
- **Welcome Message:** Personalized greeting
- **My Purchases:** Booking history
- **My Properties:** Property listings
- **Recent Inquiries:** Inquiry history
- **Investor Level:** Gamification level
- **Refer & Earn:** Referral link and earnings

### Features
- **My Bookings:** View booking details
- **EMI Schedule:** Track EMI payments
- **My Favorites:** Saved properties
- **Saved Searches:** Property search alerts
- **Support Tickets:** Create and track tickets
- **My Profile:** Edit profile information

---

## Mobile App

### Features
- **Property Search:** Browse and filter properties
- **Booking:** Create and manage bookings
- **Lead Management:** Create and track leads
- **Commission Tracking:** View earnings
- **Network Tree:** View downline
- **EMI Calculator:** Calculate EMI
- **Push Notifications:** Real-time alerts
- **Voice Search:** Search by voice

### Installation
1. Download APK from `/apsdreamhome/downloads/apsdreamhome.apk`
2. Install on Android device
3. Login with your credentials

---

## Reports

### Financial Reports
- **Profit & Loss:** Revenue, expenses, net profit
- **Balance Sheet:** Assets, liabilities, equity
- **Cash Flow:** Inflows, outflows, net cash flow
- **Export:** CSV and Excel export

### Sales Reports
- **Booking Summary:** Total bookings and revenue
- **EMI Collection:** EMI collection status
- **Lead Conversion:** Conversion rates

### MLM Reports
- **Commission Summary:** Total commissions paid
- **Payout History:** Payout batch history
- **Rank Distribution:** Rank-wise user distribution

---

## Gamification

### Points System
| Action | Points |
|--------|--------|
| Lead Created | 10 |
| Lead Converted | 50 |
| Booking Completed | 100 |
| Referral Signup | 25 |
| Referral Booking | 75 |
| Site Visit | 30 |
| Document Uploaded | 15 |
| Profile Completed | 20 |
| Daily Login | 5 |

### Levels
| Level | Name | Points Required |
|-------|------|-----------------|
| 1 | Newcomer | 0 |
| 2 | Explorer | 100 |
| 3 | Achiever | 500 |
| 4 | Expert | 1,000 |
| 5 | Master | 2,500 |
| 6 | Legend | 5,000 |
| 7 | Champion | 10,000 |

### Badges
- **First Lead:** Created your first lead
- **Lead Master:** Created 50 leads
- **Conversion King:** Converted 10 leads
- **Referral Champion:** Referred 5 users
- **Booking Pro:** Completed 5 bookings
- **Century Club:** Earned 100 points

---

## Troubleshooting

### Common Issues

#### Login Issues
- **Forgot Password:** Use "Forgot Password" link
- **Account Locked:** Wait 15 minutes after 5 failed attempts
- **Session Expired:** Login again

#### Performance Issues
- **Slow Loading:** Clear browser cache
- **Timeout:** Check internet connection
- **500 Error:** Contact administrator

#### Mobile App Issues
- **App Crashing:** Clear app cache and restart
- **Login Failed:** Check credentials
- **Sync Issues:** Pull to refresh

### Support
- **Email:** info@apsdreamhome.com
- **Phone:** +91 92771 21112
- **WhatsApp:** +91 92771 21112
