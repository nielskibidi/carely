# DESIGN - Carely: Hospital Patient Registration System

Version 1.0 | December 5, 2026 | Status: Draft

This document explains **how Carely looks and feels**. Use it for every screen. It works with `PRD.md` (what to build), `ARCHITECTURE.md` (how it is built), and `AGENTS.md` (how to work).

All text shown on screen is in **Indonesian**. This document is in English, so example screen text is shown in quotes.

---

## 1. Brand

| Item        | Value                                                                                                                                     |
| ----------- | ----------------------------------------------------------------------------------------------------------------------------------------- |
| Name        | **Carely**                                                                                                                                |
| Tagline     | "Daftar berobat jadi lebih mudah."                                                                                                        |
| Personality | Calm, clean, trustworthy, friendly. Never cold or scary like a hospital form.                                                             |
| Voice       | Short, polite, simple Indonesian. Talk to the patient as "Anda".                                                                          |
| Logo        | A simple rounded plus sign or heart shape in teal, next to the word "Carely" in a semibold font. Keep it flat (no gradients, no shadows). |

---

## 2. Design Principles

1. **Easy for everyone, including elderly people.** Large text, large buttons, clear steps.
2. **One thing per screen on mobile.** Patient registration is a step-by-step wizard.
3. **Speed for staff.** Counter staff need fast search, keyboard-friendly forms, and few clicks.
4. **Clear status.** The patient always knows: what happened, what is next, and when.
5. **Calm, not noisy.** Lots of white space. Color is used to guide, not to decorate.
6. **Never rely on color alone.** Always add text or an icon.
7. **Reuse before inventing.** Use shadcn-vue components and the starter kit layouts first.

---

## 3. Color

Colors are set **once** in `resources/css/app.css` as theme variables. Components use theme classes (`bg-primary`, `text-muted-foreground`, ...). Never write a color code inside a component.

### 3.1 Palette (light mode)

| Role          | Name        | Hex       | Tailwind    | Use                              |
| ------------- | ----------- | --------- | ----------- | -------------------------------- |
| Primary       | Deep teal   | `#0F766E` | `teal-700`  | Main buttons, links, active menu |
| Primary hover | Darker teal | `#115E59` | `teal-800`  | Hover and pressed state          |
| Primary soft  | Pale teal   | `#F0FDFA` | `teal-50`   | Selected rows, soft backgrounds  |
| Accent        | Bright teal | `#14B8A6` | `teal-500`  | Highlights, icons, progress      |
| Secondary     | Blue        | `#2563EB` | `blue-600`  | Info, secondary links            |
| Background    | Soft white  | `#F8FAFC` | `slate-50`  | Page background                  |
| Surface       | White       | `#FFFFFF` | `white`     | Cards, dialogs                   |
| Border        | Light gray  | `#E2E8F0` | `slate-200` | Borders and dividers             |
| Text          | Dark navy   | `#0F172A` | `slate-900` | Main text                        |
| Text muted    | Gray        | `#475569` | `slate-600` | Help text, labels                |
| Success       | Green       | `#16A34A` | `green-600` | Success messages                 |
| Warning       | Amber       | `#F59E0B` | `amber-500` | Warnings, "called" status        |
| Danger        | Red         | `#DC2626` | `red-600`   | Errors, destructive actions      |

### 3.2 Dark mode

The starter kit supports dark mode. Keep teal as the main color but lighten it so it stays readable.

| Role       | Dark value                                            |
| ---------- | ----------------------------------------------------- |
| Background | `#0B1220` (very dark navy)                            |
| Surface    | `#111827`                                             |
| Border     | `#1F2937`                                             |
| Text       | `#F1F5F9`                                             |
| Text muted | `#94A3B8`                                             |
| Primary    | `#2DD4BF` (`teal-400`) with dark text `#042F2E` on it |

### 3.3 Contrast rules

- Normal text must have a contrast ratio of at least **4.5:1** (WCAG AA). Large text at least **3:1**.
- White text on `#0F766E` passes. Do **not** put white text on `#14B8A6` (too light). Use dark text there.
- Focus rings must be clearly visible (2 px, teal or blue) on all interactive elements.

### 3.4 Theme variable setup

The starter kit stores theme colors as CSS variables (for example `--primary`, `--background`, `--foreground`, `--border`, `--ring`) in `resources/css/app.css`, in the format the kit already uses. Convert the hex values above to that same format (for example with a color converter) and replace the defaults. Set:

- `--primary` = deep teal, `--primary-foreground` = white
- `--ring` = bright teal
- `--background` = soft white, `--foreground` = dark navy
- `--muted-foreground` = muted gray
- `--destructive` = red
- Add custom variables for status colors: `--success`, `--warning`, `--info`.

---

## 4. Typography

| Item        | Value                                                                                 |
| ----------- | ------------------------------------------------------------------------------------- |
| Font        | **Inter** (or the starter kit default sans-serif). Fallback: `system-ui, sans-serif`. |
| Base size   | **16 px minimum** for body text. Never use text below 14 px (only for rare captions). |
| Line height | 1.5 for body, 1.25 for headings                                                       |
| Weights     | 400 (body), 500 (labels), 600 (headings, buttons)                                     |
| Numbers     | Use tabular numbers for queue numbers, times, and tables (`tabular-nums`)             |

| Style     | Size              | Weight | Use                                |
| --------- | ----------------- | ------ | ---------------------------------- |
| Display   | 48 to 72 px       | 700    | Queue number on the display screen |
| Heading 1 | 28 px (mobile 24) | 600    | Page title                         |
| Heading 2 | 22 px             | 600    | Section title                      |
| Heading 3 | 18 px             | 600    | Card title                         |
| Body      | 16 px             | 400    | Normal text                        |
| Label     | 16 px             | 500    | Form labels                        |
| Caption   | 14 px             | 400    | Help text, hints                   |

---

## 5. Spacing, Shape, and Elevation

- Spacing uses the Tailwind scale (multiples of 4 px). Common gaps: 8, 12, 16, 24, 32.
- Page content max width: **1200 px** on desktop, **640 px** for patient wizard pages.
- Corner radius: **8 px** for inputs and buttons, **12 px** for cards and dialogs.
- Shadows: very light only (cards use a border instead of a shadow). Dialogs may use a soft shadow.
- Touch targets: at least **44 x 44 px** on mobile (buttons, links in lists, checkboxes).

---

## 6. Layout

### 6.1 Patient area

- Top bar: Carely logo, user menu.
- Bottom navigation on mobile (Beranda, Daftar, Riwayat, Akun). Top navigation on desktop.
- Content is a single centered column. Cards stack vertically.

### 6.2 Staff and admin area

- Left **sidebar** (collapsible) from the starter kit, with menu items by role.
- Top bar with page title, global patient search (counter staff), user menu.
- Content area with cards and tables.

### 6.3 Menu by role (labels shown in Indonesian)

| Role          | Menu items                                                 |
| ------------- | ---------------------------------------------------------- |
| Patient       | Beranda, Daftar Berobat, Riwayat Pendaftaran, Akun         |
| Counter staff | Pasien, Pendaftaran, Check-in, Cetak                       |
| Clinic staff  | Antrean Hari Ini                                           |
| Admin         | Dashboard, Poli, Dokter, Jadwal & Kuota, Pengguna, Laporan |
| Management    | Laporan                                                    |

### 6.4 Responsive breakpoints

| Name    | Width          | Behavior                                                              |
| ------- | -------------- | --------------------------------------------------------------------- |
| Mobile  | < 640 px       | Single column, bottom nav (patient), sidebar becomes a drawer (staff) |
| Tablet  | 640 to 1023 px | Two columns where useful                                              |
| Desktop | >= 1024 px     | Full sidebar, tables with all columns                                 |

Design **mobile first**, then enlarge.

---

## 7. Components

Use shadcn-vue components. Style them through theme variables only.

### 7.1 Buttons

| Type        | Look                   | Use                                                 |
| ----------- | ---------------------- | --------------------------------------------------- |
| Primary     | Solid teal, white text | One main action per screen ("Lanjut", "Konfirmasi") |
| Secondary   | White with border      | Back, cancel                                        |
| Ghost       | No background          | Small actions in tables                             |
| Destructive | Solid red              | Cancel registration, delete                         |

Rules: minimum height 44 px (48 px for the main action on mobile). Label is a verb. Show a spinner and disable the button while `form.processing`. Place the primary button on the right on desktop, full width on mobile.

### 7.2 Forms

- Label **above** the field, always visible (no placeholder-only labels).
- Mark required fields with "*" and the word "wajib" only when needed. Mark optional fields with "(opsional)".
- Error text appears directly under the field in red with an icon. It says what to fix ("NIK harus 16 angka.").
- Use the right input type: `tel` for phone, `inputmode="numeric"` for NIK, a date picker for dates.
- Group long forms into sections with headings.
- Keep the error summary at the top of the form for screen readers.

### 7.3 Tables (staff and admin)

- Server-side pagination (10 / 25 / 50 rows).
- Search box above the table. Sort on useful columns only.
- Row actions in a "..." menu on desktop. On mobile, turn rows into **cards** (do not scroll tables sideways).
- Show a clear empty state when no data matches.
- Mask NIK and phone numbers (example `6171********0001`) unless the user has the permission to see them in full.

### 7.4 Status badges

Always show **text + color** (and an icon when space allows).

| Status     | Indonesian label | Color |
| ---------- | ---------------- | ----- |
| registered | Terdaftar        | Blue  |
| checked_in | Sudah check-in   | Teal  |
| called     | Dipanggil        | Amber |
| completed  | Selesai          | Green |
| cancelled  | Dibatalkan       | Gray  |
| no_show    | Tidak hadir      | Red   |

### 7.5 Notifications (toasts) and alerts

- Toast for quick feedback after an action (success, error). Auto-hide after 5 seconds. Errors stay until closed.
- Inline alert (banner in the page) for important info: registration closed, quota full, BPJS not verified.
- Confirm dialog for risky actions (cancel registration). Dialog title states the action. Buttons are clear ("Ya, batalkan" and "Kembali").

### 7.6 Other components

- Stepper (progress dots with step names) for the wizard.
- Card for clinics and doctors with name, specialty, and remaining quota.
- Date picker that disables days with no schedule or no quota.
- Avatar/initials for user menu.
- Skeleton loaders for lists and tables while loading.

### 7.7 Icons

Use `lucide-vue-next`. Size 20 px by default (24 px for main actions). Icons always come with text, except for well-known actions (close, search).

---

## 8. Key Screens and Patterns

### 8.1 Patient registration wizard (online)

One step per screen. Show a stepper at the top. Keep a "Kembali" button on every step. Save progress in memory while the wizard is open (do not store personal data in the browser's storage).

| Step | Title (Indonesian)   | Content                                                                         |
| ---- | -------------------- | ------------------------------------------------------------------------------- |
| 1    | Jenis Pasien         | Choose "Pasien baru" or "Pasien lama" (two big cards)                           |
| 2    | Data Diri            | New patient: personal data form. Existing patient: medical record number or NIK |
| 3    | Pilih Poli & Dokter  | Clinic list, then doctors with specialty and remaining quota                    |
| 4    | Pilih Tanggal        | Date picker showing only available days                                         |
| 5    | Pembayaran           | Umum, BPJS, or Asuransi. BPJS/Asuransi shows a card number field                |
| 6    | Periksa & Konfirmasi | Summary of all choices with "Ubah" links, then the main "Konfirmasi" button     |

After confirm: a **receipt page** with booking code, queue number, estimated time, clinic, doctor, date, a QR code for check-in, and buttons "Unduh / Cetak" and "Batalkan".

### 8.2 Counter registration (staff)

- One screen, not a wizard. Left: patient search and result card. Right: visit form (clinic, doctor, date, payment).
- Search works by name, NIK, birth date, or medical record number. Results update as staff type (300 ms delay).
- If no patient is found, show a clear "Buat pasien baru" button.
- Keyboard friendly: Tab order follows the visual order. Enter submits.
- After saving: show the receipt with a big "Cetak" button.

### 8.3 Clinic queue list (nurse)

- Table/list of today's patients sorted by queue number.
- Big "Panggil" button per row (or "Panggil berikutnya" at the top).
- Status badge on each row. Filter by status.
- The currently called patient is highlighted at the top.

### 8.4 Queue display screen (public TV)

- Full screen, high contrast, no scrolling, no personal data.
- Shows the clinic name, the **current number in very large type** (Display style, 72 px or larger), and the next 3 numbers.
- Refreshes every 5 seconds. Plays a short sound when the number changes (optional, can be turned off).
- Works in dark and light mode. Dark mode is the default for this screen.

### 8.5 Admin dashboard

- Row of summary cards: registrations today, checked in, completed, cancelled/no-show.
- Simple charts (registrations per day, per clinic). Use theme colors with labels and values, not color alone.
- Reports page: filters on top (date range, clinic, doctor, payment type), table below, "Ekspor Excel" and "Ekspor PDF" buttons.

### 8.6 Master data screens

Standard list + form pattern: table with search, "Tambah" button, edit in a dialog or a separate page. Show "Nonaktif" badges for inactive items. Never offer permanent delete for patients, doctors, or clinics.

---

## 9. Printed Documents

Print templates are plain HTML/CSS (Blade is allowed here) with a print stylesheet. They use black text on white, with teal only for the logo and thin lines.

| Document             | Size                     | Contents                                                                                                                                                                                             |
| -------------------- | ------------------------ | ---------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Registration receipt | A5 or 80 mm thermal      | Logo, hospital name, booking code, queue number, patient name and medical record number, clinic, doctor, date, estimated time, payment type, QR code, short note ("Datang 15 menit sebelum jadwal.") |
| Patient card         | Card size (85.6 x 54 mm) | Logo, patient name, medical record number, birth date, QR code with the medical record number                                                                                                        |

Rules: big queue number (at least 32 pt), QR code at least 2.5 cm, nothing important near the edges, mask NIK.

---

## 10. States

Every page that loads or changes data must handle these states:

| State                  | What to show                                                                                                                        |
| ---------------------- | ----------------------------------------------------------------------------------------------------------------------------------- |
| Loading                | Skeleton placeholders (not a blank page). Buttons show a spinner.                                                                   |
| Empty                  | A friendly message and one clear next action. Example: "Belum ada pendaftaran. Daftar berobat sekarang."                            |
| Error                  | What went wrong, in plain words, and what to do. Example: "Kuota dokter untuk tanggal ini sudah penuh. Silakan pilih tanggal lain." |
| Success                | A clear confirmation with the next step.                                                                                            |
| Offline / server error | "Koneksi bermasalah. Coba lagi sebentar lagi." with a "Coba lagi" button.                                                           |
| No access (403)        | "Anda tidak punya akses ke halaman ini." with a button back to home.                                                                |

---

## 11. Content and Microcopy (Indonesian)

Writing rules:

- Simple, short, polite. Use "Anda". Avoid medical or technical jargon.
- Buttons use verbs: "Lanjut", "Kembali", "Konfirmasi", "Batalkan", "Cetak", "Simpan".
- Errors say how to fix the problem, not only what is wrong.
- Dates: `5 Desember 2026`. Time: `14.30`. Queue number: `A-001`. Money (if ever shown): `Rp940.000`.
- Do not use "Anda harus..." repeatedly. Prefer a calm, helpful tone.

Examples:

| Situation              | Text                                                                        |
| ---------------------- | --------------------------------------------------------------------------- |
| Success                | "Pendaftaran berhasil. Nomor antrean Anda A-012."                           |
| Quota full             | "Kuota dokter pada tanggal ini sudah penuh. Silakan pilih tanggal lain."    |
| Duplicate registration | "Anda sudah terdaftar di poli ini pada tanggal tersebut."                   |
| Duplicate NIK          | "NIK ini sudah terdaftar. Silakan gunakan data pasien yang sudah ada."      |
| Too late to cancel     | "Pendaftaran tidak bisa dibatalkan kurang dari 2 jam sebelum jadwal."       |
| Check-in reminder      | "Datang 15 menit sebelum perkiraan jam dilayani dan tunjukkan kode QR ini." |

---

## 12. Accessibility Checklist

- [ ] Text at least 16 px. Page can be zoomed to 200% without breaking.
- [ ] Contrast ratio at least 4.5:1 for normal text.
- [ ] Every input has a visible label and a clear error message linked to it (`aria-describedby`).
- [ ] All actions work with the keyboard. Visible focus ring everywhere.
- [ ] Touch targets at least 44 x 44 px.
- [ ] Status and errors use text + icon, not color alone.
- [ ] Images and icons that carry meaning have text alternatives. Decorative icons are hidden from screen readers (`aria-hidden`).
- [ ] Page titles and headings are in a logical order (one `h1` per page).
- [ ] Respect "reduce motion" settings.
- [ ] Forms do not time out silently. Warn before a session ends.

---

## 13. Motion

- Keep it subtle: 150 to 200 ms fades and slides. No bouncing or long animations.
- Use motion only to show change (a toast appears, a step changes). Never to decorate.
- Respect `prefers-reduced-motion`: turn animations off.

---

## 14. Do and Don't

| Do                                            | Don't                                            |
| --------------------------------------------- | ------------------------------------------------ |
| Use theme variables and shadcn-vue components | Write color codes or custom buttons in each page |
| One main action per screen                    | Several competing primary buttons                |
| Show text with every status color             | Use color alone                                  |
| Make mobile layouts first                     | Make wide tables that scroll sideways on a phone |
| Keep forms short and in steps                 | Put 20 fields on one screen for patients         |
| Show friendly, specific errors                | Show "Terjadi kesalahan" with no help            |
| Mask sensitive data in lists                  | Show full NIK and phone numbers everywhere       |

---

## 15. Design Checklist (Before You Say a Screen Is Done)

- [ ] Uses theme colors and starter kit components
- [ ] Looks good at 375 px (phone), 768 px (tablet), and 1280 px (desktop)
- [ ] Works in light and dark mode
- [ ] Has loading, empty, error, and success states
- [ ] Text is Indonesian, simple, and follows the microcopy rules
- [ ] Meets the accessibility checklist
- [ ] Sensitive data is masked where the role does not need it
