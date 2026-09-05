# AURA Güvenlik ve Sızma Testine Hazırlık Kontrol Listesi

## Kimlik Doğrulama ve Yetkilendirme

- [x] API kimlik doğrulaması Laravel Sanctum ile korunuyor.
- [x] Kimliği doğrulanmamış istekler 401 dönüyor.
- [x] Yetkisi yetersiz kullanıcılar 403 dönüyor.
- [x] Rol ve departman yönetimi yalnızca admin rolüne açık.
- [x] Kurum yöneticisi yalnızca kendi departmanındaki kullanıcıları yönetebiliyor.
- [x] Kurum yöneticisi kullanıcı rolünü veya departmanını değiştiremiyor.
- [x] Doküman, website, tarama ve audit kayıtlarında departman izolasyonu uygulanıyor.
- [x] Laravel–Python iletişimi X-Internal-API-Key başlığıyla korunuyor.

## Dosya Yükleme Güvenliği

- [x] Yalnızca PDF, DOC, DOCX ve TXT uzantıları kabul ediliyor.
- [x] Uzantı, MIME ve içerik türü birlikte doğrulanıyor.
- [x] En fazla 10 MB dosya yüklenebiliyor.
- [x] Desteklenmeyen veya çalıştırılabilir dosyalar 422 ile reddediliyor.
- [x] Boş ve binary metin dosyaları Python parser tarafından reddediliyor.
- [x] Yüklenen dosyalar public klasörü dışında local storage alanında saklanıyor.
- [x] Doküman işleme başlangıç, başarı ve hata durumları activity_logs tablosuna yazılıyor.

## Website Tarama ve SSRF Koruması

- [x] Yalnızca HTTP ve HTTPS adresleri kabul ediliyor.
- [x] Kullanıcı adı veya parola içeren URL’ler reddediliyor.
- [x] localhost ve alt alanları reddediliyor.
- [x] Loopback, private, link-local ve reserved IP adresleri reddediliyor.
- [x] 169.254.169.254 metadata adresine erişim engelleniyor.
- [x] DNS sonucundaki tüm IP adresleri kontrol ediliyor.
- [x] Public ve private IP’yi birlikte döndüren alan adları reddediliyor.
- [x] Her yönlendirme hedefi yeniden SSRF kontrolünden geçiriliyor.
- [x] En fazla 5 yönlendirmeye izin veriliyor.
- [x] Site içi bağlantılarda same-origin kontrolü uygulanıyor.
- [x] robots.txt kuralları dikkate alınıyor.
- [x] Website güvenlik analizi yalnızca pasif gözlem yapıyor.
- [x] Tarama başlangıç, başarı ve hata durumları activity_logs tablosuna yazılıyor.

## Rate Limiting ve Hata Yönetimi

- [x] Kayıt ve giriş uçları e-posta/IP başına dakikada 10 istekle sınırlandırılıyor.
- [x] Korumalı API uçları kullanıcı başına dakikada 60 istekle sınırlandırılıyor.
- [x] Limit aşımında 429 ve RATE_LIMIT_EXCEEDED dönüyor.
- [x] 401, 403, 404, 405, 422, 429 ve 500 hataları tutarlı JSON biçiminde dönüyor.
- [x] Üretim ortamındaki 500 cevaplarında istisna ayrıntıları kullanıcıya gösterilmiyor.

## Loglama ve İzleme

- [x] Giriş, başarısız giriş ve çıkış işlemleri loglanıyor.
- [x] Doküman yükleme ve işleme olayları loglanıyor.
- [x] AI istekleri ve website taramaları loglanıyor.
- [x] Yetki reddi ve API hata olayları loglanıyor.
- [x] Loglarda kullanıcı, zaman, istek yolu, kaynak, durum kodu ve request ID tutuluyor.
- [x] Parola, erişim tokenı ve belge içeriği loglanmıyor.
- [x] AI kullanımında model, input_tokens, output_tokens ve estimated_cost kaydediliyor.
- [x] Local RAG modeli için API token maliyeti 0 olarak kaydediliyor.
- [x] Harici model maliyetleri ortam değişkenleriyle yapılandırılabiliyor.

## Otomatik Test Kanıtları

- [x] Laravel: 57 test ve 389 assertion başarılı.
- [x] Python: 51 test başarılı.
- [x] SSRF güvenliği için 11 özel test başarılı.
- [x] Yetkisiz erişim, admin/çalışan ayrımı ve departman izolasyonu test edildi.
- [x] Dosya türü ve dosya boyutu doğrulaması test edildi.
- [x] Rate limiting ve standart hata cevapları test edildi.
- [x] Loglama ve AI maliyet kaydı test edildi.

## Kontrollü Sızma Testi Öncesi

- [ ] Test kapsamı ve izin verilen hedefler yazılı olarak belirlenmeli.
- [ ] Sızma testi yalnızca izole staging ortamında yapılmalı.
- [ ] Üretim verileri yerine anonim veya sahte test verileri kullanılmalı.
- [ ] Test öncesinde veritabanı ve dosya yedekleri alınmalı.
- [ ] Test IP’leri, zaman aralığı ve sorumlu kişiler kaydedilmeli.
- [ ] Yük testi limitleri önceden belirlenmeli.
- [ ] Bulgular önem derecesi, yeniden üretme adımları ve çözüm önerisiyle raporlanmalı.
- [ ] Kritik bulgular giderildikten sonra yeniden test yapılmalı.