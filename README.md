# AURA Development Environment

AURA; Laravel backend, FastAPI tabanlı Python servisi, PostgreSQL/pgvector ve Redis kullanan bir uygulamadır. Tüm servisler Docker Compose ile birlikte çalıştırılır.

## Gereksinimler

- Git
- WSL 2
- Docker Desktop
- Docker Compose

Docker Desktop açılmış ve sol alt köşede `Engine running` yazıyor olmalıdır.

## Projeyi hazırlama

Projenin ana klasöründe PowerShell açın:

```powershell
cd C:\Users\Asus\PhpstormProjects\aura-environment-prep
```

Ortam değişkenleri dosyasını oluşturun:

```powershell
Copy-Item .env.example .env
```

Gerekirse `.env` içerisindeki geliştirme ayarlarını düzenleyin. Gerçek parolalar ve API anahtarları Git’e eklenmemelidir.

## Servisleri başlatma

Docker imajlarını oluşturup tüm servisleri başlatın:

```powershell
docker compose up -d --build
```

Servislerin durumunu kontrol edin:

```powershell
docker compose ps
```

`laravel`, `python`, `postgres` ve `redis` servislerinin durumunun `healthy` olması beklenir.

## Veritabanı migrationları

Laravel migrationlarını container içerisinde çalıştırın:

```powershell
docker compose exec laravel php artisan migrate
```

Geliştirme veritabanını tamamen sıfırlamak gerekirse:

```powershell
docker compose exec laravel php artisan migrate:fresh
```

Dikkat: `migrate:fresh` mevcut tabloları ve içerisindeki verileri siler.

## Sağlık kontrolleri

Laravel sağlık sayfası:

```text
127.0.0.1:8080/up
```

Python/FastAPI sağlık adresi:

```text
127.0.0.1:8000/health
```

PostgreSQL ve pgvector kontrolü:

```powershell
docker compose exec postgres psql -U aura -d aura -c "SELECT extname, extversion FROM pg_extension WHERE extname = 'vector';"
```

Redis kontrolü:

```powershell
docker compose exec redis redis-cli ping
```

Redis kontrolünün `PONG` döndürmesi beklenir.

## Servisler

| Servis | Port | Açıklama |
|---|---:|---|
| Laravel | 8080 | Ana backend ve REST API |
| FastAPI | 8000 | Python ve yapay zekâ servisi |
| PostgreSQL | 5432 | Ana veritabanı ve pgvector |
| Redis | 6379 | Cache ve queue altyapısı |

Docker ağı içerisinde Laravel, Python servisine `python:8000` adresiyle ulaşır. Bilgisayar üzerinden ise `127.0.0.1:8000` kullanılır.

## Logları görüntüleme

Tüm servislerin logları:

```powershell
docker compose logs
```

Belirli bir servisin son logları:

```powershell
docker compose logs --tail=100 laravel
docker compose logs --tail=100 python
```

## Servisleri durdurma

Containerları durdurup kaldırmak için:

```powershell
docker compose down
```

Containerlarla birlikte veritabanı ve Redis volume’lerini de silmek için:

```powershell
docker compose down -v
```

Dikkat: `-v` seçeneği PostgreSQL ve Redis içerisindeki kalıcı geliştirme verilerini siler.