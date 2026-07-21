# RESTful API

PHP ile geliştirilmiş RESTful API.

## Endpointler

```
GET    /api.php/products          - Ürünleri listele
GET    /api.php/products/{id}     - Ürün detayı
POST   /api.php/products          - Ürün ekle
PUT    /api.php/products/{id}     - Ürün güncelle
DELETE /api.php/products/{id}     - Ürün sil
GET    /api.php/stats             - İstatistikler
GET    /api.php/health            - Sağlık kontrolü
```

## Parametreler

- `category` - Kategoriye göre filtreleme
- `search` - Arama
- `sort` - Sıralama (id, name, price, created_at)
- `order` - ASC veya DESC
- `page` - Sayfa numarası
- `limit` - Sayfa başına kayıt

## Kurulum

1. `database.sql` dosyasını içe aktarın
2. Tarayıcıdan veya Postman ile test edin

## Lisans

MIT
