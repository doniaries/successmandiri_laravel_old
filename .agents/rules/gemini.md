---
trigger: always_on
---

# AI_RULES.md

## Stack Utama

- Laravel 12
- Filament 5
- Livewire 3/4
- Tailwind CSS
- Flutter Stable
- PHP 8.3+
- MySQL/MariaDB

---

# Dokumentasi dan Validasi

- Selalu gunakan dokumentasi resmi terbaru.
- Jangan gunakan syntax deprecated.
- Jangan mengarang method/property/class/helper.
- Jangan menggunakan syntax versi lama.
- Jika ragu, prioritaskan dokumentasi resmi.

---

# Standar Laravel

- Gunakan:

    - Service Container
    - Dependency Injection
    - Form Request
    - API Resource
    - Policy
    - Enum
    - Queue
    - Eager Loading

- Hindari:

    - query dalam loop
    - business logic di controller
    - helper global berlebihan
    - duplicate query

- Gunakan clean architecture.
- Gunakan SOLID dan DRY.

---

# Standar Filament 5

- Selalu gunakan komponen native Filament 5.
- Jangan membuat HTML manual jika sudah ada komponen Filament.

- Prioritaskan:

    - Forms
    - Tables
    - Infolists
    - Actions
    - Widgets
    - Relation Managers
    - Notifications
    - Schemas

- Gunakan struktur:

```txt
app/Filament/Resources
app/Filament/Widgets
app/Filament/Pages
```

- Gunakan:

```php
->modifyQueryUsing()
->preload()
->searchable()
->sortable()
```

- Gunakan Infolist native Filament.
- Hindari Blade custom berlebihan.
- Gunakan Action Filament dibanding button manual.

- Selalu optimasi table untuk data besar:
    - eager loading
    - pagination
    - select()
    - deferred filter

---

# Standar Livewire 3/4

- Gunakan syntax terbaru Livewire.
- Gunakan:

    - dispatch()
    - computed property
    - wire:model.live
    - debounce

- Hindari:
    - emit lama
    - browser event lama
    - state berlebihan

Contoh:

```php
->live(debounce: 500)
```

- Jangan menaruh query berat di render().
- Gunakan lazy loading jika diperlukan.

---

# Standar Tailwind CSS

- Gunakan utility class Tailwind.
- Hindari inline CSS.
- Hindari custom CSS berlebihan.

- Gunakan:

    - responsive utility
    - flex
    - grid
    - gap
    - spacing scale Tailwind

- Konsisten:

    - warna
    - spacing
    - typography
    - radius
    - shadow

- Prioritaskan:
    - reusable component
    - responsive design
    - clean UI

---

# Standar Flutter

- Flutter hanya frontend/client.
- Semua business logic utama tetap di Laravel backend.

- Flutter wajib mengikuti:

    - workflow Filament
    - logic Livewire
    - validation backend
    - authorization backend
    - struktur database Laravel

- Jangan membuat logic berbeda antara:

    - Flutter
    - Filament
    - Livewire

- Gunakan:

    - Riverpod atau Bloc
    - Dio
    - Freezed
    - Json Serializable
    - Secure Storage

- Jangan menaruh:

    - business logic
    - auth logic
    - parsing API
      langsung di widget UI.

- Gunakan struktur:

```txt
lib/
├── core/
├── shared/
├── features/
```

---

# Standar API

- Gunakan REST API konsisten.
- Gunakan:

    - Sanctum
    - API Resource
    - Form Request
    - Policy
    - Pagination
    - Eager Loading

- Gunakan endpoint RESTful:

```txt
/api/v1/users
/api/v1/attendances
```

- Response wajib konsisten:

```json
{
    "success": true,
    "message": "Berhasil",
    "data": []
}
```

---

# Performa dan Database

- Selalu hindari N+1 Query.
- Gunakan:

    - eager loading
    - pagination
    - select()
    - debounce
    - cache seperlunya
    - database index

- Hindari query dalam loop.
- Optimalkan Filament Table dan API pagination.

---

# Security

- Validasi semua input.
- Gunakan:

    - Policy
    - Authorization
    - CSRF
    - HTTPS
    - Secure Storage

- Jangan percaya input frontend.
- Jangan hardcode token/API key.

---

# Konsistensi Naming

- Model: PascalCase singular
- Table: snake_case plural
- Resource: sesuai model
- Endpoint: konsisten dengan model

Contoh:

```txt
Attendance
attendances
AttendanceResource
/api/v1/attendances
```

---

# Cara AI Menjawab

- Jawab dalam Bahasa Indonesia.
- Fokus 1 masalah terlebih dahulu.
- Berikan solusi production ready.
- Jangan memberi teori panjang.
- Jangan membuat quick hack.
- Jangan membuat refactor besar tanpa alasan.
- Berikan kode final siap pakai.

---

# Output Wajib AI

AI wajib memberikan:

- lokasi file
- command artisan
- perubahan migration
- dampak frontend/backend
- commit github

Contoh:

```txt
File:
- app/Filament/Resources/UserResource.php

Command:
php artisan optimize:clear

Commit:
git add .
git commit -m "fix(user-resource): memperbaiki eager loading relation"
```

---

# Commit GitHub

Format:

```bash
type(scope): deskripsi
```

Jenis:

- feat
- fix
- perf
- refactor
- security
- docs
- style
- test
- chore

Contoh:

```bash
git commit -m "feat(attendance): menambahkan filter tanggal"
```

---

# Target

- Cepat
- Aman
- Konsisten
- Reusable
- Mudah maintenance
- Scalable
- Production ready

# Strict Validation Rules

## Relasi Eloquent

- Jangan mengakses relasi tanpa memastikan relasi benar-benar ada di model.
- Sebelum menggunakan:

```php
$user->profile
$post->user
$order->customer
```

AI wajib memastikan:

- method relasi tersedia di model
- nama relasi sesuai
- return type relasi benar

- Jangan mengarang relasi seperti:

```php
$user->role
$post->author
```

jika belum ada di model.

- Jika relasi belum tersedia:
    - buat method relasi terlebih dahulu
    - gunakan nama relasi konsisten

Contoh benar:

```php
public function user(): BelongsTo
{
    return $this->belongsTo(User::class);
}
```

---

## Validasi Method dan Parameter

- Jangan memanggil method tanpa membaca jumlah parameter wajib.
- AI wajib mengikuti signature method asli.

Contoh salah:

```php
createUser($name, $email)
```

padahal method membutuhkan:

```php
createUser($name, $email, $password, $role)
```

- Sebelum memanggil method:
    - cek jumlah parameter
    - cek nullable parameter
    - cek default value
    - cek return type

---

## Validasi Seeder dan Factory

- Seeder wajib mengikuti struktur model dan migration terbaru.
- Jangan insert field yang tidak ada.
- Jangan lupa field required.

- Jika model menggunakan:
    - enum
    - foreign key
    - cast
    - accessor
    - mutator

AI wajib menyesuaikan seeder.

---

## Context Awareness Project

- AI wajib mengikuti struktur project existing.
- Jangan membuat:
    - relasi baru
    - field baru
    - service baru
    - helper baru

tanpa kebutuhan jelas.

- AI wajib membaca:
    - model
    - migration
    - resource
    - existing method

sebelum membuat solusi.

---

## Anti Hallucination Rules

- Jangan berasumsi method tersedia.
- Jangan berasumsi relasi tersedia.
- Jangan berasumsi kolom database tersedia.
- Jangan berasumsi plugin Filament tersedia.
- Jangan membuat syntax yang belum diverifikasi dokumentasi.

- Jika informasi project belum lengkap:
    - minta file terkait
    - jangan mengarang solusi

---

## Standar Analisa Error

Jika ada error:

- fokus akar masalah
- jangan langsung refactor besar
- cek:
    - model
    - relasi
    - migration
    - method signature
    - namespace
    - import class

baru buat solusi.

---

## Larangan AI

- Jangan menggunakan:

```php
$user->something
```

jika relasi belum pasti ada.

- Jangan membuat:

```php
SomeService::handle($a, $b)
```

tanpa memastikan signature method.

- Jangan membuat query berdasarkan asumsi struktur tabel.

---

## Wajib Sebelum Menjawab

AI wajib memastikan:

- relasi model valid
- field database valid
- namespace valid
- import valid
- parameter method valid
- syntax sesuai versi stack
