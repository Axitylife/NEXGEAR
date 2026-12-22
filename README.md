# NEXGEAR

Учебный интернет-магазин игровой периферии на PHP и MariaDB. Включает каталог, корзину, личный кабинет, избранное, управление товарами, продажи, возвраты и отчёты CSV/XLSX.

## Локальный запуск

1. В XAMPP запустите Apache и MySQL. Для сайта нужны PHP с pdo_mysql, mbstring, fileinfo и zlib и MariaDB 10.11.
2. Укажите в Apache Alias /NEXGEAR на каталог SalesVision или скопируйте только содержимое SalesVision в C:\xampp\htdocs\NEXGEAR.
3. Для новой установки создайте пустую базу salesvision с кодировкой utf8mb4 и импортируйте database/schema.sql. Существующую базу изменять не нужно.
4. При необходимости задайте переменные окружения SV_DB_HOST, SV_DB_NAME, SV_DB_USER, SV_DB_PASS. Настройки подключения находятся в SalesVision/config/database.php.
5. Откройте http://localhost/NEXGEAR/ или http://localhost/NEXGEAR/admin/.

Схема не содержит аккаунтов, товаров и заказов. Для восстановления рабочего состояния нужен отдельный приватный дамп и копия загруженных изображений. Храните их вне каталога сайта.

Используйте сайт только локально. Платежи имитируются, а ссылка для сброса пароля отображается в браузере.

Фотографии G102 взяты со [страницы Logitech](https://www.logitechg.com/en-za/shop/p/g102-lightsync-rgb-gaming-mouse.910-005823).
