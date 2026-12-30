# Satzet Laundry Coin — Multi-Outlet Management System (`laundry_management`)

A web-based multi-outlet coin laundry management application built with **PHP (PDO) and MySQL/MariaDB**, designed to run locally on **XAMPP** for **Satzet Laundry Coin** (Denpasar & Kuta Utara areas, Bali). This repository is re-uploaded as an evolution of an earlier laundry project and supports two final-exam (UAS) deliverables at **ITB STIKOM Bali**:

- **Professional World Writing (Penulisan Dunia Profesional):** Community Service Final Report (*Laporan Akhir Pengabdian Masyarakat*) for Satzet Laundry Coin.
- **Software Engineering (Rekayasa Perangkat Lunak):** Software Requirements Specification (*SKPL / SRS*) documentation.

## What Changed from the Previous Laundry Version

- **Service model:** The earlier version focused on standard weight-based (`kg`) and per-piece (`pcs`) laundry; this build adapts to a **coin laundry** workflow (coin wash, coin dry, combined cycles, plus add-ons such as liquid detergent, softener, and ironing at IDR 5,000/kg).
- **No upfront machine lock:** Machine selection is removed from the new-transaction form (`machine_id` stored as `NULL`) to match real-world counter operations.
- **Multi-outlet customers:** Customers are scoped to branches via `outlet_id` with branch-aware dropdown filtering during transaction creation.
- **10x loyalty program:** Tracks transactions in `selesai` or `diambil` status toward a gift (1 free Wash cycle up to 8 kg + 1 free Dry cycle up to 8 kg), with double-claim protection handled through the transaction flow.
- **Integer quantities:** Line-item `qty` uses step `1` and is rounded/enforced in both JavaScript and PHP.

## Key Features

- Role-based authentication and access control (verify `owner` permissions in `includes/auth.php` before final submission).
- Outlet management (`outlet.php`) with search and pagination.
- Customer management (`pelanggan.php`) with branch filtering, transaction history, and loyalty progress badges (`X/10` or gift-ready status).
- Transaction list (`transaksi.php`) with payment-status filtering.
- New transaction form (`transaksi_baru.php`) supporting multi-item entries, nominal/percentage discounts, extra fees, payment methods, live totals/change calculation, invoice code generation, and atomic database writes.

## Core File Structure

- `index.php`, `includes/layout_top.php`, `includes/layout_bottom.php`: Dashboard and shared layout.
- `includes/helpers.php`: Shared helpers (`e`, `redirect`, `set_flash`, `get_flash`, `rupiah`, `format_qty`, `format_tanggal`) and `ambil_status_loyalitas_pelanggan()`.
- `includes/auth.php`: Session handling and authorization checks.
- `outlet.php`: Outlet CRUD.
- `pelanggan.php`: Customer CRUD, history, and loyalty progress.
- `transaksi.php`: Transaction list and filters.
- `transaksi_baru.php`: Transaction creation and loyalty gift redemption.

## Running Locally (XAMPP)

1. Copy the project folder into `htdocs/laundry_management` (or match your local Apache virtual host/directory).
2. Start **Apache** and **MySQL/MariaDB** in XAMPP.
3. Create the database and import your local SQL dump (confirm that `packages` price columns and `users` credential columns match your local schema).
4. Open `http://localhost/laundry_management/` in your browser.

## Notes & Submission Checklist

- Price column lookups on `packages` use defensive fallbacks because local database dumps can use different column names.
- Dedicated receipt/invoice printing is not implemented in the core scripts; use browser print if needed.
- Before turning in your UAS files, double-check team member NIMs, decree/SK numbers, attachments (minutes, attendance, SPTJB), `DESCRIBE users;`, and `includes/auth.php`.
