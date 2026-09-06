# AURA

AURA; kurumsal dokümanları işleyen, dokümanlar üzerinde yapay zekâ destekli soru-cevap işlemleri gerçekleştiren ve web sitelerini teknik ölçütlere göre denetleyen bir uygulamadır.

Proje; Laravel backend, FastAPI tabanlı Python servisi, PostgreSQL/pgvector, Redis ve Docker Compose kullanılarak geliştirilmiştir.

## Temel özellikler

- Sanctum tabanlı kullanıcı doğrulama
- Rol ve departman yönetimi
- PDF, DOCX, XLSX ve TXT doküman yükleme
- Doküman metni çıkarma ve parçalara ayırma
- Sentence Transformer ile embedding üretme
- pgvector üzerinde benzerlik araması
- RAG tabanlı doküman soru-cevap sistemi
- Web sitesi tarama ve teknik denetim
- SEO, güvenlik, performans ve erişilebilirlik analizi
- Doküman kuralları ile denetim sonuçlarını karşılaştırma
- Dashboard, aktivite kaydı ve yapay zekâ kullanım takibi
- Mobil ve tablet uyumlu yönetim arayüzü

## Mimari

| Bileşen | Teknoloji | Görev |
|---|---|---|
| Backend | Laravel | REST API, yetkilendirme, iş kuralları ve yönetim arayüzü |
| AI servisi | FastAPI | Doküman işleme, embedding, RAG ve web analizi |
| Veritabanı | PostgreSQL + pgvector | Uygulama verileri ve vektör saklama |
| Kuyruk | Redis | Doküman ve web sitesi işlemlerini arka planda çalıştırma |
| Ortam | Docker Compose | Servisleri birlikte oluşturma ve çalıştırma |

## Gereksinimler

- Git
- Docker Desktop
- Docker Compose
- Windows kullanılıyorsa WSL 2

Docker Desktop çalışır durumda olmalıdır.

## Kurulum

### 1. Projeyi indirme

```powershell
git clone https://github.com/mert2440ozturk-netizen/aura.git
cd aura
```

Proje zaten bilgisayarınızdaysa ana dizine geçmeniz yeterlidir:

```powershell
cd C:\Users\Asus\PhpstormProjects\aura-environment-prep
```

### 2. Ortam dosyalarını oluşturma

Kök Compose ortam dosyasını oluşturun:

```powershell
Copy-Item .env.example .env
```

Laravel ortam dosyasını oluşturun:

```powershell
Copy-Item backend\.env.example backend\.env
```

Kök dizindeki `.env` dosyasında en az aşağıdaki değerleri güvenli değerlerle değiştirin:

```dotenv
DB_PASSWORD=replace_with_strong_password
INTERNAL_API_KEY=replace_with_random_internal_key
LLM_API_KEY=replace_with_provider_key
```

`DB_PASSWORD` ve internal API anahtarlarının örnek değerlerle bırakılması önerilmez. Gerçek parolalar ve API anahtarları Git deposuna eklenmemelidir.

### 3. Docker imajlarını oluşturma

```powershell
docker compose build
```

### 4. Laravel uygulama anahtarını oluşturma

```powershell
docker compose run --rm --no-deps laravel `
    php artisan key:generate --show
```

Komutun ürettiği `base64:` ile başlayan değeri kopyalayarak `backend/.env` dosyasındaki `APP_KEY` alanına yazın:

```dotenv
APP_KEY=base64:üretilen_uygulama_anahtarı
```

### 5. Servisleri başlatma

```powershell
docker compose up -d
```

Servislerin durumunu kontrol edin:

```powershell
docker compose ps
```

Aşağıdaki servislerin çalışması beklenir:

- `aura-postgres`
- `aura-redis`
- `aura-laravel`
- `aura-python`
- `aura-queue-worker`

Healthcheck bulunan servislerin durumunun `healthy` olması gerekir.

### 6. Veritabanını hazırlama

Migration dosyalarını çalıştırın:

```powershell
docker compose exec -T laravel `
    php artisan migrate --force
```

## Demo verilerini oluşturma

Demo verileri yalnızca `local` ve `development` ortamlarında oluşturulur.

```powershell
docker compose exec -T laravel `
    php artisan db:seed `
        --class=DemoSeeder `
        --no-interaction
```

Seeder birden fazla kez güvenle çalıştırılabilir. Aynı demo kayıtlarını tekrar tekrar oluşturmaz.

Demo verileri şunları içerir:

- Yönetici kullanıcı
- Bilgi İşlem departmanı
- Web standartları dokümanı
- Örnek web sitesi
- Üç tamamlanmış denetim
- Denetim puanları, sorunlar ve metrikler
- Örnek sohbet ve doküman kaynakları
- Aktivite ve yapay zekâ kullanım kayıtları

Temiz kurulumdaki demo hesabı:

```text
E-posta: mert@example.com
Parola: AuraDay17!2026
```

Mevcut bir veritabanında aynı e-posta adresine sahip kullanıcı bulunuyorsa DemoSeeder kullanıcının mevcut parolasını değiştirmez.

## Uygulamaya erişim

| Servis | Adres |
|---|---|
| Laravel uygulaması | http://localhost:8080 |
| Laravel healthcheck | http://localhost:8080/up |
| FastAPI healthcheck | http://localhost:8000/health |
| FastAPI OpenAPI | http://localhost:8000/docs |

Port değerleri kök dizindeki `.env` dosyasından değiştirilebilir.

## Sağlık kontrolleri

Compose yapılandırmasını doğrulamak için:

```powershell
docker compose config --quiet
```

Servisleri listelemek için:

```powershell
docker compose config --services
```

PostgreSQL ve pgvector uzantısını kontrol etmek için:

```powershell
docker compose exec -T postgres `
    psql -U aura -d aura `
        -c "SELECT extname, extversion FROM pg_extension WHERE extname = 'vector';"
```

Redis bağlantısını kontrol etmek için:

```powershell
docker compose exec -T redis redis-cli ping
```

Beklenen sonuç:

```text
PONG
```

Queue-worker durumunu kontrol etmek için:

```powershell
docker compose ps queue-worker
docker compose logs --tail=50 queue-worker
```

## Testler

### Laravel testleri

Üretim Docker imajında geliştirme bağımlılıkları bulunmaz. Laravel testleri geçici bir container içerisinde çalıştırılabilir:

```powershell
docker compose run --rm --no-deps laravel `
    sh -lc "composer install --no-interaction --prefer-dist && php vendor/bin/phpunit"
```

Test altyapısı SQLite bellek veritabanını kullandığı için geliştirme veritabanındaki kayıtlar etkilenmez.

### Python testleri

Python test dosyaları üretim imajına dahil edilmez. Testleri çalışan container içerisine geçici olarak kopyalayın:

```powershell
docker compose exec -T python mkdir -p /app/tests

docker cp `
    ai-service\tests\. `
    aura-python:/app/tests
```

Ardından testleri çalıştırın:

```powershell
docker compose exec -T python `
    python -m unittest discover `
        -s tests `
        -p "test_*.py" `
        -v
```

Container yeniden oluşturulduğunda geçici olarak kopyalanan test klasörü kaldırılır.

## Logları görüntüleme

Tüm servislerin logları:

```powershell
docker compose logs
```

Belirli servislerin son logları:

```powershell
docker compose logs --tail=100 laravel
docker compose logs --tail=100 python
docker compose logs --tail=100 queue-worker
```

Logları canlı takip etmek için:

```powershell
docker compose logs -f
```

## Servisleri yeniden oluşturma

Kod veya Dockerfile değişikliklerinden sonra:

```powershell
docker compose up -d --build
```

Sadece belirli bir servisi yeniden oluşturmak için:

```powershell
docker compose up -d --build laravel
docker compose up -d --build python
docker compose up -d --build queue-worker
```

## Servisleri durdurma

Containerları durdurup kaldırmak için:

```powershell
docker compose down
```

Bu komut kalıcı volume verilerini silmez.

Containerlarla birlikte PostgreSQL, Redis, doküman ve model volume’lerini de silmek için:

```powershell
docker compose down -v
```

> **Dikkat:** `docker compose down -v` kalıcı verileri siler ve geri alınamaz. Yalnızca veritabanını tamamen sıfırlamak istediğinizden eminseniz kullanın.

## Üretim ortamı notları

Üretim ortamına geçmeden önce aşağıdaki ayarlar uygulanmalıdır:

- `APP_ENV=production` kullanılmalıdır.
- `APP_DEBUG=false` olarak bırakılmalıdır.
- Güçlü ve benzersiz veritabanı parolaları kullanılmalıdır.
- `INTERNAL_API_KEY` rastgele ve tahmin edilemez olmalıdır.
- DemoSeeder üretim ortamında çalıştırılmamalıdır.
- PostgreSQL, Redis ve Python portları internete doğrudan açılmamalıdır.
- Laravel uygulaması HTTPS kullanan bir reverse proxy arkasında çalıştırılmalıdır.
- Veritabanı ve kalıcı Docker volume’leri düzenli olarak yedeklenmelidir.
- Ortam değişkenleri ve API anahtarları kaynak kod deposunda saklanmamalıdır.

Mevcut Laravel container’ı proje demosu için `php artisan serve` kullanır. Gerçek üretim kurulumu için Nginx veya Caddy ile PHP-FPM tabanlı bir yapı tercih edilmelidir.

## Proje yapısı

```text
aura/
├── ai-service/        FastAPI ve yapay zekâ servisi
├── backend/           Laravel uygulaması
├── docker/            PostgreSQL başlangıç dosyaları
├── compose.yaml       Docker Compose yapılandırması
├── .env.example       Compose ortam değişkenleri
└── README.md          Kurulum ve kullanım dokümanı
```